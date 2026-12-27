<?php
/**
 * TELEGRAM DISPATCHER - the one path to Telegram for messages
 *
 * Every send/edit goes through here so that the per-bot rate limit (bot_rate_log,
 * MariaDB enforces it atomically across concurrent PHP processes) covers all senders:
 * webhook, trigger_checker, bulk, reporters, admin replies.
 *
 * Priority controls how aggressively a caller waits for a rate slot:
 *   1 = webhook (user is waiting): 10 ms between attempts, gives up after 3 s and sends anyway
 *   3 = trigger_checker: 30 ms, waits up to 85% of max_execution_time, then returns rate-limited
 *   5 = bulk / reporters / background (default): 50 ms, same deadline as 3
 *
 * Every method returns a SendResult. Last-message tracking (subscribers.last_bot_message_id)
 * is written by TGbot::sendStepMessage() for sendStep(); sendText()/editText() do not track.
 *
 * Wiring: created in requireClasses.php, which injects Data and TGbot.
 */

class TelegramDispatcher extends Base
{
    const RATE_LIMIT_PER_SECOND   = 29;
    const WEBHOOK_DEADLINE_SEC    = 3;

    /**
     * Inject TGbot (Data comes through Base::getObjDatabase).
     */
    public function getObjTGbot($objTGbot)
    {
        $this->objTGbot = $objTGbot;
    }

    /**
     * Send (or, with $edit_message_id, replace) an FSM block message: text, keyboard, media.
     * Handles text/media switching through TGbot::sendStepMessage(); HTML parse mode.
     *
     * @param array $step Block row; only media_id is read
     */
    public function sendStep($id_bot, $token, $chat_id, array $step, $text, $keyboard, $edit_message_id, $priority = 5, $replace_previous = false)
    {
        if (!$this->gate($id_bot, $priority)) {
            return SendResult::rateLimited();
        }

        // One live bot message per private chat: without an edit target the previous
        // message is removed first, so the user gets a fresh, notifying message
        if ($replace_previous && $edit_message_id === null) {
            $this->replacePrevious($id_bot, $token, $chat_id);
        }

        $response = $this->objTGbot->sendStepMessage(
            $this->objDatabase,
            $token,
            $chat_id,
            $id_bot,
            $step,
            $text,
            $keyboard,
            $edit_message_id !== null,
            $edit_message_id
        );

        return SendResult::fromResponse($response);
    }

    /**
     * Freeform text to a user or a group. No parse mode unless in $options.
     * With $user_slot the text is delivered into the user's private-chat slot: the previous bot
     * message is removed first and the new one is tracked as last_bot_message_id.
     */
    public function sendText($id_bot, $token, $chat_id, $text, $keyboard = null, array $options = [], $priority = 5, $user_slot = false)
    {
        if (!$this->gate($id_bot, $priority)) {
            return SendResult::rateLimited();
        }

        if ($user_slot) {
            $this->replacePrevious($id_bot, $token, $chat_id);
        }

        $result = SendResult::fromResponse(
            $this->objTGbot->sendMessage($token, $chat_id, $text, $keyboard, $options)
        );

        if ($user_slot && $result->ok && $result->message_id !== null) {
            $this->objTGbot->updateMessageTracking($this->objDatabase, $chat_id, $id_bot, $result->message_id, false);
        }

        return $result;
    }

    /**
     * Edit a text message in place. With $track the message is (re)recorded as the user's
     * last bot message (text, no media).
     */
    public function editText($id_bot, $token, $chat_id, $message_id, $text, $keyboard = null, array $options = [], $priority = 5, $track = false)
    {
        if (!$this->gate($id_bot, $priority)) {
            return SendResult::rateLimited();
        }

        $result = SendResult::fromResponse(
            $this->objTGbot->editMessageText($token, $chat_id, $message_id, $text, $keyboard, $options)
        );

        if ($track && $result->ok) {
            $this->objTGbot->updateMessageTracking($this->objDatabase, $chat_id, $id_bot, (int)$message_id, false);
        }

        return $result;
    }

    /**
     * Show "typing" to the user. Nothing is delivered, but Telegram refuses it for a user who blocked the bot,
     * so it also checks whether the user can be reached.
     */
    public function sendTyping($id_bot, $token, $chat_id, $priority = 5)
    {
        if (!$this->gate($id_bot, $priority)) {
            return SendResult::rateLimited();
        }

        return SendResult::fromResponse($this->objTGbot->sendChatAction($token, $chat_id));
    }

    /**
     * Whether the user's last bot message carries media. Such a message has a caption, not text,
     * so editText() cannot replace it.
     */
    public function lastMessageHasMedia($id_bot, $chat_id)
    {
        return $this->objTGbot->lastMessageHasMedia($this->objDatabase, $chat_id, $id_bot);
    }

