<?php
/**
 * ACTION RUNNER - runs one hook phase of a block's actions
 *
 * Phases:
 *   'process'    - every action whose hook is not 'validate' or 'after_send'
 *                  (process, begin_attempt, finalize: labels, not separate phases), in list order
 *   'after_send' - actions with hook = 'after_send', run after the message was delivered
 *
 * Action results (arrays) are merged into the chain's vars. A throwing action is logged and
 * skipped; it never aborts the chain. validate() is separate: botIndex runs it on the block
 * the user is answering, before entering the next one.
 */

class ActionRunner
{
    private $objData;
    private $objHistory;
    private $objTGbot;
    private $objBots;
    private $objVariableManager;
    private $objScheduleModule;
    private $objDispatcher;
    private $objBookingService;

    /** @var ActionHandler[] cached per bot (the constructor takes the token) */
    private $handlers = [];

    public function __construct($objData, $objHistory, $objTGbot, $objBots, $objVariableManager, $objScheduleModule, $objDispatcher, $objBookingService)
    {
        $this->objBookingService  = $objBookingService;
        $this->objData            = $objData;
        $this->objHistory         = $objHistory;
        $this->objTGbot           = $objTGbot;
        $this->objBots            = $objBots;
        $this->objVariableManager = $objVariableManager;
        $this->objScheduleModule  = $objScheduleModule;
        $this->objDispatcher      = $objDispatcher;
    }

    /**
     * @param string   $phase           'process' | 'after_send'
     * @param int|null $sent_message_id Id of the message just delivered (after_send only)
     */
    public function run(array $block, $phase, ExecutionContext $ctx, $sent_message_id = null)
    {
        $actions = $this->decodeActions($block);
        if (empty($actions)) {
            return;
        }

        $handler = $this->handler($ctx);

        foreach ($actions as $action) {
            $hook = $action['hook'] ?? 'process';

            if ($phase === 'after_send') {
                if ($hook !== 'after_send') continue;
            } else {
                if ($hook === 'validate' || $hook === 'after_send') continue;
            }

            $function = $action['function'] ?? null;
            if (!$function || !method_exists($handler, $function)) {
                logEvent('[ActionRunner] Unknown action function, skipped', [
                    'function' => $function, 'state_key' => $block['state_key'] ?? null
                ], 'WARNING');
                continue;
            }

            $params = [
                'chat_id'     => $ctx->chat_id,
                'id_bot'      => $ctx->id_bot,
                'id_scenario' => $ctx->id_scenario,
                'stepData'    => $block,
                'params'      => $action['params'] ?? [],
                'context'     => $ctx->vars,
            ];
            if ($sent_message_id !== null) {
                $params['sent_message_id'] = $sent_message_id;
            }

            $start = microtime(true);
            try {
                $result = $handler->{$function}($params);
                if (is_array($result)) {
                    $ctx->vars = array_merge($ctx->vars, $result);
                }
            } catch (Throwable $e) {
                logEvent('[ActionRunner] Action threw, skipped', [
                    'function'  => $function,
                    'state_key' => $block['state_key'] ?? null,
                    'error'     => $e->getMessage()
                ], 'ERROR');
            }

            // A long action (AI call) can leave the DB connection stale
            if (microtime(true) - $start > 10) {
                try {
                    $this->objData->pdo = $this->objData->getFreshConnection();
                } catch (Throwable $e) {
                    logEvent('[ActionRunner] DB refresh error: ' . $e->getMessage(), [], 'ERROR');
                }
            }
        }
    }

    /**
     * Runs the block's validate actions on the user's text.
     *
     * @return string|null null when everything passes, otherwise the error text of the first failing validator
     */
    public function validate(array $block, $text, ExecutionContext $ctx)
    {
        $handler = $this->handler($ctx);

        foreach ($this->decodeActions($block) as $action) {
            if (($action['hook'] ?? '') !== 'validate') continue;

            $function = $action['function'] ?? null;
            if (!$function || !method_exists($handler, $function)) continue;

            $handler->clearValidationError();
            if (!$handler->{$function}(['user_text' => $text, 'chat_id' => $ctx->chat_id])) {
                logEvent('Валидация текста не пройдена.', ['validator' => $function, 'text' => $text], 'WARNING');
                return $handler->getValidationError() ?? 'Некорректный ввод.';
            }
        }

        return null;
    }

    private function decodeActions(array $block)
    {
        if (empty($block['actions_json'])) {
            return [];
        }
        $actions = json_decode($block['actions_json'], true);
        return is_array($actions) ? $actions : [];
    }

    private function handler(ExecutionContext $ctx)
    {
        $key = $ctx->id_bot . ':' . $ctx->token;
        if (!isset($this->handlers[$key])) {
            $this->handlers[$key] = new ActionHandler(
                $this->objData,
                $this->objHistory,
                $this->objTGbot,
                $ctx->token,
                $this->objBots,
                $this->objVariableManager,
                $this->objScheduleModule,
                $this->objDispatcher,
                $this->objBookingService
            );
        }
        return $this->handlers[$key];
    }
}
