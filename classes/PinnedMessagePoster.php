<?php
// classes/PinnedMessagePoster.php
//
// Shared "find pinned message by (group_chat_id, message_type, thread_id), edit or
// send, clean up if deleted" logic. Extracted from AnalyticsReporter/ScheduleReporter,
// which each had a near-identical private copy of this. Used by AnalyticsReporter,
// ScheduleReporter and GamificationReporter.

class PinnedMessagePoster
{
    private $objData;
    private $objTGbot;
    private $objMessageSender;

    public function __construct($objData, $objTGbot, $objMessageSender)
    {
        $this->objData          = $objData;
        $this->objTGbot         = $objTGbot;
        $this->objMessageSender = $objMessageSender;
    }

    /**
     * Posts a new pinned message or edits the existing one.
     * Cleans up stale DB record if message was deleted in Telegram.
     */
    public function postOrUpdate(
        string $bot_token,
        int $id_bot,
        string $group_chat_id,
        string $message_type,
        string $text,
        ?int $thread_id = null
    ): void {
        $options = ['parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if (!empty($thread_id)) {
            $options['message_thread_id'] = (int)$thread_id;
        }

        $result     = $this->objData->Query(
            'SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ? LIMIT 1',
            [$group_chat_id, $message_type, $thread_id],
            false,
            true
        );
        $message_id = is_array($result) && isset($result['message_id']) ? $result['message_id'] : null;

        if ($message_id) {
            if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
                logEvent('[PinnedMessagePoster] Rate limit deadline exceeded, skipping edit', [
                    'id_bot'       => $id_bot,
                    'message_type' => $message_type,
                ], 'ERROR');
                return;
            }
            $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

            $update = $this->objTGbot->editMessageText($bot_token, $group_chat_id, $message_id, $text, null, $options);

            if (isset($update['ok']) && $update['ok'] === false) {
                $desc = $update['description'] ?? '';
                if (strpos($desc, 'message to edit not found') !== false || strpos($desc, 'message not found') !== false
                    || strpos($desc, "message can't be edited") !== false) {
                    // Message was deleted in Telegram, or was posted by another bot (scenario moved to a
                    // different bot) — clean up DB record and proceed to send a new message
                    $this->objData->Query(
                        'DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                        [$group_chat_id, $message_type, $thread_id],
                        false,
                        false
                    );
                    $message_id = null;
                } else {
                    // Some other error occurred, log and skip
                    logEvent('[PinnedMessagePoster] editMessageText failed', [
                        'id_bot'      => $id_bot,
                        'description' => $desc,
                    ], 'ERROR');
                    return;
                }
            } else {
                // Update was successful, update last_updated timestamp
                $this->objData->Query(
                    'UPDATE bot_pinned_messages SET last_updated = NOW() WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                    [$group_chat_id, $message_type, $thread_id],
                    false, false
                );
                return;
            }
        }

        // Send new message
        if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
            logEvent('[PinnedMessagePoster] Rate limit deadline exceeded, skipping send', [
                'id_bot'       => $id_bot,
                'message_type' => $message_type,
            ], 'ERROR');
            return;
        }
        $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

        $response = $this->objTGbot->sendMessage($bot_token, $group_chat_id, $text, null, $options);

        if (isset($response['ok']) && $response['ok'] === true) {
            $insert_rows = $this->objData->Query(
                'INSERT INTO bot_pinned_messages (group_chat_id, thread_id, message_type, message_id) VALUES (?, ?, ?, ?)',
                [$group_chat_id, $thread_id, $message_type, $response['result']['message_id']],
                false,
                false
            );
            if ($insert_rows === false) {
                logEvent('[PinnedMessagePoster] Failed to insert pinned message record', [
                    'group_chat_id' => $group_chat_id,
                    'message_type'  => $message_type,
                    'thread_id'     => $thread_id,
                ], 'ERROR');
            }
        } else {
            logEvent('[PinnedMessagePoster] sendMessage failed', [
                'id_bot'   => $id_bot,
                'response' => $response,
            ], 'ERROR');
        }
    }
}
