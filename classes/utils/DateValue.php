<?php
/**
 * DateValue - a date/datetime detected in a variable value
 *
 * Recognized formats (zero-padded, UTC, no timezone conversion):
 * Y-m-d, Y-m-d H:i, Y-m-d H:i:s, d.m.Y, d.m.Y H:i, d.m.Y H:i:s,
 * plus the bot's m/d/Y or d/m/Y (with the same time suffixes) when passed as $localFormat
 *
 * Keeps the original format so arithmetic results can be rendered the same way.
 */
class DateValue
{
    private const FORMATS = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd.m.Y H:i:s', 'd.m.Y H:i', 'd.m.Y'];

    public $timestamp;
    public $format;

    public function __construct(int $timestamp, string $format)
    {
        $this->timestamp = $timestamp;
        $this->format = $format;
    }

    /**
     * @param mixed $value Raw variable value
     * @param string|null $localFormat The bot's date format (TimezoneHelper::getDateFormat); a slash one
     *                                 (m/d/Y or d/m/Y) is recognized too, since 01/02/2025 is ambiguous otherwise
     * @return DateValue|null Null if the value isn't a valid date in a recognized format
     */
    public static function parse($value, ?string $localFormat = null): ?DateValue
    {
        $value = trim((string)$value);
        if ($value === '' || !preg_match('/^\d{1,4}[-.\/]\d{2}[-.\/]\d{1,4}/', $value)) {
            return null;
        }

        $formats = self::FORMATS;
        if ($localFormat !== null && strpos($localFormat, '/') !== false) {
            array_push($formats, $localFormat . ' H:i:s', $localFormat . ' H:i', $localFormat);
        }

        $utc = new DateTimeZone('UTC');
        foreach ($formats as $format) {
            $dt = DateTime::createFromFormat('!' . $format, $value, $utc);
            // Re-formatting rejects overflowed dates like 2025-02-31
            if ($dt !== false && $dt->format($format) === $value) {
                return new self($dt->getTimestamp(), $format);
            }
        }
        return null;
    }

    public function toString(): string
    {
        return gmdate($this->format, $this->timestamp);
    }
}
