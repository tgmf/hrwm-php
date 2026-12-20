<?php
/*
History.php - ВЕРСИЯ ДЛЯ СТАРОГО PHP
*/
 
class History extends Base
{
    protected $fsmStates;
    protected $historyAnswers;
    protected $historyHistoryTry;
    protected $fsmStatesHistory;
    
    public function __construct(array $config)
    {
        parent::__construct($config); 
        
        $this->fsmStates = $this->getFromConfig('tables.fsm_states');
        $this->fsmStatesHistory = $this->getFromConfig('tables.fsm_states_history');
    } 

    /**
     * [СОВМЕСТИМАЯ ВЕРСИЯ] Сохраняет шаг FSM-сценария в историю.
     */
    public function saveFsmStep($data)
    {
        if (!is_array($data) || empty($data)) {
            return false;
        }
		
		
     // =================================================================
        // БЛОК ЗАЩИТЫ ОТ ДВОЙНЫХ НАЖАТИЙ (С ИСПРАВЛЕННЫМ СИНТАКСИСОМ)
        // =================================================================
        
/*         $debounce_seconds = 600; 

        if (isset($data['chat_id'], $data['id_info_block'])) {

            $sql_check = "SELECT `date_time_created` FROM `{$this->fsmStatesHistory}` 
                          WHERE `chat_id` = :chat_id AND `id_info_block` = :id_info_block
                          ORDER BY `id` DESC 
                          LIMIT 1";
            
            $check_params = array(
                'chat_id'       => $data['chat_id'],
                'id_info_block' => $data['id_info_block']
            );
            
            $last_answer_result = $this->objDatabase->Query($sql_check, $check_params, 1, 1);

            if (!empty($last_answer_result[0])) {
                $last_save_timestamp = strtotime($last_answer_result[0]['date_time_created']);
                $time_diff = time() - $last_save_timestamp;

                if ($time_diff < $debounce_seconds) {
                    return false;
                }
            }
        } */
        
        // =================================================================
        // КОНЕЦ БЛОКА ЗАЩИТЫ
        // =================================================================		

        $allowed_fields = array(
            'id_user', 'id_scenario', 'module_key',
            'module_id', 'chat_id', 'type_text', 'state_key', 'id_info_block',
            'text_info_block', 'text_answer', 'answer', 'score',
            'ai_assess_flag', 'ai_assess_prompt', 'ai_score',
            'num_try', 'block_tags', 'primary_tag', 'is_answer', 'date_time_created'
        );

        $columns_for_sql = array();
        $placeholders_for_sql = array();
        $params_for_execute = array();

        foreach ($allowed_fields as $field) {
            if (array_key_exists($field, $data)) {
                $columns_for_sql[] = "`" . $field . "`";
                $placeholder = ":" . $field;
                $placeholders_for_sql[] = $placeholder;
                $params_for_execute[$field] = $data[$field];
            }
        }
        
        if (empty($params_for_execute)) {
            return false;
        }

        $columns_string = implode(", ", $columns_for_sql);
        $placeholders_string = implode(", ", $placeholders_for_sql);
        
        $query = "INSERT INTO `{$this->fsmStatesHistory}` ($columns_string) VALUES ($placeholders_string)";
        
        $result = $this->objDatabase->Query($query, $params_for_execute, 0, 0);

        return $result ? true : false;
    }

    /**
     * The button of a block's keyboard that was pressed. Exact callback_data match first; otherwise by its first
     * part, "Sc:{id_scenario}:{state_key}:{answer}": the rest holds the block's id_state, which changes on every
     * scenario save, so a message sent before a save has no exact match.
     *
     * @param string|null $keyboard_json The block's keyboard_json
     * @param string      $callback_data Callback data from button click
     * @return array|null The button, null when the keyboard doesn't have it
     */
    public static function findPressedButton($keyboard_json, $callback_data)
    {
        $keyboard = json_decode((string)$keyboard_json, true);
        $event = explode('|', $callback_data)[0];
        $found = null;

        foreach ($keyboard['inline_keyboard'] ?? [] as $row) {
            foreach ($row as $button) {
                $data = $button['callback_data'] ?? '';
                if ($data === $callback_data) {
                    return $button;
                }
                if ($found === null && explode('|', $data)[0] === $event) {
                    $found = $button;
                }
            }
        }

        return $found;
    }

