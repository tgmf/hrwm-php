<?php
class ReportingHelper
{
    /**
 * Parses destination string into array of ['chat_id', 'thread_id'] pairs.
 * Accepts: "-100123" or "-100123:42" or "-100123:42,-100456" or ":42"
 *
 * Supports {variable} substitution from scenario settings before parsing.
 * Variables are resolved by simple string replacement using $settings keys.
 * This allows destinations like "{destinations}" or "{administrators}" to be
 * configured once in scenario settings and referenced in schedule/analytics blocks.
 *
 * @param string     $raw      Raw destination string, may contain {variable} placeholders
 * @param array|null $settings Scenario settings array for variable substitution (optional)
 */
    public static function parseDestinations($raw, array $settings = [])
        {
        // Resolve {variable} placeholders from scenario settings before parsing.
        // Only flat string values are substituted — arrays and objects are skipped.
        if (!empty($settings) && strpos($raw, '{') !== false) {
            foreach ($settings as $key => $value) {
                if (is_string($value)) {
                    $raw = str_replace('{' . $key . '}', $value, $raw);
                }
            }
        }

        $destinations = [];
        $entries = array_filter(array_map('trim', explode(',', $raw)));

        foreach ($entries as $entry) {
            if (strpos($entry, ':') !== false) {
                [$chat_id, $thread_id] = explode(':', $entry, 2);
                $chat_id   = trim($chat_id);
                $thread_id = trim($thread_id);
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