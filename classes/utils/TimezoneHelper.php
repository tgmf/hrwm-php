<?php
/**
 * 
 * Centralized timezone handling utility for the Telegram Bot Platform.
 * Ensures consistent datetime storage (server timezone) and display (bot timezone).
 * 
 * Architecture:
 * - Database: Always stores datetime in server timezone (currently UTC)
 * - Display: Converts server timezone to bot's timezone for user-facing content
 * - Input: Converts bot timezone to server timezone before saving to database
 */

require_once __DIR__ . '/../../logger.php';

class TimezoneHelper
{
    /** @var array bot id => timezone read from the DB, kept for the request (see getBotTimezoneFromBotId) */
    private static $botTimezoneCache = [];
    /** @var array scenario id => timezone of its bot, kept for the request */
    private static $scenarioTimezoneCache = [];

    /**
     * Get the server's configured timezone
     * This is set via date_default_timezone_set() in entry points
     * 
     * @return string Server timezone (e.g., 'UTC')
     */
    public static function getServerTimezone()
    {
        return date_default_timezone_get();
    }
    
    /**
     * Convert server timezone datetime from database to bot's timezone for display
     * 
     * @param string $server_datetime DateTime string in server timezone from database (e.g., '2025-10-26 14:30:00')
     * @param string $bot_timezone Target timezone (e.g., 'Europe/Moscow', 'Asia/Kathmandu')
     * @param string $format Output format (default: 'd.m.Y в H:i')
     * @return string Formatted datetime in bot's timezone
     */
    public static function formatForDisplay($server_datetime, $bot_timezone = null, $format = 'd.m.Y в H:i')
    {
        if (empty($server_datetime)) {
            return '';
        }
        
        // Default to server timezone if bot timezone not provided
        if (empty($bot_timezone)) {
            $bot_timezone = self::getServerTimezone();
        }
        
        try {
            // Parse datetime as server timezone (what's in DB)
            $dt = new DateTime($server_datetime, new DateTimeZone(self::getServerTimezone()));
            // Convert to bot's timezone for display
            $dt->setTimezone(new DateTimeZone($bot_timezone));
            return $dt->format($format);
        } catch (Exception $e) {
            // Fallback: treat as server timezone and format without conversion
            return date($format, strtotime($server_datetime));
        }
    }
    
    /**
     * Convert server timezone datetime to bot timezone and return DateTime object
     * Useful when you need to do further manipulations
     * 
     * @param string $server_datetime DateTime string in server timezone
     * @param string $bot_timezone Target timezone
     * @return DateTime|null DateTime object in bot timezone, or null on error
     */
    public static function convertToBotTimezone($server_datetime, $bot_timezone = null)
    {
        if (empty($server_datetime)) {
            return null;
        }
        
        // Default to server timezone if bot timezone not provided
        if (empty($bot_timezone)) {
            $bot_timezone = self::getServerTimezone();
        }
        
        try {
            $server_tz = self::getServerTimezone();
            $dt = new DateTime($server_datetime, new DateTimeZone($server_tz));
            $dt->setTimezone(new DateTimeZone($bot_timezone));
            return $dt;
        } catch (Exception $e) {
            logEvent('TimezoneHelper: Conversion failed', [
                'input' => $server_datetime,
                'bot_tz' => $bot_timezone,
                'error' => $e->getMessage()
            ], 'ERROR');
            return null;
        }
    }
    