    /**
     * Builds history data array from step and user state
     *
     * @param string|null $callback_data Callback data from button click
     * @param string|null $user_input_text Text input from user
     * @param array $stepData Step data from fsm_states
     * @param array $userState User state from fsm_subscribers
     * @param int $id_user User ID
     * @param int $id_scenario Scenario ID
     * @return array History data ready for saveFsmStep()
     */
    public function buildHistoryData($callback_data, $user_input_text, $stepData, $userState, $id_user, $id_scenario)
    {
        // Validate type_text field
        $type_text = isset($stepData['type_text']) ? $stepData['type_text'] : '';
        
        // Log if type_text is missing to help investigate
        if (empty($type_text)) {
            logEvent('buildHistoryData: type_text is missing or empty', [
                'state_key' => isset($stepData['state_key']) ? $stepData['state_key'] : 'unknown',
                'id_state' => isset($stepData['id_state']) ? $stepData['id_state'] : 'unknown',
                'stepData_keys' => array_keys($stepData)
            ], 'WARNING');
        }

        $history = array(
            'id_user' => $id_user,
            'id_scenario' => $id_scenario,
            'module_key' => $userState['module_key'],
            'module_id' => $userState['module_id'],
            'chat_id' => $userState['chat_id'],
            'type_text' => $type_text,
            'state_key' => $userState['current_state'],
            'id_info_block' => $stepData['id_state'],
            'text_info_block' => $stepData['message_text'],
            'date_time_created' => date('Y-m-d H:i:s'),
            'block_tags' => null,
            'num_try' => null,
            'is_answer' => 0
        );
        
        // Determine block_tags and primary_tag
        $primary_tag = 'default'; // Fallback for backward compatibility
        
        if (!empty($stepData['block_tags'])) {
            $history['block_tags'] = $stepData['block_tags'];
            $block_tags_array = json_decode($stepData['block_tags'], true);
            
            if (!empty($block_tags_array) && is_array($block_tags_array) && !empty($block_tags_array[0])) {
                $primary_tag = $block_tags_array[0]; // First tag is primary
            }
        }
        // else: block_tags stays NULL, primary_tag stays 'default'
        
        // Save primary_tag to history record
        $history['primary_tag'] = $primary_tag;
        
        // Populate num_try based on primary_tag counter
        if (!empty($userState['current_try_with_tag'])) {
            $tag_counters = json_decode($userState['current_try_with_tag'], true);
            if (is_array($tag_counters) && isset($tag_counters[$primary_tag])) {
                $history['num_try'] = (int)$tag_counters[$primary_tag];
            }
        }
        // else: num_try stays NULL (counter doesn't exist yet for this tag)
        
        // Check if this step has saveUserAnswer action
        $actions = !empty($stepData['actions_json']) ? json_decode($stepData['actions_json'], true) : array();
        
        foreach ($actions as $action) {
            if (isset($action['function']) && $action['function'] === 'saveUserAnswer') {
                $history['is_answer'] = 1;
                
                // Extract AI assessment params if present
                if (!empty($action['params']) && is_array($action['params'])) {
                    if (isset($action['params']['ai_assess_flag'])) {
                        $history['ai_assess_flag'] = (int)$action['params']['ai_assess_flag'];
                    }
                    if (isset($action['params']['ai_assess_prompt'])) {
                        $history['ai_assess_prompt'] = $action['params']['ai_assess_prompt'];
                    }
                }
                break;
            }
        }
        
        // Handle callback data (button clicks)
        if ($callback_data && strpos($callback_data, '|') !== false) {
            $parts = explode('|', $callback_data);
            $params_str = isset($parts[1]) ? $parts[1] : '';
            parse_str($params_str, $params);
            
            $text_answer = '';
            $button_points = null;
            $button = self::findPressedButton($stepData['keyboard_json'] ?? null, $callback_data);
            if ($button !== null) {
                $text_answer = $button['text'];
                // Variable-based points, already resolved by the caller
                $button_points = isset($button['points']) ? (int)$button['points'] : null;
            }
            
            $history['text_answer'] = $text_answer;
            $answer_parts = explode(':', $parts[0]);
            $history['answer'] = end($answer_parts);
            $history['score'] = $button_points !== null
                ? $button_points
                : (isset($params['s']) ? (int)$params['s'] : 0);
        } else {
            // Handle text input
            $history['text_answer'] = $user_input_text;
            $history['answer'] = $user_input_text;
            $history['score'] = 0;
        }

        // Bare-numeral button label (e.g. "1"): recover the real option text
        // from a numbered list in the question text ("1. Да.\n2. Нет.")
        if ((empty($history['text_answer']) || is_numeric($history['text_answer'])) && !empty($history['answer']) && !empty($history['text_info_block'])) {
            $question_text = $history['text_info_block'];
            $callback_answer = $history['answer'];

            $pattern = '/' . preg_quote(trim($callback_answer), '/') . '\.\s*([^\r\n]*?)(?=\s*\d+\.|$)/s';
            preg_match($pattern, $question_text, $matches);

            $trimmed_match = isset($matches[1]) ? trim($matches[1]) : '';
            $history['text_answer'] = $trimmed_match !== '' ? $trimmed_match : $callback_answer;
        }

        return $history;
    }

