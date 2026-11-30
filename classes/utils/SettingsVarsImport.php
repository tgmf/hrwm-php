<?php
/**
 * SettingsVarsImport - turns CSV / Google Sheets rows into scenario settings variables
 *
 * Expected columns: name, value, comment, hidden (optional header row).
 * Pure parsing/validation, no DB or network access.
 */
class SettingsVarsImport
{
    public const RESERVED_KEYS = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];
    private const NAME_REGEX = '/^[a-zA-Z_][a-zA-Z0-9_]*$/';
    private const MAX_NAME_LENGTH = 100;
    private const MAX_COMMENT_LENGTH = 255;
    private const HEADER_NAME_CELLS = ['name', 'variable', 'имя', 'переменная'];
    private const COLUMN_ALIASES = [
        'name'    => ['name', 'variable', 'имя', 'переменная'],
        'value'   => ['value', 'значение'],
        'comment' => ['comment', 'комментарий'],
        'hidden'  => ['hidden', 'hide', 'hide_from_list', 'скрыть', 'скрытая'],
    ];
    private const TRUE_VALUES = ['1', 'true', 'yes', 'y', 'x', 'да'];

    /**
     * Read a CSV file into rows. Handles UTF-8 BOM and ';' or ',' delimiter.
     *
     * @return array[] Rows of strings
     * @throws Exception If the file can't be read
     */
    public static function readCsvFile(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new Exception('Не удалось прочитать файл');
        }
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }

        $first_line = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($first_line, ';') > substr_count($first_line, ',') ? ';' : ',';

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    /**
     * Validate rows and convert them to variable entries.
     *
     * @param array[] $rows Raw rows (arrays of cell values)
     * @return array ['rows' => [['name','value','comment','hidden'], ...], 'skipped' => [['row' => int, 'reason' => string], ...]]
     *               Row numbers are 1-based as in the source file/sheet. Duplicate names: the last row wins.
     */
    public static function normalize(array $rows): array
    {
        $columns = ['name' => 0, 'value' => 1, 'comment' => 2, 'hidden' => 3];
        $first_row_number = 1;

        if (!empty($rows) && self::isHeader($rows[0])) {
            $columns = self::mapHeader($rows[0]);
            array_shift($rows);
            $first_row_number = 2;
        }

        $result = [];
        $skipped = [];

        foreach ($rows as $i => $row) {
            $row_number = $i + $first_row_number;
            $cells = array_map(fn($c) => is_scalar($c) ? (string)$c : '', $row);

            if (trim(implode('', $cells)) === '') {
                continue; // blank line
            }

            $name = trim($cells[$columns['name']] ?? '');
            if ($name === '') {
                $skipped[] = ['row' => $row_number, 'reason' => 'пустое имя'];
                continue;
            }
            if (strlen($name) > self::MAX_NAME_LENGTH || !preg_match(self::NAME_REGEX, $name)) {
                $skipped[] = ['row' => $row_number, 'reason' => "недопустимое имя «{$name}»"];
                continue;
            }
            if (in_array($name, self::RESERVED_KEYS, true)) {
                $skipped[] = ['row' => $row_number, 'reason' => "зарезервированное имя «{$name}»"];
                continue;
            }

            $comment = isset($columns['comment']) ? trim($cells[$columns['comment']] ?? '') : '';
            $hidden_raw = isset($columns['hidden']) ? strtolower(trim($cells[$columns['hidden']] ?? '')) : '';

            $result[$name] = [
                'name'    => $name,
                'value'   => isset($columns['value']) ? ($cells[$columns['value']] ?? '') : '',
                'comment' => mb_substr($comment, 0, self::MAX_COMMENT_LENGTH),
                'hidden'  => in_array($hidden_raw, self::TRUE_VALUES, true),
            ];
        }

        return ['rows' => array_values($result), 'skipped' => $skipped];
    }

    private static function isHeader(array $row): bool
    {
        $first = mb_strtolower(trim((string)($row[0] ?? '')));
        return in_array($first, self::HEADER_NAME_CELLS, true);
    }

    /**
     * Column indexes by header text; columns missing in the header are left out
     */
    private static function mapHeader(array $header): array
    {
        $columns = [];
        foreach ($header as $index => $cell) {
            $cell = mb_strtolower(trim((string)$cell));
            foreach (self::COLUMN_ALIASES as $field => $aliases) {
                if (!isset($columns[$field]) && in_array($cell, $aliases, true)) {
                    $columns[$field] = $index;
                }
            }
        }
        return $columns;
    }
}
