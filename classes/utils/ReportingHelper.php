<?php
class ReportingHelper
{
    /**
 * Parses destination string into array of ['chat_id', 'thread_id'] pairs.
 * Accepts: "-100123" or "-100123:42" or "-100123:42,-100456"
 *
 * Supports {variable} substitution from scenario settings, per comma-separated entry.
 * This allows destinations like "{destinations}" or "{administrators}" to be
 * configured once in scenario settings and referenced in schedule/analytics blocks.
 * "{destinations}:42" applies thread 42 to every id from the variable that has no thread of its own.
 *
 * @param string     $raw      Raw destination string, may contain {variable} placeholders
 * @param array|null $settings Scenario settings array for variable substitution (optional)
 */
    public static function parseDestinations($raw, array $settings = [])
        {
        // Resolve {variable} placeholders from scenario settings entry by entry, so that a
        // thread suffix on a variable ("{destinations}:42") applies to each id it expands to.
        // Only flat string values are substituted — arrays and objects are skipped.
        $entries = [];
        foreach (array_filter(array_map('trim', explode(',', $raw))) as $entry) {
            if (strpos($entry, '{') !== false
                && preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}(?::\s*(\d+))?$/', $entry, $m)
                && isset($settings[$m[1]]) && is_string($settings[$m[1]])
            ) {
                $suffix_thread = $m[2] ?? '';
                foreach (array_filter(array_map('trim', explode(',', $settings[$m[1]]))) as $expanded) {
                    $entries[] = ($suffix_thread !== '' && strpos($expanded, ':') === false)
                        ? $expanded . ':' . $suffix_thread
                        : $expanded;
                }
                continue;
            }
            // Other placeholders (e.g. inside a longer string) — plain substitution
            if (!empty($settings) && strpos($entry, '{') !== false) {
                foreach ($settings as $key => $value) {
                    if (is_string($value)) {
                        $entry = str_replace('{' . $key . '}', $value, $entry);
                    }
                }
                $entries = array_merge($entries, array_filter(array_map('trim', explode(',', $entry))));
                continue;
            }
            $entries[] = $entry;
        }

        $destinations = [];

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

    /**
     * Removes every literal entry for $chat_id (any thread) from a destination string.
     * {placeholders} are left alone — the ids they expand to live in scenario settings.
     */
    public static function removeChat($raw, $chat_id): string
    {
        $kept = [];
        foreach (array_filter(array_map('trim', explode(',', (string)$raw))) as $entry) {
            if (strpos($entry, '{') === false && trim(explode(':', $entry, 2)[0]) === (string)$chat_id) {
                continue;
            }
            $kept[] = $entry;
        }
        return implode(',', $kept);
    }
}