    /**
     * Считает сумму баллов для конкретной попытки пользователя (всего квиза/опросника с данным тегом).
     *
     * @param int $chat_id Chat ID пользователя
     * @param int $id_scenario ID сценария
     * @param array|null $stepData Данные шага для автоопределения тега (если null, используется 'default')
     * @param string|null $explicit_tag Явно указанный тег (переопределяет stepData)
     * @param int|null $explicit_attempt Явно указанная попытка (переопределяет текущий счетчик)
     * @return int Сумма баллов
     */
    public function getTotalScoreForTry($chat_id, $id_scenario, $stepData = null, $explicit_tag = null, $explicit_attempt = null)
    {
        // Use helper to resolve tag and attempt from history
        $resolved = $this->resolveTagAndAttempt($chat_id, $id_scenario, $stepData, $explicit_tag, $explicit_attempt);
        $tag = $resolved['tag'];
        $try_number = $resolved['attempt'];

        if ($try_number === null || $try_number === 0) {
            return 0;
        }

        // Query history for this tag + attempt
        // NOTE: primary_tag is virtual - extract from block_tags JSON or use 'default'
        $query = "
        SELECT SUM(score) as total_score
        FROM {$this->fsmStatesHistory}
        WHERE id IN (
            SELECT MIN(id)
            FROM {$this->fsmStatesHistory}
            WHERE
                chat_id = :chat_id AND
                id_scenario = :id_scenario AND
                num_try = :num_try AND
                is_answer = 1 AND
                (
                    (block_tags IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(block_tags, '$[0]')) = :tag)
                    OR (block_tags IS NULL AND :tag = 'default')
                )
            GROUP BY state_key
        )
        ";

        $params = array(
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario,
            'num_try' => $try_number,
            'tag' => $tag
        );

        $result = $this->objDatabase->Query($query, $params, 1, 1);

