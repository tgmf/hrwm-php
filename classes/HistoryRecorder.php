<?php
/**
 * HISTORY RECORDER - all fsm_states_history writes for the FSM
 *
 * One history row per block, written when the user leaves it, never on entry:
 *   recordAnswer()       - the user answered a block (button click / text); called by botIndex before enter()
 *   recordPassed()       - the executor auto-advanced past a message block (only with save_all_steps_to_history)
 *   recordTriggerFired() - a trigger sent its reminder; called by trigger_checker after delivery
 *
 * A block where the chain ends with `completed` (no next, no wait) gets no row.
 */

class HistoryRecorder
{
    private $objHistory;
    private $objFSM;
    private $objVariableManager;
    private $objSubscribers;

    public function __construct($objHistory, $objFSM, $objVariableManager, $objSubscribers)
    {
        $this->objHistory         = $objHistory;
        $this->objFSM             = $objFSM;
        $this->objVariableManager = $objVariableManager;
        $this->objSubscribers     = $objSubscribers;
    }

    /**
     * The user answered the block they were on. Writes a row when the scenario saves all steps
     * or the block has a saveUserAnswer action; also keeps the q_<key> / a_<key> variables and
     * the ai_dialog_<key>_question variable (the latter independent of history settings).
     *
     * The caller decides whether this is an answer at all (not /start, block exists, not a trigger).
     *
     * @param array       $leaving       The block the user is leaving
     * @param array       $fsmRow        fsm_subscribers row (current_state = $leaving key)
     * @param string|null $callback_data Button callback data
     * @param string|null $input         Text typed by the user
     */
    public function recordAnswer(array $leaving, array $fsmRow, $callback_data, $input, ExecutionContext $ctx)
    {
        $chat_id     = $ctx->chat_id;
        $id_scenario = $ctx->id_scenario;
        $context     = $ctx->vars;

        $save_all_steps_to_history = !empty($ctx->scenario_settings['save_all_steps_to_history']);

        $actionsOnExit = !empty($leaving['actions_json']) ? json_decode($leaving['actions_json'], true) : [];
        if (!is_array($actionsOnExit)) {
            $actionsOnExit = [];
        }
        $hasSaveUserAnswer     = false;
        $hasSaveDialogQuestion = false;
        foreach ($actionsOnExit as $action) {
            if (($action['function'] ?? '') === 'saveUserAnswer') {
                $hasSaveUserAnswer = true;
            }
            if (($action['function'] ?? '') === 'saveDialogQuestion') {
                $hasSaveDialogQuestion = true;
            }
        }

        if ($hasSaveUserAnswer || $save_all_steps_to_history) {
            if ($callback_data && !empty($leaving['keyboard_json'])) {
                $kb = json_decode($leaving['keyboard_json'], true);
                if (!empty($kb['inline_keyboard'])) {
                    foreach ($kb['inline_keyboard'] as &$row) {
                        foreach ($row as &$btn) {
                            if (strpos($btn['text'], '{') !== false) {
                                $btn['text'] = $this->objVariableManager->replaceVarsInText(
                                    array_merge($leaving, ['message_text' => $btn['text']]),
                                    $chat_id, $context, $this->objSubscribers, $this->objHistory
                                );
                            }
                            if (isset($btn['points'])) {
                                $btn['points'] = (int)$this->objVariableManager->replaceVarsInText(
                                    array_merge($leaving, ['message_text' => $btn['points']]),
                                    $chat_id, $context, $this->objSubscribers, $this->objHistory
                                );
                            }
                        }
                    }
                    unset($row, $btn);
                    $leaving['keyboard_json'] = json_encode($kb, JSON_UNESCAPED_UNICODE);
                }
            }

            $historyData = $this->objHistory->buildHistoryData($callback_data, $input, $leaving, $fsmRow, $ctx->id_user, $id_scenario);
            $this->objHistory->saveFsmStep($historyData);

            // q_[state_key] and a_[state_key] variables for easy access in scenarios
            if (!empty($historyData['state_key']) && !empty($historyData['is_answer'])) {
                $state_key_for_var = $historyData['state_key'];

                // Extract clean question text
                $full_block_text = $historyData['text_info_block'] ?? '';
                $question_start_pos = strpos($full_block_text, '<b>');
                $question_part = ($question_start_pos !== false)
                    ? substr($full_block_text, $question_start_pos)
                    : $full_block_text;
                $raw_question_text = strip_tags($question_part);

                // Strip options list from question
                $question_text = $raw_question_text;
                if (preg_match('/(\s1[\.\)])/', $raw_question_text, $matches, PREG_OFFSET_CAPTURE)) {
                    $question_text = trim(substr($raw_question_text, 0, $matches[0][1]));
                }

                $answer_text = trim($historyData['text_answer'] ?? '');

                $tag = $this->objHistory->resolveTag($leaving);
                $this->objVariableManager->set($chat_id, $id_scenario, [
                    "q_{$state_key_for_var}" => $question_text,
                    "a_{$state_key_for_var}" => $answer_text
                ], $tag);
            }
        }

        if ($hasSaveDialogQuestion) {
            $input_text = $input;

            // Button click - resolve label from keyboard
            if ($callback_data && strpos($callback_data, '|') !== false) {
                $input_text = '';
                $keyboard = json_decode($leaving['keyboard_json'] ?? '{}', true);
                if (!empty($keyboard['inline_keyboard'])) {
                    foreach ($keyboard['inline_keyboard'] as $row) {
                        foreach ($row as $button) {
                            if ($button['callback_data'] === $callback_data) {
                                $input_text = $button['text'];
                                break 2;
                            }
                        }
                    }
                }
            }

            if (!empty($input_text) && strpos(trim($input_text), '/') !== 0) {
                $block_id = $leaving['state_key'];
                $tag = $this->objHistory->resolveTag($leaving);
                $var_name = 'ai_dialog_' . $block_id . '_question';
                $this->objVariableManager->set($chat_id, $id_scenario, [$var_name => $input_text], $tag);
            }
        }
    }