    /**
     * Stop tracking the user's last bot message (keepMessage): replacePrevious() then has nothing to
     * delete, and a button press on that message is not treated as a press on the live message.
     */
    public function forgetLastMessage($id_bot, $chat_id)
    {
        return $this->objDatabase->Query(
            'UPDATE subscribers SET last_bot_message_id = NULL, last_message_has_media = 0 WHERE chat_id = :chat_id AND id_bot = :id_bot',
            ['chat_id' => $chat_id, 'id_bot' => (int)$id_bot],
            0, 0
        );
    }

    /**
     * Delete a message. Not rate limited.
     */
    public function delete($token, $chat_id, $message_id)
    {
        return SendResult::fromResponse(
            $this->objTGbot->deleteMessage($token, $chat_id, $message_id)
        );
    }

    /**
     * Remove the user's previous bot message (subscribers.last_bot_message_id).
     * Telegram cannot delete messages older than 48 hours; in that case the old message
     * stays but its keyboard is stripped (removeKeyboard has no age limit), so stale
     * buttons cannot be pressed. A failure of both is logged and the send goes ahead.
     */
    private function replacePrevious($id_bot, $token, $chat_id)
    {
        $row = $this->objDatabase->Query(
            'SELECT last_bot_message_id FROM subscribers WHERE chat_id = :chat_id AND id_bot = :id_bot LIMIT 1',
            ['chat_id' => $chat_id, 'id_bot' => $id_bot],
            0, 1
        );
        $previous_id = (is_array($row) && !empty($row['last_bot_message_id'])) ? (int)$row['last_bot_message_id'] : 0;
        if (!$previous_id) {
            return;
        }

        if ($this->delete($token, $chat_id, $previous_id)->ok) {
            return;
        }

        $stripped = SendResult::fromResponse($this->objTGbot->removeKeyboard($token, $chat_id, $previous_id));
        if (!$stripped->ok && strpos($stripped->description, 'message is not modified') === false) {
            logEvent('[TelegramDispatcher] Could not delete or strip previous message', [
                'id_bot'      => $id_bot,
                'chat_id'     => $chat_id,
                'message_id'  => $previous_id,
                'description' => $stripped->description
            ], 'WARNING');
        }
    }

    /**
     * Claim a rate slot. Returns false when the caller must not send.
     * Priority 1 never blocks a send: if the short deadline passes it logs and sends anyway,
     * losing the user's reply is worse than a brief over-limit.
     */
    private function gate($id_bot, $priority)
    {
        if ($this->claim($id_bot, $priority)) {
            return true;
        }
        return (int)$priority === 1;
    }

    /**
     * Atomically claim a send slot: one INSERT ... SELECT WHERE COUNT < limit, so concurrent
     * processes cannot both take the last slot. Blocks until a slot is free or the deadline
     * passes; on success also deletes rows older than 2 seconds (cleanup, no cron needed).
     *
     * A deadline hit with a current rate near 0 points at a bot_rate_log cleanup bug,
     * near the limit at genuine sustained load (see 'current_rate' in the log entry).
     */
    private function claim($id_bot, $priority)
    {
        $sleep_map = [1 => 10000, 3 => 30000, 5 => 50000];
        $sleep     = $sleep_map[$priority] ?? 50000;

        $max_execution = (int)ini_get('max_execution_time');
        $max_execution = $max_execution > 0 ? $max_execution : 360;
        $window        = ((int)$priority === 1) ? self::WEBHOOK_DEADLINE_SEC : $max_execution * 0.85;
        $deadline      = microtime(true) + $window;

        while (microtime(true) < $deadline) {
            $result = $this->objDatabase->Query(
                'INSERT INTO bot_rate_log (id_bot, sent_at)
                SELECT :id_bot, NOW(3) FROM DUAL
                WHERE (
                    SELECT COUNT(*) FROM bot_rate_log
                    WHERE id_bot = :id_bot2
                    AND sent_at > NOW(3) - INTERVAL 1 SECOND
                ) < ' . self::RATE_LIMIT_PER_SECOND,
                ['id_bot' => $id_bot, 'id_bot2' => $id_bot],
                0, 0
            );

            if ($result > 0) {
                $this->objDatabase->Query(
                    'DELETE FROM bot_rate_log
                     WHERE id_bot = :id_bot
                     AND sent_at < NOW(3) - INTERVAL 2 SECOND',
                    ['id_bot' => $id_bot],
                    0, 0
                );
                return true;
            }

            usleep($sleep);
        }

        logEvent('[TelegramDispatcher] Rate limit deadline exceeded', [
            'id_bot'        => $id_bot,
            'priority'      => $priority,
            'current_rate'  => $this->currentRate($id_bot),
            'deadline_sec'  => round($window),
            'will_send_anyway' => (int)$priority === 1
        ], 'ERROR');

        return false;
    }

    /** Sends logged for the bot in the last second. Diagnostic only. */
    private function currentRate($id_bot)
    {
        $result = $this->objDatabase->Query(
            'SELECT COUNT(*) as cnt FROM bot_rate_log
            WHERE id_bot = :id_bot
            AND sent_at > NOW(3) - INTERVAL 1 SECOND',
            ['id_bot' => $id_bot],
            1, 0
        );
        return $result['cnt'] ?? 0;
    }
}
