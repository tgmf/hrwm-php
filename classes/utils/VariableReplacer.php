<?php
/**
 * Centralized variable replacement utility
 * Handles all variable substitution for both webhook (botIndex.php) and cron (trigger_checker.php)
 */

class VariableReplacer
{
    /**
     * Replace variables in step text with actual values
     * 
     * @param array $stepData Full step data array (must contain 'message_text')
     * @param string $chat_id User's chat ID
     * @param array $context Additional context variables
     * @param int $id_bot Bot ID (optional, will try to get from context)
     * @param int $id_scenario Scenario ID (optional, will try to get from context)
     * @return string Text with variables replaced
     */
    public static function replace($stepData, $chat_id, $context = [], $id_bot = null, $id_scenario = null)
    {
        global $objSubscribers, $objHistory, $objFSM;
        
        // Extract text from stepData
        $text = isset($stepData['message_text']) ? $stepData['message_text'] : '';
        
        // Quick exit if no variables to replace
        if (strpos($text, '{') === false) {
            return $text;
        }
        
        // Get id_bot and id_scenario from context if not provided
        if ($id_bot === null) {
            $id_bot = isset($context['id_bot']) ? $context['id_bot'] : null;
        }
        if ($id_scenario === null) {
            $id_scenario = isset($context['id_scenario']) ? $context['id_scenario'] : null;
        }
        
        $replacements = [];
        
        // ===================================================================
        // STEP 1: Basic subscriber data (name, username, etc.)
        // ===================================================================
        if ($id_bot && $objSubscribers) {
            $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot);
            if (!empty($subscriber_data)) {
                $subscriber_data = $subscriber_data[0];
                
                $replacements['{first_name}'] = $subscriber_data['first_name'] ?? '';
                $replacements['{last_name}'] = $subscriber_data['last_name'] ?? '';
                $replacements['{username}'] = $subscriber_data['user_name'] ?? '';
                $replacements['{chat_id}'] = $chat_id;
                
                // Custom variables from subscribers table
                if (!empty($subscriber_data['custom_variables'])) {
                    $custom_vars = json_decode($subscriber_data['custom_variables'], true);
                    if (is_array($custom_vars)) {
                        foreach ($custom_vars as $key => $value) {
                            $replacements['{' . $key . '}'] = $value;
                        }
                    }
                }
            }
        }
        
        // ===================================================================
        // STEP 2: Scenario-specific variables (NEW TAG-AWARE SYSTEM)
        // ===================================================================
        if ($id_bot && $id_scenario && $objFSM && $objHistory) {
            // Resolve tag from the step being displayed
            $current_tag = $objHistory->resolveTag($stepData);
            
            // Get all variables for this tag from scenario_variables
            $scenario_vars = $objFSM->getScenarioVariables($chat_id, $id_bot, null, $current_tag);
            
            if (!empty($scenario_vars)) {
                // AI-related variables
                if (isset($scenario_vars['ai_overall_score'])) {
                    $replacements['{ai_overall_score}'] = $scenario_vars['ai_overall_score'];
                }
                if (isset($scenario_vars['ai_verdict'])) {
                    $replacements['{ai_verdict}'] = $scenario_vars['ai_verdict'];
                }
                if (isset($scenario_vars['ai_strengths'])) {
                    $replacements['{ai_strengths}'] = $scenario_vars['ai_strengths'];
                }
                if (isset($scenario_vars['ai_weaknesses'])) {
                    $replacements['{ai_weaknesses}'] = $scenario_vars['ai_weaknesses'];
                }
                
                // Booking-related variables
                if (isset($scenario_vars['booking_status'])) {
                    $replacements['{booking_status}'] = $scenario_vars['booking_status'];
                }
                if (isset($scenario_vars['booking_time_formatted'])) {
                    $replacements['{booking_time_formatted}'] = $scenario_vars['booking_time_formatted'];
                }
                if (isset($scenario_vars['booking_date'])) {
                    $replacements['{booking_date}'] = $scenario_vars['booking_date'];
                }
                if (isset($scenario_vars['booking_time_start'])) {
                    $replacements['{booking_time_start}'] = $scenario_vars['booking_time_start'];
                }
                if (isset($scenario_vars['booking_time_end'])) {
                    $replacements['{booking_time_end}'] = $scenario_vars['booking_time_end'];
                }
                
                // Counter variables
                if (isset($scenario_vars['cancellation_count'])) {
                    $replacements['{cancellation_count}'] = $scenario_vars['cancellation_count'];
                }
                if (isset($scenario_vars['reschedule_count'])) {
                    $replacements['{reschedule_count}'] = $scenario_vars['reschedule_count'];
                }
                if (isset($scenario_vars['attempt_count'])) {
                    $replacements['{attempt_count}'] = $scenario_vars['attempt_count'];
                }
                
                // Score and results
                if (isset($scenario_vars['total_score'])) {
                    $replacements['{total_score}'] = $scenario_vars['total_score'];
                }
                if (isset($scenario_vars['results'])) {
                    $replacements['{results}'] = $scenario_vars['results'];
                }
                if (isset($scenario_vars['questionnaire'])) {
                    $replacements['{questionnaire}'] = $scenario_vars['questionnaire'];
                }
            }
            
            // FALLBACK: Try ai_assessments table for backwards compatibility
            if ($id_scenario && (strpos($text, '{ai_') !== false) && !isset($replacements['{ai_overall_score}'])) {
                $ai_data = $objHistory->getAIAssessmentForTry($chat_id, $id_bot, $id_scenario, null, true);
                if (!empty($ai_data)) {
                    $replacements['{ai_overall_score}'] = $ai_data['ai_overall_score'] ?? 0;
                    $replacements['{ai_verdict}'] = $ai_data['ai_verdict'] ?? '';
                    $replacements['{ai_strengths}'] = $ai_data['ai_strengths'] ?? '';
                    $replacements['{ai_weaknesses}'] = $ai_data['ai_weaknesses'] ?? '';
                    $replacements['{ai_assessment}'] = $ai_data['ai_assessment'] ?? '';
                }
            }
        }
        
        // ===================================================================
        // STEP 3: Context variables (runtime data from actions/processStep)
        // ===================================================================
        if (!empty($context)) {
            foreach ($context as $key => $value) {
                // Don't override variables already set from persistent storage
                if (!isset($replacements['{' . $key . '}'])) {
                    if (is_array($value)) {
                        $replacements['{' . $key . '}'] = json_encode($value, JSON_UNESCAPED_UNICODE);
                    } else {
                        $replacements['{' . $key . '}'] = $value;
                    }
                }
            }
        }
        
        // Execute all replacements
        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
}