    /**
     * The executor passed a message block by auto-advance (no waiting, moved on to next_state).
     * Written only when the scenario saves all steps. Routers and triggers are never recorded.
     */
    public function recordPassed(array $block, ExecutionContext $ctx)
    {
        if (empty($ctx->scenario_settings['save_all_steps_to_history'])) {
            return;
        }
        if (in_array($block['type_text'] ?? '', ['trigger', 'router'], true)) {
            return;
        }

        $fsmRow = $this->objFSM->getFsmSubscriber($ctx->chat_id, $ctx->id_scenario);
        if (empty($fsmRow)) {
            return;
        }
        // the row already points at the next block: describe the passed block instead
        $fsmRow['current_state'] = $block['state_key'];
        $fsmRow['module_key']    = !empty($block['module_key']) ? $block['module_key'] : 'scenario';
        $fsmRow['module_id']     = !empty($block['next_module_id']) ? $block['next_module_id'] : null;

        $historyData = $this->objHistory->buildHistoryData(null, null, $block, $fsmRow, $ctx->id_user, $ctx->id_scenario);
        $this->objHistory->saveFsmStep($historyData);
    }

    /**
     * A trigger delivered its reminder. The row holds the trigger block with a readable
     * condition text instead of its own message_text.
     *
     * @param array  $trigger   Trigger block row
     * @param array  $condition The condition that fired
     * @param string $rule_type 'relative' | 'absolute'
     */
    public function recordTriggerFired(array $trigger, array $condition, $rule_type, ExecutionContext $ctx)
    {
        if (empty($ctx->scenario_settings['save_all_steps_to_history'])) {
            return;
        }

        $fsmRow = $this->objFSM->getFsmSubscriber($ctx->chat_id, $ctx->id_scenario);
        if (empty($fsmRow)) {
            return;
        }

        $conditions_text = '';
        if ($rule_type === 'absolute') {
            if (isset($condition['offset_value'], $condition['offset_unit'], $condition['offset_direction'])) {
                $labels = [
                    'minutes' => ['минуту', 'минуты', 'минут'],
                    'hours'   => ['час', 'часа', 'часов'],
                    'days'    => ['день', 'дня', 'дней']
                ];
                $direction_labels = ['before' => 'до', 'after' => 'после'];
                $unit = $condition['offset_unit'];
                if (isset($labels[$unit])) {
                    $value = $condition['offset_value'];
                    $direction_word = $direction_labels[$condition['offset_direction']] ?? $condition['offset_direction'];
                    $conditions_text = 'за ' . $value . ' ' . $this->pluralUnit($value, $labels[$unit]) . ' ' . $direction_word . ' события';
                }
            }
        } else {
            if (isset($condition['time_value'], $condition['time_unit'])) {
                $labels = [
                    'seconds' => ['секунду', 'секунды', 'секунд'],
                    'minutes' => ['минуту', 'минуты', 'минут'],
                    'hours'   => ['час', 'часа', 'часов'],
                    'days'    => ['день', 'дня', 'дней']
                ];
                $unit = $condition['time_unit'];
                if (isset($labels[$unit])) {
                    $value = $condition['time_value'];
                    $conditions_text = 'ждать не менее ' . $value . ' ' . $this->pluralUnit($value, $labels[$unit]);
                }
            }
        }

        $trigger_for_history = $trigger;
        $trigger_for_history['message_text'] = $conditions_text;
        $fsmRow['current_state'] = $trigger['state_key'];

        $historyData = $this->objHistory->buildHistoryData(null, null, $trigger_for_history, $fsmRow, $ctx->id_user, $ctx->id_scenario);
        $this->objHistory->saveFsmStep($historyData);
        logEvent('Нотификация сохранена в историю', ['chat_id' => $ctx->chat_id, 'trigger_step' => $trigger['state_key']]);
    }

    /** Russian plural form: 1 час, 2 часа, 5 часов. */
    private function pluralUnit($value, array $labels)
    {
        $value = (int)$value;
        if ($value % 10 == 1 && $value % 100 != 11) {
            return $labels[0];
        }
        if ($value % 10 >= 2 && $value % 10 <= 4 && ($value % 100 < 10 || $value % 100 >= 20)) {
            return $labels[1];
        }
        return $labels[2];
    }
}