        return isset($result[0]['total_score']) ? (int)$result[0]['total_score'] : 0;
    }

    /**
     * Gets history entries for a specific try attempt.
     * Supports tag-based filtering and auto-detection from stepData.
     *
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param array|null $stepData Step data for auto-detecting tag (optional)
     * @param string|null $explicit_tag Explicit tag override (optional)
     * @param int|null $explicit_attempt Explicit attempt override (optional)
     * @param bool $include_date Include date_time_created in results (default true)
     * @param bool $only_answers Only return entries with non-empty answers (default false)
     * @return array Array of history entries
     */
    public function getHistoryForTry(
        $chat_id,
        $id_scenario,
        $stepData = null,
        $explicit_tag = null,
        $explicit_attempt = null,
        $include_date = true,
        $only_answers = false
    ) {
        if (empty($chat_id) || empty($id_scenario)) {
            return array();
        }

        // Use helper to resolve tag and attempt from history
        $resolved = $this->resolveTagAndAttempt($chat_id, $id_scenario, $stepData, $explicit_tag, $explicit_attempt);
        $tag = $resolved['tag'];
        $attempt = $resolved['attempt'];

        if ($attempt === null || $attempt === 0) {
            return array();
        }

        // Build SELECT clause
        $select_fields = '`text_info_block`, `text_answer`';
        if ($include_date) {
            $select_fields .= ', `date_time_created`';
        }

        // Build WHERE clause
        // NOTE: primary_tag is virtual - extract from block_tags JSON or use 'default'
        $where_conditions = '`chat_id` = :chat_id
            AND `id_scenario` = :id_scenario
            AND `num_try` = :num_try
            AND (
                (`block_tags` IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(`block_tags`, \'$[0]\')) = :tag)
                OR (`block_tags` IS NULL AND :tag = \'default\')
            )';

        if ($only_answers) {
            $where_conditions .= ' AND `is_answer` = 1';
        }

        $query = "SELECT {$select_fields}
                FROM `{$this->fsmStatesHistory}`
                WHERE {$where_conditions}
                ORDER BY `id` ASC";

        $params = array(
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario,
            'num_try' => $attempt,
            'tag' => $tag
        );

        $result = $this->objDatabase->Query($query, $params, 1, 1);
        return !empty($result) ? $result : array();
    }

    /**
     * Fetches AI assessment for the user's current attempt in a scenario.
     *
     * @param string|int $chat_id
     * @param int        $id_scenario
     * @param array|null $stepData        Step data for tag auto-detection
     * @param bool       $flat            True = flattened vars, False = structured
     * @param string|null $explicit_tag   Override tag
     * @param int|null   $explicit_attempt Override attempt number
     * @return array
     */
    public function getAIAssessmentForTry($chat_id, $id_scenario, $stepData = null, $flat = true, $explicit_tag = null, $explicit_attempt = null)
    {
        $default_response = [
            'ai_overall_score' => 0,
            'ai_verdict'       => '',
            'ai_strengths'     => '',
            'ai_weaknesses'    => '',
            'ai_assessment'    => ''
        ];

        if (empty($chat_id) || empty($id_scenario)) return $default_response;

        $resolved   = $this->resolveTagAndAttempt($chat_id, $id_scenario, $stepData, $explicit_tag, $explicit_attempt);
        $tag        = $resolved['tag'];
        $try_number = $resolved['attempt'];

        if ($try_number === null || $try_number === 0) return $default_response;
        
        $query = 'SELECT assessment_data, overall_score, verdict, strengths, weaknesses, questions
                FROM ai_assessments
                WHERE chat_id = :chat_id
                AND id_scenario = :id_scenario
                AND num_try = :num_try
                AND primary_tag = :primary_tag';

        $params = [
            'chat_id'     => $chat_id,
            'id_scenario' => $id_scenario,
            'num_try'     => $try_number,
            'primary_tag' => $tag
        ];

        $result = $this->objDatabase->Query($query, $params, 0, 1);

        if ($result && !empty($result)) {
            // Prepare assessment data in expected format for the centralized method
            $assessmentData = array(
                'ai_overall_score' => $result['overall_score'] ?? 0,
                'ai_verdict' => $result['verdict'] ?? '',
                'ai_strengths' => $result['strengths'] ?? '',
                'ai_weaknesses' => $result['weaknesses'] ?? ''
            );

            // Add questions data if it exists
            if (!empty($result['questions'])) {
                $questions = json_decode($result['questions'], true);
                if (is_array($questions)) {
                    $assessmentData['questions'] = $questions;
                }
            }

            // Return flattened or structured based on parameter
            if ($flat) {
                return $this->flattenAssessmentData($assessmentData);
            } else {
                // Return structured data with questions array intact
                return $assessmentData;
            }
        }

        return $default_response;
    }

    /**
     * Flatten assessment data for easy variable access in bot messages
     * Converts nested JSON to flat variables like {ai_overall_score}, {ai_q1_score}, etc.
     */
    public function flattenAssessmentData($assessmentData)
    {
        $flattened = [
            'ai_overall_score' => $assessmentData['overall_score'] ?? 0,
            'ai_verdict' => $assessmentData['verdict'] ?? '',
            'ai_strengths' => $assessmentData['strengths'] ?? '',
            'ai_weaknesses' => $assessmentData['weaknesses'] ?? ''
        ];
        
        // Flatten per-question scores
        if (isset($assessmentData['questions']) && is_array($assessmentData['questions'])) {
            foreach ($assessmentData['questions'] as $questionKey => $questionData) {
                if (isset($questionData['score'])) {
                    $flattened["ai_{$questionKey}_score"] = $questionData['score'];
                }
                if (isset($questionData['comment'])) {
                    $flattened["ai_{$questionKey}_comment"] = $questionData['comment'];
                }
            }
        }
        
        // ai_assessment is HTML (shown with parse_mode=HTML): the model's text in it is escaped
        $h = fn($text) => htmlspecialchars((string)$text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $summary = "🤖 <b>Оценка ИИ</b>\n\n";
        $summary .= "📊 <b>Общая оценка:</b> " . $h($flattened['ai_overall_score']) . "/10\n\n";
        $summary .= "💬 <b>Вердикт:</b>\n" . $h($flattened['ai_verdict']) . "\n\n";

        if (!empty($flattened['ai_strengths'])) {
            $summary .= "✅ <b>Сильные стороны:</b>\n" . $h($flattened['ai_strengths']) . "\n\n";
        }

        if (!empty($flattened['ai_weaknesses'])) {
            $summary .= "⚠️ <b>Слабые стороны:</b>\n" . $h($flattened['ai_weaknesses']) . "\n\n";
        }
        
        $questionCount = 0;
        $questionsBreakdown = "";
        if (isset($assessmentData['questions']) && is_array($assessmentData['questions'])) {
            foreach ($assessmentData['questions'] as $questionKey => $questionData) {
                $questionCount++;
                if (isset($questionData['score']) && isset($questionData['comment'])) {
                    $questionsBreakdown .= "Вопрос {$questionCount}: " . $h($questionData['score']) . "/10 - " . $h($questionData['comment']) . "\n";
                }
            }
        }
        
        if (!empty($questionsBreakdown)) {
            $summary .= "📝 <b>Детальная оценка:</b>\n" . $questionsBreakdown;
        }
        
        $flattened['ai_assessment'] = $summary;
        
        return $flattened;
    }
	
	/**
     * Returns all history entries for the user's latest attempt in a given scenario.
     * Used by historyController to display the candidate's answer history.
     *
     * Fetches the MAX(num_try) subquery to always show the most recent session.
     * Note: once date_time_archived is implemented, add AND date_time_archived IS NULL here.
     *
     * @param string|int $chat_id       Telegram chat ID
     * @param int        $id_scenario   Scenario ID
     * @return array|null
     */
    public function getHistoryData($chat_id, $id_scenario)
    {
        if (empty($chat_id) || empty($id_scenario)) return null;

        // [DEBUG]
        log_to_file('[History::getHistoryData] chat_id=' . $chat_id . ' id_scenario=' . $id_scenario);

        $query = "
            SELECT * FROM {$this->historyAnswers}
            WHERE
                chat_id = :chat_id
            AND id_scenario = :id_scenario
            AND num_try = (
                SELECT MAX(num_try)
                FROM {$this->historyAnswers}
                WHERE chat_id = :chat_id2 AND id_scenario = :id_scenario2
            )
            ORDER BY {$this->historyAnswers}.id ASC
        ";

        $params = [
            'chat_id'      => $chat_id,
            'id_scenario'  => $id_scenario,
            'chat_id2'     => $chat_id,
            'id_scenario2' => $id_scenario
        ];

        $res = $this->objDatabase->Query($query, $params, 1, 1);
        return empty($res) ? null : $res;
    }

     /**
     * Gets all unique tags with their latest attempt numbers for a user in a scenario.
     * Only returns tags where the user actually answered questions (is_answer=1).
     *
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @return array Array of ['primary_tag' => string, 'latest_try' => int] or empty array
     */
    public function getTagsWithLatestAttempts($chat_id, $id_scenario)
    {
        if (empty($chat_id) || empty($id_scenario)) {
            return array();
        }
        
        $query = "
            SELECT 
                COALESCE(JSON_UNQUOTE(JSON_EXTRACT(block_tags, '$[0]')), 'default') as primary_tag,
                MAX(num_try) as latest_try
            FROM {$this->fsmStatesHistory}
            WHERE chat_id = :chat_id
              AND id_scenario = :id_scenario
              AND is_answer = 1
            GROUP BY primary_tag
            ORDER BY primary_tag ASC
        ";
 
        $params = array(
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario
        );
 
        return $this->objDatabase->Query($query, $params, true, true);
    }

    /**
     * Helper method to resolve tag from stepData or explicit parameter.
     * Centralizes the logic for determining which tag to query.
     *
     * @param array|null $stepData Step data for auto-detecting tag (optional)
     * @param string|null $explicit_tag Explicit tag override (optional)
     * @return string The resolved tag ('default' if not found)
     */
    public function resolveTag($stepData = null, $explicit_tag = null)
    {
        $tag = 'default';

        if ($explicit_tag !== null) {
            // Explicit tag overrides stepData
            $tag = $explicit_tag;
        } elseif (is_array($stepData) && !empty($stepData['block_tags'])) {
            // Auto-detect from stepData
            $block_tags_array = json_decode($stepData['block_tags'], true);
            if (!empty($block_tags_array) && is_array($block_tags_array) && !empty($block_tags_array[0])) {
                $tag = $block_tags_array[0]; // First tag is primary
            }
        }

        return $tag;
    }

    /**
     * Helper method to resolve tag and attempt number from history.
     * Always uses MAX(num_try) from actual history data (not subscriber counter).
     *
     * This ensures we only query attempts that have actual data:
     * - If user abandons attempt (no answers) → no history records → returns null
     * - If user completes attempt → history exists → returns that attempt number
     *
     * @param int $chat_id Chat ID
     * @param int $id_scenario Scenario ID
     * @param array|null $stepData Step data for auto-detecting tag (optional)
     * @param string|null $explicit_tag Explicit tag override (optional)
     * @param int|null $explicit_attempt Explicit attempt override (optional)
     * @return array ['tag' => string, 'attempt' => int|null] Returns null attempt if no history found
     */
    public function resolveTagAndAttempt($chat_id, $id_scenario, $stepData = null, $explicit_tag = null, $explicit_attempt = null)
    {
        // Determine tag
        $tag = $this->resolveTag($stepData, $explicit_tag);

        // --- DETERMINE ATTEMPT FROM HISTORY ---
        $attempt = null;

        if ($explicit_attempt !== null) {
            // Explicit attempt overrides lookup
            $attempt = (int)$explicit_attempt;
        } else {
            // Look up MAX(num_try) for this tag from history (actual data)
            // NOTE: primary_tag is virtual - we extract it from block_tags JSON or use 'default'
            $query = "
                SELECT MAX(num_try) as last_try 
                FROM {$this->fsmStatesHistory} 
                WHERE chat_id = :chat_id 
                AND id_scenario = :id_scenario 
                AND (
                    (block_tags IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(block_tags, '\$[0]')) = :tag)
                    OR (block_tags IS NULL AND :tag2 = 'default')
                )
            ";
            
            $params = array(
                'chat_id' => $chat_id,
                'id_scenario' => $id_scenario,
                'tag' => $tag,
                'tag2' => $tag
            );
            
            $result = $this->objDatabase->Query($query, $params, false, true);

            if (!empty($result) && isset($result['last_try']) && $result['last_try'] !== null) {
                $attempt = (int)$result['last_try'];
            }
        }

        return array(
            'tag' => $tag,
            'attempt' => $attempt
        );
    }

    /**
     * Gets the most recent tag and attempt from history regardless of tag.
     * Useful for routers/triggers that don't have their own tag.
     * 
     * @param int $chat_id Chat ID
     * @param int $id_scenario Scenario ID
     * @return array ['tag' => string, 'attempt' => int|null] Most recent tag and attempt, or null if no history
     */
    public function getMostRecentTagAndAttempt($chat_id, $id_scenario)
    {
        $query = "
            SELECT 
                COALESCE(JSON_UNQUOTE(JSON_EXTRACT(block_tags, '\$[0]')), 'default') as tag,
                MAX(num_try) as max_try
            FROM {$this->fsmStatesHistory}
            WHERE chat_id = :chat_id AND id_scenario = :id_scenario
            GROUP BY COALESCE(JSON_UNQUOTE(JSON_EXTRACT(block_tags, '\$[0]')), 'default')
            ORDER BY max_try DESC
            LIMIT 1
        ";
        
        $params = array(
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario
        );
        
        $result = $this->objDatabase->Query($query, $params, false, true);
        
        if ($result && !empty($result)) {
            return array(
                'tag' => $result['tag'],
                'attempt' => (int)$result['max_try']
            );
        }
        
        return array(
            'tag' => 'default',
            'attempt' => null
        );
    }

}