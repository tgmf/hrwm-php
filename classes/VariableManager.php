<?php
/**
 * VariableManager - Unified variable lifecycle management
 * 
 * Handles:
 * 1. Registry: Define available variables for UI
 * 2. Persistence: Store variables in DB (scenario_variables JSON)
 * 3. Replacement: Read variables and replace in message text
 * 
 * All variable operations should go through this class.
 */

class VariableManager extends Base
{
    private $tableFsmSubscribers;
    
    public function __construct(array $config)
    {
        // Call parent constructor
        parent::__construct($config);
        
        // Get table names from config
        $this->tableFsmSubscribers = $this->getFromConfig('tables.fsm_subscribers');
    }

    /**
     * Set variables - Persists to DB and returns for context merge
     * 
     * Actions should call this and RETURN the result
     * 
     * @param array $variables Variables to set (without braces in keys)
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param string $tag Tag for isolation
     * @return array Same variables (for botIndex to merge into runtime_context)
     */
    public function set($variables, $chat_id, $id_bot, $tag)
    {
        if (empty($variables) || !is_array($variables)) {
            logEvent('VariableManager::set called with invalid variables', [
                'variables' => $variables
            ], 'WARNING');
            return [];
        }
        
        if (empty($tag)) $tag = 'default';
        
        // Read current scenario_variables
        $all_vars = $this->readVarsFromDB($chat_id, $id_bot);
        
        // Initialize tag if doesn't exist
        if (!isset($all_vars[$tag])) {
            $all_vars[$tag] = [];
        }
        
        // Merge new variables under tag
        foreach ($variables as $key => $value) {
            $all_vars[$tag][$key] = $value;
        }
        
        // Write back to DB
        $this->writeVarsToDB($chat_id, $id_bot, $all_vars);
        
        logEvent('VariableManager: Variables set', [
            'tag' => $tag,
            'count' => count($variables),
            'keys' => array_keys($variables)
        ]);
        
        // Return for botIndex to merge into runtime_context
        return $variables;
    }
    
    /**
     * Replace variables in message text
     * 
     * Smart loading:
     * 1. Check context first (free, already in memory)
     * 2. Load from DB only if needed variables missing
     * 3. Return updated context (for possible routers downstream)
     * 
     * Supports two syntaxes:
     * - {variable_name} - Uses current tag scope
     * - {tag_name:variable_name} - Explicit tag scope (cross-tag access)
     * 
     * @param array $stepData Step containing 'message_text'
     * @param string $chat_id User's chat ID
     * @param array $context Runtime context (passed by reference, will be updated)
     * @param Subscribers $objSubscribers Subscribers object for system vars
     * @param History $objHistory History object for tag resolution
     * @param int $id_bot Bot ID
     * @return string Text with variables replaced
     */
    public function replaceVarsInText($stepData, $chat_id, &$context, $objSubscribers, $objHistory, $id_bot = null)
    {
        $text = isset($stepData['message_text']) ? $stepData['message_text'] : '';
        
        // Early exit: no variables
        if (strpos($text, '{') === false) {
            return $text;
        }

        // Get id_bot from context if not provided
        if ($id_bot === null) {
            $id_bot = isset($context['id_bot']) ? $context['id_bot'] : null;
        }

        $replacements = [];
        $needed_simple_keys = [];
        $tag_matches = [];
        $this->extractVariableKeys($text, $needed_simple_keys, $tag_matches);

        // Ensure simple variables are in context: {variable_name}      
        if (!empty($needed_simple_keys)) {
           $this->ensureVarsInContext($needed_simple_keys, $context, $chat_id, $id_bot, $stepData, $objSubscribers, $objHistory);
        
            // Build replacements from context
            foreach ($needed_simple_keys as $key) {
                $var = '{' . $key . '}';
                if ($key === 'username' && isset($context[$key])) {
                    $replacements[$var] = $this->tgUsername($context[$key]);
                } else {
                    $replacements[$var] = isset($context[$key]) ? $context[$key] : '';
                }
            }
        }

        // Handle tagged variables: {tag:variable_name}
        if (!empty($tag_matches[0])) {
            $all_vars = $this->readVarsFromDB($chat_id, $id_bot); // Get vars for all tags
            
            for ($i = 0; $i < count($tag_matches[0]); $i++) {
                $full_match = $tag_matches[0][$i]; // '{first_quiz:total_score}'
                $tag = $tag_matches[1][$i];         // 'first_quiz'
                $var_name = $tag_matches[2][$i];    // 'total_score'
                
                $value = isset($all_vars[$tag][$var_name]) ? $all_vars[$tag][$var_name] : '';
                
                if ($var_name === 'username' && !empty($value)) {
                    $replacements[$full_match] = $this->tgUsername($value);
                } else {
                    $replacements[$full_match] = $value;
                }
            }
        }

        // Replace all variables in one pass
        // Use strtr() instead of str_replace() to preserve UTF-8 multibyte characters (emojis)
        return strtr($text, $replacements);
    }
    
    // ==========================================
    // PRIVATE HELPERS
    // ==========================================

