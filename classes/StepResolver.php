<?php
/**
 * STEP RESOLVER - the only router implementation
 *
 * Evaluates a router block's conditions against the chain's vars and returns the key of the
 * block to continue with. Moved unchanged from botIndex handleRouterLogic() (and its copy
 * resolveRouterForTrigger() in trigger_checker.php).
 *
 * Conditions are grouped by group_id (no group_id = own group). Groups are evaluated in
 * order; a group matches when all its conditions match; the first matching group's target
 * wins; no match -> the router's next_state. Operators: == != > >= < <= range (and legacy
 * from/to), contains, not_contains, starts_with, ends_with, in, not_in, is_empty,
 * is_not_empty. Numeric comparison when either side is numeric.
 */

class StepResolver
{
    private $objVariableManager;
    private $objSubscribers;
    private $objHistory;

    public function __construct($objVariableManager, $objSubscribers, $objHistory)
    {
        $this->objVariableManager = $objVariableManager;
        $this->objSubscribers     = $objSubscribers;
        $this->objHistory         = $objHistory;
    }

    /**
     * @param array $stepData The router block row
     * @return string|null Next state key, null if the router has no target at all
     */
    public function resolve(array $stepData, ExecutionContext $ctx)
    {
        $objVariableManager = $this->objVariableManager;
        $objSubscribers     = $this->objSubscribers;
        $objHistory         = $this->objHistory;
        $context            = &$ctx->vars;

        // TODO: check why assessQuestionnaireWithAi doesn't work here!!! 
        // Проверяем, что условия существуют и являются массивом
        $conditions = !empty($stepData['conditions_json']) ? json_decode($stepData['conditions_json'], true) : [];
        if (!is_array($conditions)) {
            $conditions = [];
        }

        // Group flat conditions into AND-groups.
        // Conditions with no group_id form standalone single-condition groups.
        $groups = [];
        $gid_index = []; // group_id => index in $groups
    
        foreach ($conditions as $condition) {
            if (!isset($condition['variable'])) continue; // skip malformed conditions

            $gid = $condition['group_id'] ?? null;

            if ($gid === null) {
                // Standalone condition — its own group
                $groups[] = [$condition];
            } elseif (isset($gid_index[$gid])) {
                // Append to existing named group
                $groups[$gid_index[$gid]][] = $condition;
            } else {
                // First condition of a new named group
                $gid_index[$gid] = count($groups);
                $groups[] = [$condition];
            }
        }

        // Evaluate groups in order — first group where ALL conditions match fires its target
        foreach ($groups as $group) {
            $group_matched = true;
            $group_target  = $group[0]['target'] ?? null; // all conditions in group carry same target

            foreach ($group as $condition) {
                // --- 2. Получение данных для сравнения ---
                // Use replace to resolve variable references (including {tag:variable})
                $variableName = $condition['variable'];
                $actualValue = $objVariableManager->replaceVarsInText(
                    array_merge($stepData, ['message_text' => $variableName]),
                    $context['chat_id'],
                    $context,
                    $objSubscribers,
                    $objHistory
                );

                $ruleMatched = false;

                // RANGE OPERATOR (backward compatibility)
                if (isset($condition['from']) || isset($condition['to'])) {
                    // ЛОГИКА ДЛЯ ДИАПАЗОНОВ
                    $valueAsNumber = (float)$actualValue;
                    $from = (isset($condition['from']) && $condition['from'] !== '') ? (float)$condition['from'] : -INF;
                    $to = (isset($condition['to']) && $condition['to'] !== '') ? (float)$condition['to'] : INF;
                    $ruleMatched = ($valueAsNumber >= $from && $valueAsNumber <= $to);

                } elseif (isset($condition['operator'])) {
                    // ЛОГИКА ДЛЯ ОПЕРАТОРОВ
                    $operator = $condition['operator'];
                    $valueToCompare = $condition['value'] ?? '';
                
                    // Resolve valueToCompare if it contains variables
                    $valueToCompare = $objVariableManager->replaceVarsInText(
                        array_merge($stepData, ['message_text' => $valueToCompare]),
                        $context['chat_id'],
                        $context,
                        $objSubscribers,
                        $objHistory
                    );
                
                    // Determine comparison type: two dates compare by moment (formats may differ),
                    // otherwise if at least one value is numeric, compare as numbers
                    $dateFormat = $objVariableManager->getBotDateFormat($context);
                    $leftDate  = DateValue::parse($actualValue, $dateFormat);
                    $rightDate = DateValue::parse($valueToCompare, $dateFormat);
                    $leftIsNum  = is_numeric($actualValue);
                    $rightIsNum = is_numeric($valueToCompare);
                    if ($leftDate && $rightDate) {
                        $leftValue  = $leftDate->timestamp;
                        $rightValue = $rightDate->timestamp;
                    } elseif ($leftIsNum || $rightIsNum) {
                        $leftValue  = (float)$actualValue;
                        $rightValue = (float)$valueToCompare;
                    } else {
                        $leftValue  = (string)$actualValue;
                        $rightValue = (string)$valueToCompare;
                    }

                    switch ($operator) {
                        case '==':  $ruleMatched = ($leftValue == $rightValue); break;
                        case '!=':  $ruleMatched = ($leftValue != $rightValue); break;
                        case '>':   $ruleMatched = ($leftValue >  $rightValue); break;
                        case '>=':  $ruleMatched = ($leftValue >= $rightValue); break;
                        case '<':   $ruleMatched = ($leftValue <  $rightValue); break;
                        case '<=':  $ruleMatched = ($leftValue <= $rightValue); break;
                    
                        case 'range':
                            $from = isset($condition['from']) && $condition['from'] !== '' ? (float)$condition['from'] : -INF;
                            $to = isset($condition['to']) && $condition['to'] !== '' ? (float)$condition['to'] : INF;
                            $ruleMatched = ((float)$actualValue >= $from && (float)$actualValue <= $to);
                            break;
                    
                        case 'contains':
                            $ruleMatched = ($valueToCompare !== '' && mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') !== false);
                            break;
                        case 'not_contains':
                            $ruleMatched = (mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') === false);
                            break;
                        case 'starts_with':
                            $ruleMatched = ($valueToCompare !== '' && mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') === 0);
                            break;
                        case 'ends_with':
                            if ($valueToCompare !== '') {
                                $actualStr = (string)$actualValue;
                                $compareStr = (string)$valueToCompare;
                                $expectedPos = mb_strlen($actualStr, 'UTF-8') - mb_strlen($compareStr, 'UTF-8');
                                $ruleMatched = ($expectedPos >= 0 && mb_stripos($actualStr, $compareStr, 0, 'UTF-8') === $expectedPos);
                            }
                            break;
                    
                        // LIST OPERATIONS
                        case 'in':
                        case 'not_in':
                            // Split by comma, trim each item
                            $listItems = array_map('trim', explode(',', (string)$valueToCompare));
                            $found = false;
                        
                            foreach ($listItems as $item) {
                                if (strcasecmp((string)$actualValue, $item) === 0) {
                                    $found = true;
                                    break;
                                }
                            }
                            $ruleMatched = ($operator === 'in') ? $found : !$found;
                            break;
                    
                        // STATE CHECKS
                        case 'is_empty':
                            $ruleMatched = ($actualValue === null || $actualValue === '');
                            break;
                        case 'is_not_empty':
                            $ruleMatched = ($actualValue !== null && $actualValue !== '');
                            break;
                    }
                }

                // --- Если правило не сработало ---
                if (!$ruleMatched) {
                    $group_matched = false;
                    break;
                }
            }

            if ($group_matched) {
                logEvent("Роутер: группа сработала. Цель: '{$group_target}'.");
                return $group_target;
            }
        }

        // No group matched — use default path
        $defaultTarget = $stepData['next_state'] ?? null;
        logEvent("Роутер: Ни одно правило не сработало. Используется путь по умолчанию: '{$defaultTarget}'.");
        return $defaultTarget;
    }
}