    /**
     * Convert bot timezone datetime to server timezone for database storage
     * Use this when receiving datetime input from users/admin panel
     * 
     * @param string $local_datetime DateTime string in bot's timezone
     * @param string $bot_timezone Source timezone (where the datetime is coming from)
     * @return string|null DateTime string in server timezone for database storage, or null on error
     */
    public static function convertToServerTimezone($local_datetime, $bot_timezone = null)
    {
        if (empty($local_datetime)) {
            return null;
        }
        
        // Default to server timezone if bot timezone not provided
        if (empty($bot_timezone)) {
            $bot_timezone = self::getServerTimezone();
        }
        
        try {
            // Parse datetime in bot's timezone
            $dt = new DateTime($local_datetime, new DateTimeZone($bot_timezone));
            // Convert to server timezone for storage
            $dt->setTimezone(new DateTimeZone(self::getServerTimezone()));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Format time only (H:i) for display in bot timezone
     * 
     * @param string $server_datetime DateTime string in server timezone
     * @param string $bot_timezone Target timezone
     * @return string Formatted time (e.g., '14:30')
     */
    public static function formatTimeOnly($server_datetime, $bot_timezone = null)
    {
        return self::formatForDisplay($server_datetime, $bot_timezone, 'H:i');
    }
    
    /**
     * Format date only for display in bot timezone
     * 
     * @param string $server_datetime DateTime string in server timezone
     * @param string $bot_timezone Target timezone
     * @return string Formatted date (e.g., '26.10.2025')
     */
    public static function formatDateOnly($server_datetime, $bot_timezone = null)
    {
        return self::formatForDisplay($server_datetime, $bot_timezone, 'd.m.Y');
    }
    
    /**
     * Date format used by {date} for a timezone's region: US m/d/Y, East Asia Y-m-d,
     * UK/Ireland/France/Spain/Italy/Portugal/Belgium, Latin America, Canada, India and Oceania d/m/Y,
     * everything else (incl. Russia and the rest of Europe) d.m.Y
     *
     * @param string|null $timezone
     * @return string 'm/d/Y', 'd/m/Y', 'Y-m-d' or 'd.m.Y'
     */
    public static function getDateFormat($timezone)
    {
        $timezone = (string)$timezone;

        if (preg_match('#^(America/(New_York|Detroit|Chicago|Denver|Boise|Phoenix|Los_Angeles|Anchorage|Juneau|Sitka|Nome|Adak|Menominee|Metlakatla|Yakutat|Indiana/.+|Kentucky/.+|North_Dakota/.+)|Pacific/Honolulu|US/.+)$#', $timezone)) {
            return 'm/d/Y';
        }
        if (preg_match('#^(Asia/(Tokyo|Shanghai|Chongqing|Harbin|Seoul|Taipei)|Japan|PRC|ROK)$#', $timezone)) {
            return 'Y-m-d';
        }
        if (preg_match('#^(America/.+|Europe/(London|Dublin|Paris|Madrid|Rome|Lisbon|Brussels)|Asia/(Kolkata|Calcutta)|Australia/.+|Pacific/(Auckland|Fiji)|Canada/.+)$#', $timezone)) {
            return 'd/m/Y';
        }
        return 'd.m.Y';
    }

    /**
     * Get current datetime in server timezone for database storage
     * Replacement for date('Y-m-d H:i:s')
     * 
     * @return string Current datetime in server timezone
     */
    public static function nowServer()
    {
        return date('Y-m-d H:i:s');
    }
    
    /**
     * Validate if timezone string is valid
     * 
     * @param string $timezone Timezone to validate
     * @return bool True if valid, false otherwise
     */
    public static function isValidTimezone($timezone)
    {
        try {
            new DateTimeZone($timezone);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get timezone offset in hours for display (e.g., "+3" for Moscow, "+5:45" for Nepal)
     * 
     * @param string $timezone Timezone to get offset for
     * @return string Formatted offset (e.g., '+3', '-5', '+5:45')
     */
    public static function getTimezoneOffset($timezone)
    {
        try {
            $tz = new DateTimeZone($timezone);
            $now = new DateTime('now', $tz);
            $offset_seconds = $tz->getOffset($now);
            
            $hours = floor($offset_seconds / 3600);
            $minutes = abs(floor(($offset_seconds % 3600) / 60));
            
            $sign = $offset_seconds >= 0 ? '+' : '-';
            $hours_abs = abs($hours);
            
            if ($minutes > 0) {
                return sprintf('%s%d:%02d', $sign, $hours_abs, $minutes);
            } else {
                return sprintf('%s%d', $sign, $hours_abs);
            }
        } catch (Exception $e) {
            return '+0';
        }
    }

    /**
     * Get bot timezone from bot_id
     * 
     * @param int $bot_id Bot ID
     * @param object $objDataOrPDO Data object, PDO object, or Bots object
     * @return string Bot timezone or server timezone as fallback
     */
    public static function getBotTimezoneFromBotId($bot_id, $objDataOrPDO)
    {
        if (empty($bot_id)) {
            return self::getServerTimezone();
        }
        // One query per bot and request: this is called for every variable read of a scenario
        if (isset(self::$botTimezoneCache[$bot_id])) {
            return self::$botTimezoneCache[$bot_id];
        }

        try {
            // Try using Bots object method if available
            if (method_exists($objDataOrPDO, 'getAllAboutBot')) {
                $botInfo = $objDataOrPDO->getAllAboutBot($bot_id);
                if (!empty($botInfo['timezone'])) {
                    return self::$botTimezoneCache[$bot_id] = $botInfo['timezone'];
                }
            }
            // Otherwise try direct PDO query
            else {
                $pdo = self::getPDOFromObject($objDataOrPDO);
                if ($pdo) {
                    $stmt = $pdo->prepare('SELECT timezone FROM bots WHERE id_bot = :bot_id LIMIT 1');
                    $stmt->execute(['bot_id' => $bot_id]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!empty($result['timezone'])) {
                        return self::$botTimezoneCache[$bot_id] = $result['timezone'];
                    }
                }
            }
        } catch (Exception $e) {
            // Fallback to server timezone
        }
        return self::getServerTimezone();
    }

    /** Forget the remembered timezones (a bot's, or all): call after changing bots.timezone or a scenario's bot */
    public static function forgetBotTimezone($bot_id = null)
    {
        if ($bot_id === null) {
            self::$botTimezoneCache = [];
        } else {
            unset(self::$botTimezoneCache[$bot_id]);
        }
        self::$scenarioTimezoneCache = []; // scenario => bot => timezone: any change can affect it
    }

    /**
     * Get bot timezone from schedule_id
     * 
     * @param int $schedule_id Schedule ID
     * @param object $objDataOrPDO Data object, PDO object, or Bots object
     * @return string Bot timezone or server timezone as fallback
     */
    public static function getBotTimezoneFromScheduleId($schedule_id, $objDataOrPDO)
    {
        try {
            $pdo = self::getPDOFromObject($objDataOrPDO);
            
            if ($pdo) {
                $stmt = $pdo->prepare('SELECT b.timezone 
                                    FROM schedules s
                                    JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                                    JOIN bots b ON sc.id_bot = b.id_bot
                                    WHERE s.id = :schedule_id
                                    LIMIT 1');
                $stmt->execute(['schedule_id' => $schedule_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!empty($result['timezone'])) {
                    return $result['timezone'];
                }
            }
        } catch (Exception $e) {
            logEvent('getBotTimezoneFromScheduleId: Exception', [
                'schedule_id' => $schedule_id,
                'error' => $e->getMessage()
            ], 'ERROR');
        }
        return self::getServerTimezone();
    }

    /**
     * Get bot timezone from scenario_id
     * 
     * @param int $scenario_id Scenario ID
     * @param object $objDataOrPDO Data object, PDO object, or Bots object
     * @return string Bot timezone or server timezone as fallback
     */
    public static function getBotTimezoneFromScenarioId($scenario_id, $objDataOrPDO)
    {
        if (empty($scenario_id)) {
            return self::getServerTimezone();
        }
        // One query per scenario and request (see getBotTimezoneFromBotId)
        if (isset(self::$scenarioTimezoneCache[$scenario_id])) {
            return self::$scenarioTimezoneCache[$scenario_id];
        }

        try {
            $pdo = self::getPDOFromObject($objDataOrPDO);
            if ($pdo) {
                $stmt = $pdo->prepare('SELECT b.timezone
                                    FROM scenarios sc
                                    JOIN bots b ON sc.id_bot = b.id_bot
                                    WHERE sc.id_scenario = :scenario_id
                                    LIMIT 1');
                $stmt->execute(['scenario_id' => $scenario_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!empty($result['timezone'])) {
                    return self::$scenarioTimezoneCache[$scenario_id] = $result['timezone'];
                }
            }
        } catch (Exception $e) {
            // Fallback to server timezone
        }
        return self::getServerTimezone();
    }

    /**
     * Helper method to extract PDO from various object types
     * 
     * @param object $obj Can be: PDO, Data object, Bots object, or any object with getPDO() method
     * @return PDO|null
     */
    private static function getPDOFromObject($obj)
    {
        // Already a PDO object
        if ($obj instanceof PDO) {
            return $obj;
        }
        
        // Has getPDO() method (like Data class)
        if (method_exists($obj, 'getPDO')) {
            return $obj->getPDO();
        }
        
        // Has objDatabase property with getPDO() method (like Base classes - Bots, etc.)
        if (isset($obj->objDatabase) && method_exists($obj->objDatabase, 'getPDO')) {
            return $obj->objDatabase->getPDO();
        }
        
        return null;
    }
}