    /**
     * Extract variable keys from text
     * Supports {variable} and {tag:variable} syntax
     * 
     * @param string $text Text containing variables
     * @param array $simple_keys Array to append simple variable keys (by reference)
     * @param array $tag_matches Array to store preg_match_all results for tagged vars (by reference)
     */
    private function extractVariableKeys($text, &$simple_keys, &$tag_matches)
    {
        // Extract simple variables: {variable_name}
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $text, $simple_matches);
        if (!empty($simple_matches[1])) {
            foreach ($simple_matches[1] as $var) {
                // Skip if it's actually part of a tagged variable
                if (strpos($text, '{' . $var . ':') === false) {
                    $simple_keys[] = $var;
                }
            }
        }
        
        // Extract tag-prefixed variables: {tag:variable}
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*):([a-zA-Z_][a-zA-Z0-9_]*)\}/', $text, $tag_matches);
    }
    
    /**
     * Read scenario_variables from database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param string|null $tag If provided, return only this tag's variables
     * @return array Parsed JSON or empty array
     */
    private function readVarsFromDB($chat_id, $id_bot, $tag = null)
    {
        if (empty($chat_id) || empty($id_bot)) {
            return [];
        }
        
        $query = "SELECT scenario_variables 
                  FROM {$this->tableFsmSubscribers} 
                  WHERE chat_id = :chat_id AND id_bot = :id_bot 
                  LIMIT 1";
        
        $result = $this->objDatabase->Query($query, [
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ], false, true);
        
        if (empty($result) || empty($result['scenario_variables'])) {
            logEvent('[VariableManager] readVarsFromDB: No data found for chat_id=' . $chat_id);
            return [];
        }
        
        $all_vars = json_decode($result['scenario_variables'], true);
        if (!is_array($all_vars)) {
            return [];
        }
        
        // Return only specific tag's variables if tag provided
        if ($tag !== null) {
            return isset($all_vars[$tag]) ? $all_vars[$tag] : [];
        }
        
        // Return all tags structure
        return $all_vars;
    }
    
    /**
     * Write scenario_variables to database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param array $all_vars Complete variable structure with all tags
     * @return bool Success
     */
    private function writeVarsToDB($chat_id, $id_bot, $all_vars)
    {
        if (empty($chat_id) || empty($id_bot)) {
            return false;
        }
        
        $json = json_encode($all_vars, JSON_UNESCAPED_UNICODE);
        
        $query = "UPDATE {$this->tableFsmSubscribers} 
                SET scenario_variables = :vars 
                WHERE chat_id = :chat_id AND id_bot = :id_bot";
        
        $this->objDatabase->Query($query, [
            'vars' => $json,
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ], 0, 0);
        
        return true;
    }

    /**
     * Ensure context has all needed variables
     * Loads from DB if any are missing
     * 
     * NOTE: In webhook context (botIndex), system vars are pre-populated from $update
     * to avoid DB query. This method only queries DB when:
     * 1. Running in cron/triggered context (no webhook data)
     * 2. System vars missing from context
     * 
     * @param array $needed_keys Variable keys (without braces)
     * @param array $context Current context (passed by reference)
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param array $stepData Step data for tag resolution
     * @param Subscribers $objSubscribers Subscribers object (null in webhook context)
     * @param History $objHistory History object
     * @return array Updated context
     */
    private function ensureVarsInContext($needed_keys, &$context, $chat_id, $id_bot, $stepData, $objSubscribers, $objHistory)
    {
        $system_var_keys = ['first_name', 'last_name', 'username', 'chat_id'];
        
        // === SYSTEM VARIABLES ===
        
        // Check if ANY system vars are missing
        $needs_system_vars = false;
        foreach ($needed_keys as $key) {
            if (in_array($key, $system_var_keys) && !isset($context[$key])) {
                $needs_system_vars = true;
                break;  // One missing = need to query
            }
        }
        
        // Query once, set all (no individual checks when setting)
        if ($needs_system_vars && $objSubscribers) {
            $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot);
            if (!empty($subscriber_data)) {
                $d = $subscriber_data[0];
                
                // Set ALL system vars (overwrite even if some existed)
                $context['first_name'] = $d['first_name'] ?? '';
                $context['last_name'] = $d['last_name'] ?? '';
                $context['username'] = $d['user_name'] ?? '';
                $context['chat_id'] = $chat_id;
                
                // Custom variables
                if (!empty($d['custom_variables'])) {
                    $custom_vars = json_decode($d['custom_variables'], true);
                    if (is_array($custom_vars)) {
                        foreach ($custom_vars as $key => $value) {
                            $context[$key] = $value;
                        }
                    }
                }
            }
        }
        
        // === SCENARIO VARIABLES ===
        
        // Check if ANY scenario vars are missing
        $need_db = false;
        foreach ($needed_keys as $key) {
            if (!in_array($key, $system_var_keys) && !isset($context[$key])) {
                $need_db = true;
                break;  // One missing = need to query
            }
        }
        
        // Load all for tag, merge all (no individual checks)
        if ($need_db && $objHistory) {
            $tag = $objHistory->resolveTag($stepData);
            $db_vars = $this->readVarsFromDB($chat_id, $id_bot, $tag);
            $context = array_merge($db_vars, $context);
        }
        
        return $context;
    }

    /**
     * Format username with @ prefix for display purposes
     * 
     * @param string $username Raw username from DB (without @)
     * @return string Formatted username with @ or empty string
     */
    private function tgUsername($username)
    {
        return !empty($username) ? '@' . $username : '';
    }
}