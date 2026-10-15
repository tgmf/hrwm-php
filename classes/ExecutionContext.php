<?php
/**
 * EXECUTION CONTEXT - everything BlockExecutor::enter() needs to know about one entry
 *
 * Built by the caller (botIndex, trigger_checker, bulk cron). The executor reads every field
 * and mutates only `vars` and `edit_message_id`. It never branches on who called it: every
 * behaviour comes from an explicit field below.
 */

class ExecutionContext
{
    /** @var string Telegram user id (private chat id) */
    public $chat_id;
    /** @var int Bot the user talks to */
    public $id_bot;
    /** @var int Scenario bound to that bot */
    public $id_scenario;
    /** @var int|string Platform account that owns the bot; stored in history rows */
    public $id_user;
    /** @var string Decrypted bot token */
    public $token;
    /** @var array Scenarios::getSettings(); pushed into VariableManager once per entry */
    public $scenario_settings = [];
    /** @var int Rate-limit priority: 1 webhook, 3 triggers, 5 bulk/background */
    public $priority = 5;
    /** @var string Why this entry happened (start, callback, input, trigger_relative, trigger_absolute, bulk). Descriptive only: logs. */
    public $entry = '';
    /** @var string|null current_state the caller read when it decided on this entry; null = forced entry (no first-hop check) */
    public $expected_state = null;
    /** @var int|null Message the next send edits; set to the sent message id after every send (chain message) */
    public $edit_message_id = null;
    /** @var array|null ['stuck_on_step' => string, 'sent_relative_triggers' => string[]] — relative trigger chains only */
    public $relative_trigger_progress = null;
    /** @var array Initial vars (caller extras); the executor builds the final array at entry */
    public $vars = [];
    /** @var string[] Keys of `vars` that came from the current block's tag (VariableManager::loadBlockVars) */
    public $loaded_tag_keys = [];
    /** @var bool Call fastcgi_finish_request() after the first successful send (webhook: Telegram needs no body) */
    public $release_connection = false;

    public function __construct($chat_id, $id_bot, $id_scenario, $id_user, $token)
    {
        $this->chat_id     = $chat_id;
        $this->id_bot      = $id_bot;
        $this->id_scenario = $id_scenario;
        $this->id_user     = $id_user;
        $this->token       = $token;
    }
}
