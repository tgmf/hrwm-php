<?php
/*
History.php - ВЕРСИЯ ДЛЯ СТАРОГО PHP
*/
 
class History extends Base
{
    
    public function __construct(array $config)
    {
        parent::__construct($config); 
        
        $this->tablestests = $this->getFromConfig('tables.tests'); 
        $this->tablesTest = $this->getFromConfig('tables.test'); 
        $this->fsmstates = $this->getFromConfig('tables.fsm_states'); 
        $this->historyAnswers = $this->getFromConfig('tables.test_history_answers');  
        $this->historyHistoryTry = $this->getFromConfig('tables.test_history_try'); 
        $this->fsmStatesHistory = $this->getFromConfig('tables.fsm_states_history'); 
        
        $this->URLtest = $this->getFromConfig('redirects.test_controller_redirect_url');  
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

        if ((empty($data['text_answer']) || is_numeric($data['text_answer'])) && !empty($data['answer']) && !empty($data['text_info_block'])) {
            $question_text = $data['text_info_block'];
            $callback_data = $data['answer'];
            
            $pattern = '/' . preg_quote(trim($callback_data), '/') . '\.\s*([^\r\n]*?)(?=\s*\d+\.|$)/s';
            preg_match($pattern, $question_text, $matches);
            
            if (isset($matches[1])) {
                // ИСПРАВЛЕНИЕ: Сначала trim в переменную, потом empty
                $trimmed_match = trim($matches[1]);
                if (!empty($trimmed_match)) {
                    $data['text_answer'] = $trimmed_match;
                } else {
                    $data['text_answer'] = $callback_data;
                }
            } else {
                $data['text_answer'] = $callback_data;
            }
        }
        
        $allowed_fields = array(
            'id_user', 'id_bot', 'id_scenario', 'module_key',
            'module_id', 'chat_id', 'state_key', 'id_info_block',
            'text_info_block', 'text_answer', 'answer', 'score',
            'ai_assess_flag', 'ai_assess_prompt', 'ai_score',
            'num_try', 'block_tags', 'is_answer', 'date_time_created'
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
     * Builds history data array from step and user state
     * 
     * @param string|null $callback_data Callback data from button click
     * @param string|null $user_input_text Text input from user
     * @param array $stepData Step data from fsm_states
     * @param array $userState User state from fsm_subscribers
     * @param int $id_user User ID
     * @param int $id_bot Bot ID
     * @param int $id_scenario Scenario ID
     * @return array History data ready for saveFsmStep()
     */
    public function buildHistoryData($callback_data, $user_input_text, $stepData, $userState, $id_user, $id_bot, $id_scenario)
    {
        $history = array(
            'id_user' => $id_user,
            'id_bot' => $id_bot,
            'id_scenario' => $id_scenario,
            'module_key' => $userState['module_key'],
            'module_id' => $userState['module_id'],
            'chat_id' => $userState['chat_id'],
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
            $keyboard = json_decode($stepData['keyboard_json'], true);
            if ($keyboard && isset($keyboard['inline_keyboard'])) {
                foreach ($keyboard['inline_keyboard'] as $row) {
                    foreach ($row as $button) {
                        if ($button['callback_data'] === $callback_data) {
                            $text_answer = $button['text'];
                            break 2;
                        }
                    }
                }
            }
            
            $history['text_answer'] = $text_answer;
            $answer_parts = explode(':', $parts[0]);
            $history['answer'] = end($answer_parts);
            $history['score'] = isset($params['s']) ? (int)$params['s'] : 0;
        } else {
            // Handle text input
            $history['text_answer'] = $user_input_text;
            $history['answer'] = $user_input_text;
            $history['score'] = 0;
        }

        return $history;
    }

    /**
     * Считает сумму баллов для конкретной попытки пользователя.
     */
    public function getTotalScoreForTry($chat_id, $id_scenario, $try_number)
    {
        if ($try_number === null) return 0;

/*         $query = "
            SELECT SUM(score) as total_score 
            FROM {$this->fsmStatesHistory} 
            WHERE 
                chat_id = :chat_id AND 
                id_scenario = :id_scenario AND 
                num_try = :num_try
        "; */

        $query = "		
        SELECT SUM(score) as total_score 
        FROM {$this->fsmStatesHistory}
        WHERE id IN (
            SELECT MIN(id) 
            FROM {$this->fsmStatesHistory}
            WHERE 
                chat_id = :chat_id AND 
                id_scenario = :id_scenario AND 
                num_try = :num_try
            GROUP BY state_key
        )		
        ";
		 
        $params = array(
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario,
            'num_try' => $try_number
        );
        
        $result = $this->objDatabase->Query($query, $params, 1, 1);
        
        // ИСПРАВЛЕНИЕ: isset() для старых версий
        return isset($result[0]['total_score']) ? (int)$result[0]['total_score'] : 0;
    }

    /**
     * Получает всю историю ответов для конкретной попытки.
     */
    public function getHistoryForTry($chat_id, $id_scenario, $try_number)
    {
        if (empty($chat_id) || empty($id_scenario) || empty($try_number)) {
            return array();
        }
        
        $query = "SELECT `text_info_block`, `text_answer` FROM `{$this->fsmStatesHistory}` WHERE `chat_id` = :chat_id AND `id_scenario` = :id_scenario AND `num_try` = :num_try ORDER BY `id` ASC";
        $params = array('chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'num_try' => $try_number);
        $result = $this->objDatabase->Query($query, $params, 1, 1);
        return !empty($result) ? $result : array();
    }

    /**
     * Получает данные AI оценки для конкретной попытки пользователя.
     * 
     * @param int $chat_id ID пользователя в Telegram
     * @param int $id_bot ID бота
     * @param int $id_scenario ID сценария
     * @param int $try_number Номер попытки
    * @param bool $flat Если true, возвращает уплощенные данные для замены переменных. Если false, возвращает структурированные данные с массивом вопросов.
     * @return array Массив с данными AI оценки или значения по умолчанию
     */
    public function getAIAssessmentForTry($chat_id, $id_bot, $id_scenario, $try_number, $flat = true)
    {
        if (empty($chat_id) || empty($id_bot) || empty($id_scenario) || empty($try_number)) {
            return array(
                'ai_overall_score' => 0,
                'ai_verdict' => '',
                'ai_strengths' => '',
                'ai_weaknesses' => '',
                'ai_assessment' => ''
            );
        }
        
        $query = "SELECT assessment_data, overall_score, verdict, strengths, weaknesses, questions FROM ai_assessments WHERE chat_id = :chat_id AND id_bot = :id_bot AND id_scenario = :id_scenario AND num_try = :num_try LIMIT 1";
        $params = array(
            'chat_id' => $chat_id,
            'id_bot' => $id_bot,
            'id_scenario' => $id_scenario,
            'num_try' => $try_number
        );
        
        $result = $this->objDatabase->Query($query, $params, false, true);
        
        if ($result && !empty($result)) {
            // Prepare assessment data in expected format for the centralized method
            $assessmentData = array(
                'overall_score' => $result['overall_score'] ?? 0,
                'verdict' => $result['verdict'] ?? '',
                'strengths' => $result['strengths'] ?? '',
                'weaknesses' => $result['weaknesses'] ?? ''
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
        
        // Возвращаем значения по умолчанию если данных нет
        return array(
            'ai_overall_score' => 0,
            'ai_verdict' => '',
            'ai_strengths' => '',
            'ai_weaknesses' => '',
            'ai_assessment' => ''
        );
    }

    /**
     * Flatten assessment data for easy variable access in bot messages
     * Converts nested JSON to flat variables like {ai_overall_score}, {ai_q1_score}, etc.
     */
    public function flattenAssessmentData($assessmentData)
    {
        $flattened = [
            'ai_overall_score' => isset($assessmentData['overall_score']) ? $assessmentData['overall_score'] : 0,
            'ai_verdict' => isset($assessmentData['verdict']) ? $assessmentData['verdict'] : '',
            'ai_strengths' => isset($assessmentData['strengths']) ? $assessmentData['strengths'] : '',
            'ai_weaknesses' => isset($assessmentData['weaknesses']) ? $assessmentData['weaknesses'] : ''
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
        
        $summary = "🤖 <b>Оценка ИИ</b>\n\n";
        $summary .= "📊 <b>Общая оценка:</b> " . $flattened['ai_overall_score'] . "/10\n\n";
        $summary .= "💬 <b>Вердикт:</b>\n" . $flattened['ai_verdict'] . "\n\n";
        
        if (!empty($flattened['ai_strengths'])) {
            $summary .= "✅ <b>Сильные стороны:</b>\n" . $flattened['ai_strengths'] . "\n\n";
        }
        
        if (!empty($flattened['ai_weaknesses'])) {
            $summary .= "⚠️ <b>Слабые стороны:</b>\n" . $flattened['ai_weaknesses'] . "\n\n";
        }
        
        $questionCount = 0;
        $questionsBreakdown = "";
        if (isset($assessmentData['questions']) && is_array($assessmentData['questions'])) {
            foreach ($assessmentData['questions'] as $questionKey => $questionData) {
                $questionCount++;
                if (isset($questionData['score']) && isset($questionData['comment'])) {
                    $questionsBreakdown .= "Вопрос {$questionCount}: {$questionData['score']}/10 - {$questionData['comment']}\n";
                }
            }
        }
        
        if (!empty($questionsBreakdown)) {
            $summary .= "📝 <b>Детальная оценка:</b>\n" . $questionsBreakdown;
        }
        
        $flattened['ai_assessment'] = $summary;
        
        return $flattened;
    }
	
	 public function getHistoryData(
			$chat_id_history_tg_user,
			$id_bot_history_tg_user
	 )	
	 {
		if( $chat_id_history_tg_user != '' && $id_bot_history_tg_user != '')
		{ 
			$query = "
				SELECT * FROM {$this->historyAnswers}  
				WHERE 
					chat_id = :chat_id AND id_bot = :id_bot 
				AND 
					num_try = (
						SELECT MAX(num_try)
						FROM {$this->historyAnswers}
						WHERE chat_id = :chat_id AND id_bot = :id_bot
					)
				ORDER BY {$this->historyAnswers}.id ASC
			";	
			
			$params = 	array( 
							'chat_id' => $chat_id_history_tg_user,
							'id_bot' => $id_bot_history_tg_user
						);
					 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return($res);	
		}		 
	 }
		
    /**
     * Считает сумму баллов для ПОСЛЕДНЕЙ попытки.
     */
    public function getTotalScoreForScenario($chat_id, $id_scenario) {
        if (empty($chat_id) || empty($id_scenario)) {
            return 0;
        }

        $last_try_number = $this->getLastTryNumber($chat_id, $id_scenario);

        if ($last_try_number === 0) {
            return 0;
        }

        $query = "SELECT SUM(score) as total_score FROM `{$this->fsmStatesHistory}` WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND num_try = :num_try";
        $params = array(
            'chat_id' => $chat_id, 
            'id_scenario' => $id_scenario,
            'num_try' => $last_try_number
        );
        $result = $this->objDatabase->Query($query, $params, 1, 1);
        
        if (!empty($result) && isset($result[0]['total_score'])) {
            return (int)$result[0]['total_score'];
        }
        return 0;
    }

    /**
     * Получает номер последней попытки.
     */
    public function getLastTryNumber($chat_id, $id_scenario) {
        if (empty($chat_id) || empty($id_scenario)) {
            return 0;
        }

        $query = "SELECT MAX(num_try) as max_try FROM `{$this->fsmStatesHistory}` WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
        $params = array('chat_id' => $chat_id, 'id_scenario' => $id_scenario);
        $result = $this->objDatabase->Query($query, $params, 1, 1);

        if (!empty($result) && isset($result[0]['max_try'])) {
            return (int)$result[0]['max_try'];
        }
        
        return 0;
    }	
	
    /**
     * [НОВЫЙ МЕТОД] Находит самый последний балл пользователя по всем его анкетам.
     * @param int $chat_id
     * @return int Итоговый балл.
     */
    public function getLastTotalScore($chat_id)
    {
        if (empty($chat_id)) {
            return 0;
        }

        // Находим id_scenario и num_try для самой последней записи этого пользователя
        $query = "
            SELECT id_scenario, num_try 
            FROM `{$this->fsmStatesHistory}` 
            WHERE chat_id = :chat_id 
            ORDER BY id DESC 
            LIMIT 1
        ";
        $params = array('chat_id' => $chat_id);
        $last_attempt_info = $this->objDatabase->Query($query, $params, false, true);

        if (empty($last_attempt_info)) {
            return 0; // У пользователя нет истории
        }
        
        // Теперь, зная сценарий и попытку, вызываем уже существующий метод
        return $this->getTotalScoreForTry(
            $chat_id, 
            $last_attempt_info['id_scenario'], 
            $last_attempt_info['num_try']
        );
    }	
	
	
	
	
	
	
	
	
	
	
}