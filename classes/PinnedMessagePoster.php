<?php
// classes/PinnedMessagePoster.php
//
// Shared "find pinned message by (group_chat_id, message_type, thread_id), edit or
// send, clean up if deleted" logic. Extracted from AnalyticsReporter/ScheduleReporter,
// which each had a near-identical private copy of this. Used by AnalyticsReporter,
// ScheduleReporter and GamificationReporter.
// All Telegram calls go through TelegramDispatcher (rate limited, priority 5).

class PinnedMessagePoster
{
    /** Consecutive permanent edit failures after which the destination is removed from the scenario */
    const MAX_DEAD_ATTEMPTS = 3;

    private $objData;
    private $objDispatcher;
    private $objPruner;

    public function __construct($objData, $objDispatcher, $objPruner = null)
    {
        $this->objData       = $objData;
        $this->objDispatcher = $objDispatcher;
        $this->objPruner     = $objPruner;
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
        ?int $thread_id = null,
        ?int $id_scenario = null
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
            $update = $this->objDispatcher->editText($id_bot, $bot_token, $group_chat_id, $message_id, $text, null, $options, 5);

            if ($update->isRateLimited()) {
                logEvent('[PinnedMessagePoster] Rate limit deadline exceeded, skipping edit', [
                    'id_bot'       => $id_bot,
                    'message_type' => $message_type,
                ], 'ERROR');
                return;
            }

            if (!$update->ok) {
                $desc = $update->description;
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
                } elseif ($update->isPermanent()) {
                    // Bot blocked / removed from the chat / chat gone. Count consecutive failures on
                    // the pinned record; after MAX_DEAD_ATTEMPTS drop the destination from the scenario.
                    $this->objData->Query(
                        'UPDATE bot_pinned_messages SET fail_count = fail_count + 1 WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                        [$group_chat_id, $message_type, $thread_id],
                        false,
                        false
                    );
                    $row   = $this->objData->Query(
                        'SELECT fail_count FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ? LIMIT 1',
                        [$group_chat_id, $message_type, $thread_id],
                        false,
                        true
                    );
                    $fails = is_array($row) ? (int)$row['fail_count'] : 0;
                    logEvent('[PinnedMessagePoster] Destination unreachable', [
                        'id_bot'        => $id_bot,
                        'group_chat_id' => $group_chat_id,
                        'message_type'  => $message_type,
                        'fail_count'    => $fails,
                        'description'   => $desc,
                    ], 'WARNING');

                    if ($fails >= self::MAX_DEAD_ATTEMPTS && $this->objPruner !== null && $id_scenario !== null) {
                        $this->objPruner->prune($id_scenario, $group_chat_id);
                        $this->objData->Query(
                            'DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ?',
                            [$group_chat_id, $message_type],
                            false,
                            false
                        );
                    }
                    return;
                } else {
                    // Some other error occurred, log and skip
                    logEvent('[PinnedMessagePoster] editMessageText failed', [
                        'id_bot'        => $id_bot,
                        'group_chat_id' => $group_chat_id,
                        'message_type'  => $message_type,
                        'description'   => $desc,
                    ], 'ERROR');
                    return;
                }
            } else {
                // Update was successful, update last_updated timestamp
                $this->objData->Query(
                    'UPDATE bot_pinned_messages SET last_updated = NOW(), fail_count = 0 WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                    [$group_chat_id, $message_type, $thread_id],
                    false, false
                );
                return;
            }
        }

        // Send new message
        $response = $this->objDispatcher->sendText($id_bot, $bot_token, $group_chat_id, $text, null, $options, 5);

        if ($response->isRateLimited()) {
            logEvent('[PinnedMessagePoster] Rate limit deadline exceeded, skipping send', [
                'id_bot'       => $id_bot,
                'message_type' => $message_type,
            ], 'ERROR');
            return;
        }

        if ($response->ok && $response->message_id !== null) {
            $insert_rows = $this->objData->Query(
                'INSERT INTO bot_pinned_messages (group_chat_id, thread_id, message_type, message_id) VALUES (?, ?, ?, ?)',
                [$group_chat_id, $thread_id, $message_type, $response->message_id],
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
            $unreachable = $response->isPermanent() || $response->error_code === 401;
            logEvent('[PinnedMessagePoster] sendMessage failed', [
                'id_bot'        => $id_bot,
                'group_chat_id' => $group_chat_id,
                'message_type'  => $message_type,
                'response'      => $response->raw,
                'description'   => $response->description,
            ], $unreachable ? 'WARNING' : 'ERROR');
        }
    }
}
