<?php
class ReportingHelper
{
    /**
     * Parses destination string into array of ['chat_id', 'thread_id'] pairs.
     * Accepts: "-100123" or "-100123:42" or "-100123:42,-100456" or ":42" (thread only, inherits chat_id from fallback)
     */
    public static function parseDestinations($raw, $fallback_chat_id = null)
        {
        $destinations = [];
        $entries = array_filter(array_map('trim', explode(',', $raw)));

        foreach ($entries as $entry) {
            if (strpos($entry, ':') !== false) {
                [$chat_id, $thread_id] = explode(':', $entry, 2);
                $chat_id   = trim($chat_id);
                $thread_id = trim($thread_id);

                // ':42' — thread only, inherit chat from fallback
                if (empty($chat_id)) {
                    if (empty($fallback_chat_id)) {
                        logEvent('[ReportingHelper] parseDestinations: thread-only entry but no fallback_chat_id, skipping', ['entry' => $entry], 'WARNING');
                        continue;
                    }
                    $chat_id = $fallback_chat_id;
                }
            } else {
                $chat_id   = $entry;
                $thread_id = null;
            }

            if (!empty($chat_id) && is_numeric($chat_id)) {
                $destinations[] = [
                    'chat_id'   => $chat_id,
                    'thread_id' => ($thread_id !== null && $thread_id !== '' && is_numeric($thread_id)) ? (int)$thread_id : null,
                ];
            } else {
                logEvent('[ReportingHelper] parseDestinations: invalid chat_id, skipping', ['entry' => $entry], 'WARNING');
            }
        }

        return $destinations;
    }
}