# Messaging & FSM Execution — Refactor Spec (updated)

> **Scope has been cut.** This is the reference spec. The work is split into `tasks/01-phase0-fixes.md`, `tasks/02-block-executor-migration.md` (lists the cuts to apply to this document), `tasks/03-busy-flag.md` and `tasks/04-dispatcher-retries.md`. Where this document and a task disagree, the task wins.

As of 2026-10-02. Supersedes the "Target architecture (v2)" in `messaging_architecture_decisions.html`.
Written to be implemented by another agent: every term, field, status and rule used below is defined here. Line numbers refer to `main` as of this date — re-check before editing.

---

## 0. Glossary

| Term | Meaning |
| --- | --- |
| **block / step** | One row of `fsm_states` for a scenario, loaded with `FSM_states::getCurrentStep($id_scenario, $state_key)[0]`. Key fields: `state_key`, `id_state`, `type_text` (`router`, `trigger`, or other = message), `module_key` (`scenario`, `schedule`, `bulkMessages`, `analytics`, `gamification`), `next_state`, `next_module_id`, `message_text`, `keyboard_json`, `media_id`, `actions_json`, `conditions_json`, `params_json`, `block_tags` |
| **state key** | `fsm_states.state_key`; what `fsm_subscribers.current_state` stores |
| **user state** | The `fsm_subscribers` row keyed by `(chat_id, id_scenario)` |
| **entry** | One call of `BlockExecutor::enter()`: a caller asks to move one user into one block |
| **hop** | One iteration of the executor loop: one block is entered, its actions run, it is shown or resolved |
| **chain** | All hops of one entry, until a status ends it |
| **waiting block** | A message block that stops the chain until the user acts (rule in §5.4) |
| **forced entry** | An entry with `expected_state = null`: moves the user regardless of their current state (bulk, /start) |
| **chain message** | The Telegram message the chain is currently writing into (§5.5) |
| **user slot** | The one live bot message in a user's private chat, tracked in `subscribers.last_bot_message_id` + `last_message_has_media` (§4.4) |
| **report slot** | The one live report message per `(group_chat_id, message_type, thread_id)`, tracked in `bot_pinned_messages` (§4.4) |
| **activity columns** | `fsm_subscribers.stuck_on_step`, `sent_relative_triggers`, `trigger_immunity_until`, `date_last_visit` |
| **vars** | The mutable key → value array that today is called `$context`: fed to `VariableManager::replaceVarsInText()` and to every action, and extended with action results |

---

## 1. Goal and principles

Replace `MessageSender::sendFsmBlockMessage()`, the body of `processStep()` in `botIndex.php` and the router copy in `trigger_checker.php` with one execution pipeline built from small focused classes.

- **Two layers.** All outgoing Telegram messages go through one delivery layer (`TelegramDispatcher`). Everything that moves a user through the FSM goes through one execution pipeline (`BlockExecutor`).
- **One behaviour for every FSM entry:** /start, button callbacks, text input, absolute and relative triggers, bulk campaigns. Callers differ only in the `ExecutionContext` they pass; the executor never branches on who called it (§3.1).
- **Not FSM entries** (delivery layer only): reporters via `PinnedMessagePoster`, notifyAdmins in `ActionHandler`, admin command replies and schedule-callback edits in botIndex. (`Subscribers::sendBulkMessages` is out of scope, §13.) Validation errors are not a separate send: the block is shown again with the error in its text (§9.1 step 7).
- **Closed loops are a feature.** They end through the per-hop state check, the time budget, or (later) the timeout action.
- **State is set before actions,** because most actions run before the message is sent. **Delivery is at most once;** the state is never rolled back.
- **Conventions:** new classes flat in `/classes`, registered in `classes/requireClasses.php`, wired with the existing `getObj*` injection pattern. PHP 7.4 (no `str_contains`, no constructor promotion, no enums, no typed properties beyond 7.4). Single-quoted strings, inline docblocks.

---

## 2. Classes

| Class | Layer | Responsibility | Replaces |
| --- | --- | --- | --- |
| `TGbot` (existing) | transport | Telegram HTTP only. Remove the `updateMessageTracking()` calls inside `sendStepMessage()` (L263, L354; tracking moves to the dispatcher). `apiRequest()` currently returns `null` on a cURL failure and only logs `curl_errno`: store it in a property and add `getLastCurlErrno(): ?int` (reset to `null` at the start of every request) so the dispatcher can tell "never sent" from "outcome unknown" (§3.3) | — |
| `RateLimiter` (new) | delivery | Per-bot send slots in `bot_rate_log` (§4.1) | `MessageSender::claimRateSlot`, `cleanRateLog`, `getCurrentRate` |
| `TelegramDispatcher` (new) | delivery | The only path to Telegram for messages (§4.2) | every direct `objTGbot->sendMessage/editMessageText/sendStepMessage` call |
| `BlockRenderer` (new) | FSM | Block + vars → `RenderedMessage`. No side effects (§5.6) | MessageSender steps 3–4, processStep rendering |
| `ActionRunner` (new) | FSM | Runs one hook phase of a block's actions (§6.2) | MessageSender steps 2 and 8, processStep ×2, validate loop in botIndex |
| `StepResolver` (new) | FSM | The only router implementation (§5.7) | `handleRouterLogic()` (botIndex), `resolveRouterForTrigger()` (trigger_checker) |
| `HistoryRecorder` (new) | FSM | All `fsm_states_history` writes for the FSM (§6.1) | MessageSender step 9, the processStep "leaving" block, trigger_checker history ×2 |
| `FSM` (existing, extended) | FSM | User-state reads and writes (§4.3) | `setFsmSubscriber()` callers, trigger_checker UPDATEs at L413 and L847, botIndex reset at L154 and the one in `processStep()` at L701 |
| `BlockExecutor` (new) | FSM | `enter(ExecutionContext $ctx, string $state_key): BlockResult` — the orchestrator (§5) | `sendFsmBlockMessage()`, `processStep()` body |

`MessageSender` is deleted in phase 7. `ActionHandler` keeps its action methods; it gets the dispatcher injected (`getObjDispatcher()`) so notifyAdmins sends through it. `sendValidationError()` is deleted (§6.2).

---

## 3. Value objects

Plain PHP 7.4 classes with public properties and a constructor that sets defaults. No behaviour beyond the helpers listed.

### 3.1 `ExecutionContext`

Built by the caller, passed to `enter()`. The executor reads every field and mutates only `vars` and `edit_message_id`. There is no "replace previous" flag: replacing the previous message is the delivery layer's default for every user send (§4.4).

| Field | Type | Default | Meaning and who sets it |
| --- | --- | --- | --- |
| `chat_id` | string | required | Telegram user id (private chat id) |
| `id_bot` | int | required | Bot the user talks to |
| `id_scenario` | int | required | Scenario bound to that bot |
| `id_user` | int\|string | required | Platform account that owns the bot (`bots.id_user` / `scenarios.id_user`). Stored in history rows. botIndex: `$botInfo['id_user']`; trigger_checker: `$user['id_user']` / `$task['id_user']`; bulk: `$execution['id_user']` |
| `token` | string | required | Decrypted bot token. Always from `Bots::getTokenByIdBot($id_bot, 0)` or `getAllAboutBot()`; never `bots.token` raw |
| `scenario_settings` | array | `[]` | `Scenarios::getSettings($id_scenario)`. The executor calls `VariableManager::setScenarioSettings()` with it once per entry |
| `priority` | int | `5` | Rate-limit priority (§4.1): `1` webhook, `3` triggers, `5` bulk and everything in the background |
| `mode` | string | `'cron'` | `'webhook'` when the calling process holds this user's busy flag (§7.1); `'cron'` otherwise. Only two behaviours depend on it: `moveTo()` extends `busy_until` in webhook mode, and a waiting block releases the busy flag before its after_send actions in webhook mode |
| `entry` | string | required | Why this entry happened: `'start'`, `'callback'`, `'input'`, `'trigger_relative'`, `'trigger_absolute'`, `'bulk'`. **Descriptive only:** written to logs and copied into `BlockResult`. The executor never branches on it; every behaviour comes from the explicit fields in this table |
| `expected_state` | ?string | `null` | The `current_state` the caller read when it decided on this entry. Compared on the first hop (§5.3). `null` = forced entry, no first-hop check (bulk, /start) |
| `edit_message_id` | ?int | `null` | Which message the next send edits (§4.4, §5.5). botIndex sets it to the clicked message id for callbacks; `null` for everything else (the first send then deletes the user slot and sends a new message). The executor sets it to the sent message id after every send |
| `relative_trigger_progress` | ?array | `null` | Only set by the relative branch of trigger_checker. Shape: `['stuck_on_step' => string, 'sent_relative_triggers' => string[]]`. When set, every `moveTo()` of this chain writes these values instead of resetting the activity columns (§8) |
| `vars` | array | `[]` | The initial vars (glossary). Caller-specific extras only; the executor builds the final array as described below |

**How the executor builds `vars` at entry** (in this order, later wins):

1. `scenario_settings` (so settings act as fallbacks, as today);
2. the caller's `vars`;
3. identity keys, always forced: `chat_id`, `id_bot`, `id_scenario`.

Caller extras today: botIndex → `first_name`, `last_name`, `username` from the update's `from` object, and `group_id`; trigger_checker → the subscriber row (`getSubscriberByChatAndBotId()[0]`) for relative, the `fsm_subscribers` + `subscribers` row for absolute; bulk → `first_name`, `last_name`, `user_name`, `id_user` from the subscriber row. Action results are merged into `vars` with `array_merge($vars, $result)` after each action. User variables stored in the DB still override `vars` inside `VariableManager::ensureVarsInContext()`, unchanged.

`user_info`, `user_input_text` and `callback_data` are **not** in the context: no action reads them (checked: `ActionHandler` uses only `chat_id`, `id_bot`, `id_scenario`, `stepData`, `params`, `context`). Input handling stays in botIndex (§9.1).

### 3.2 `RenderedMessage`

| Field | Type | Meaning |
| --- | --- | --- |
| `text` | string | `message_text` after variable replacement; `''` if empty |
| `keyboard` | ?array | `['inline_keyboard' => [...]]` with button texts replaced and `points` removed; `null` if the block has no keyboard |
| `media_id` | ?int | `fsm_states.media_id`, or `null` |

`hasContent(): bool` = `text !== '' || media_id !== null`. A block without content is never sent.

### 3.3 `SendResult`

Returned by every dispatcher method.

| Field | Type | Meaning |
| --- | --- | --- |
| `ok` | bool | Telegram returned `ok: true` |
| `message_id` | ?int | `result.message_id` when `ok` |
| `error_code` | ?int | Telegram `error_code`; `null` on a network failure (TGbot returned `null`) or a local failure |
| `curl_errno` | ?int | `TGbot::getLastCurlErrno()` after a network failure, else `null` |
| `description` | string | Telegram `description`, or a local reason (`'curl_failed'`, `'rate_limit_deadline'`) |
| `retry_after` | ?int | `parameters.retry_after` on a 429 |
| `attempts` | int | Calls made, including retries |

Classification (exactly one is true when `ok` is false):

- `isPermanent()`: the user can never receive messages from this bot — `error_code = 403`, or `error_code = 400` with description containing `chat not found` or `user is deactivated`.
- `isTransient()`: the message certainly was not delivered and a retry may succeed — `error_code = 429`, `error_code >= 500`, `'rate_limit_deadline'`, or a network failure whose `curl_errno` shows the request never left (6 `COULDNT_RESOLVE_HOST`, 7 `COULDNT_CONNECT`, 35 `SSL_CONNECT_ERROR`).
- `isUnknown()`: a network failure with any other `curl_errno` (28 timeout, 52 empty reply, 56 receive error, …) — Telegram may have delivered the message. Never retried (a retry could send it twice).
- `isRejected()`: anything else — Telegram refused this particular message (bad HTML, edit target gone, message too long). No retry.

### 3.4 `BlockResult`

| Field | Type | Meaning |
| --- | --- | --- |
| `status` | string | One of the statuses below |
| `entry` | string | Copied from the context |
| `final_state_key` | ?string | The last state key this chain wrote with `moveTo()`; `null` if no hop moved the user |
| `message_ids` | int[] | Every message id the chain sent or edited, in order |
| `last_send` | ?SendResult | The last delivery attempt, or `null` if nothing was sent |
| `hops` | int | Number of `moveTo()` calls |
| `vars` | array | `vars` at the end of the chain |

| Status | Set when |
| --- | --- |
| `completed` | The chain ended without waiting: no `next_state`, a router or trigger with no target, an un-enterable module block, or a missing block (each logs a WARNING except the plain "no next_state" case) |
| `waiting` | The chain stopped on a waiting block or on a schedule UI |
| `stopped_externally` | The state check found a mismatch (§5.3) |
| `budget_exceeded` | The time budget ran out (§5.2) |
| `banned` | The user is banned; nothing was moved or sent |
| `failed` | A delivery failed permanently (`SendResult::isPermanent()`) |

Callers decide what to record from `status` plus `last_send`.

---

## 4. Delivery layer and state storage

### 4.1 `RateLimiter`

- `claim(int $id_bot, int $priority): bool` — the existing atomic `INSERT … SELECT … WHERE COUNT(*) < 29` on `bot_rate_log`, retried with a sleep of 10 ms (priority 1), 30 ms (3) or 50 ms (5) between attempts. Deadline: **3 s for priority 1**, otherwise 85% of `max_execution_time` (360 s if unset). On success it also runs the cleanup (`DELETE … sent_at < NOW(3) - INTERVAL 2 SECOND`). Returns false at the deadline and logs an ERROR with the current rate.
- `currentRate(int $id_bot): int` — diagnostic, as today.

### 4.2 `TelegramDispatcher`

Dependencies: `TGbot`, `RateLimiter`, `Data`. Every method claims a rate slot first, except `delete()`.

| Method | Use |
| --- | --- |
| `sendStep(int $id_bot, string $token, string $chat_id, array $step, RenderedMessage $msg, ?int $edit_message_id, int $priority): SendResult` | Everything sent to a user. Delivers into the user slot with the existing logic only (§4.4). On `ok`, writes `subscribers.last_bot_message_id` and `last_message_has_media` (the only place tracking is written) |
| `sendText(int $id_bot, string $token, string $chat_id, string $text, ?array $keyboard, array $options, int $priority): SendResult` | Freeform text to a user or a group. No tracking |
| `editText(int $id_bot, string $token, string $chat_id, int $message_id, string $text, ?array $keyboard, array $options, int $priority): SendResult` | Pinned reports, schedule UI navigation. No tracking |
| `sendReport(int $id_bot, string $token, string $group_chat_id, string $message_type, string $text, ?int $thread_id): void` | Reports. The existing `PinnedMessagePoster::postOrUpdate()` logic moved here, with its `claimRateSlot()` calls replaced by `RateLimiter` |
| `delete(string $token, string $chat_id, int $message_id): SendResult` | Used by `sendStep()` for the user slot. Not rate-limited (today's behaviour) |

Retries: on `isTransient()` (except `'rate_limit_deadline'`), retry up to 2 more times; on 429 sleep `retry_after` seconds (cap 5 s), otherwise 1 s. Never retry `isPermanent()`, `isUnknown()` or `isRejected()`.

Priority 1 and rate deadline: if `claim()` fails for priority 1, send anyway (best effort, today's botIndex behaviour). For priorities 3 and 5 return `SendResult` with `description = 'rate_limit_deadline'`.

### 4.3 `FSM` additions

| Method | SQL semantics |
| --- | --- |
| `readState(string $chat_id, int $id_scenario): ?string` | `SELECT current_state FROM fsm_subscribers WHERE chat_id AND id_scenario` |
| `moveTo(string $chat_id, int $id_scenario, string $state_key, string $module_key, ?int $module_id, ?array $relative_progress, bool $extend_busy): void` | One UPDATE: `current_state`, `module_key`, `module_id`, `date_last_visit = NOW()`; activity columns per §8 (reset to NULL, or `stuck_on_step = COALESCE(stuck_on_step, :stuck)`, `sent_relative_triggers = :json`, `trigger_immunity_until = NULL` when progress is given); `busy_until = NOW() + INTERVAL 60 SECOND` if `$extend_busy` |
| `claimBusy(string $chat_id, int $id_scenario, bool $force = false): bool` | `UPDATE … SET busy_until = NOW() + INTERVAL 60 SECOND WHERE chat_id AND id_scenario AND (busy_until IS NULL OR busy_until < NOW())`; true when one row was affected. `$force = true` (only `/start`) drops the `busy_until` condition and overwrites a flag held by another process |
| `releaseBusy(string $chat_id, int $id_scenario): void` | `UPDATE … SET busy_until = NULL` |
| `resetActivity(string $chat_id, int $id_scenario): void` | `UPDATE … SET stuck_on_step = NULL, sent_relative_triggers = NULL, date_last_visit = NOW()`. Does **not** touch `trigger_immunity_until`: immunity (set by `Scenarios::stopTriggers()` on reconnect) is lifted only by `moveTo()`, i.e. by an actual state change, never by plain activity such as free text |

`module_key` / `module_id` written by `moveTo()` = the entered block's `module_key ?: 'scenario'` and `next_module_id ?: null` (MessageSender's rule; botIndex currently writes `'scenario'`/`null`). These columns are only copied into history rows and shown in the admin view.

`setFsmSubscriber()` stays for backward compatibility until phase 7, then is removed if unused.

### 4.4 One bot message per chat

Product rule: a user's private chat shows at most one bot message, and every report group shows one message per report. No new delivery logic is introduced; the two existing mechanisms are reused.

| Target | Rule | Existing logic reused |
| --- | --- | --- |
| User slot, `edit_message_id` set (callback entry, later hops of a chain) | Replace that message in place | `TGbot::sendStepMessage($…, $is_callback = true, $last_message_id = $edit_message_id)`: text→text edits, media→media `editMessageMedia`, text↔media delete + send |
| User slot, `edit_message_id` null (first send of text-input, /start, trigger, bulk entries; schedule UI shown outside a callback) | Delete the slot message, then send a new one, so the user gets a notification | trigger_checker's existing step: `deleteMessage(last_bot_message_id)` if set, then `sendStepMessage($…, $is_callback = false, null)` |
| Report slot | Edit the stored report message; if it is gone or belongs to another bot, send a new one and store it | `PinnedMessagePoster::postOrUpdate()` as is. Note: nothing calls `pinChatMessage`; these messages are tracked and reused, not pinned in Telegram |
| No slot | Send as a new message | notifyAdmins, admin command replies |

If the delete fails (Telegram cannot delete messages older than 48 hours), strip that message's keyboard with the existing `TGbot::removeKeyboard()` (`editMessageReplyMarkup` with an empty `inline_keyboard`; no time limit for the bot's own messages, works on text and media messages), then send the new message. The old text stays visible, but its buttons are gone. If that fails too, log a WARNING and send anyway.

---

## 5. `BlockExecutor::enter()`

Dependencies: `FSM`, `FSM_states`, `Subscribers`, `BlockRenderer`, `ActionRunner`, `StepResolver`, `HistoryRecorder`, `TelegramDispatcher`, `ScheduleModule`, `Bots`, `VariableManager`.

```mermaid
flowchart TD
    B{User banned?<br/>once per entry} -- yes --> X1([banned])
    B -- no --> T{Time budget left?}
    T -- no --> X2([budget_exceeded])
    T -- yes --> S{State as expected?}
    S -- no --> X3([stopped_externally])
    S -- yes --> L{Block exists?}
    L -- no --> X8([completed])
    L -- yes --> M[moveTo, then recordPassed]
    M --> P[Run process actions]
    P --> D[Dispatch by block type]
    D -- router / trigger with target --> T
    D -- dead-end trigger, module --> X4([completed])
    D -- schedule --> SC[Schedule UI]
    SC -- no slots, pin target --> T
    SC --> X9([waiting])
    D -- message --> MS[Render, send if content, after_send]
    MS -- permanent failure --> X5([failed])
    MS --> W{Waiting block?}
    W -- yes --> X6([waiting])
    W -- no --> N{Has next_state?}
    N -- no --> X7([completed])
    N -- yes: next hop --> T
```

### 5.1 Once per entry

1. Build `vars` (§3.1) and call `VariableManager::setScenarioSettings($ctx->scenario_settings)`.
2. Ban check: `Subscribers::getSubscriberByChatAndBotId($chat_id, $id_bot)[0]['is_banned'] == 1` → return `banned`. The caller decides whether to tell the user (only botIndex does).
3. `$last_written = $ctx->expected_state`; `$previous_hop = null` (block + how it was left).

### 5.2 Time budget

Checked at the start of every hop. Start time = `$_SERVER['REQUEST_TIME_FLOAT']` (or `microtime(true)` captured when the executor class is constructed, whichever is earlier); budget = 85% of `max_execution_time` (360 s if 0). Exceeded → `budget_exceeded`, WARNING log with the visited state keys. Cron callers use the same helper to stop taking new users or recipients.

### 5.3 State check

At the start of every hop, before any write:

- **First hop:** if `expected_state !== null`, compare `FSM::readState()` with `expected_state`. Different → `stopped_externally`, nothing written or sent.
- **Later hops:** compare `FSM::readState()` with the key this chain wrote on the previous hop. Different → `stopped_externally`.

Known gaps, accepted: a chain that lands on the same key another process wrote, and a move inside the read-then-write window.

### 5.4 Hop

1. Load the block. Missing → `completed` + ERROR.
2. `FSM::moveTo()` with this block's key, its `module_key`/`next_module_id`, `relative_trigger_progress`, `extend_busy = (mode === 'webhook')`. Remember the key as `$last_written`.
3. If the previous hop's block was left by auto-advance, call `HistoryRecorder::recordPassed()` for it (§6.1).
4. `ActionRunner::run($block, 'process', $ctx)` — every action whose hook is not `validate` or `after_send` (§6.2). Router and trigger blocks run them too.
5. Dispatch on block type:

| Block | Condition | Behaviour |
| --- | --- | --- |
| router | `type_text = 'router'` | `StepResolver::resolve($block, $ctx)` → next hop with that key; `null` → `completed` + WARNING |
| trigger | `type_text = 'trigger'` | `next_state` set → next hop with it; empty → `completed` + WARNING (misconfiguration: the user waits on the block **before** a trigger, never on the trigger itself) |
| schedule | `module_key = 'schedule'` | §5.8 |
| un-enterable module | `module_key` in `bulkMessages`, `analytics`, `gamification` | `completed` + WARNING |
| message | anything else | §5.5 |

**Waiting block** = a message block where at least one of: `keyboard_json` has a non-empty `inline_keyboard[0]`; any action has `hook = 'validate'`; any action's `function` is `saveUserAnswer` or `saveDialogQuestion`.

### 5.5 Message block

1. `$msg = BlockRenderer::render($block, $ctx)`.
2. If `$msg->hasContent()`:
   - `$send = TelegramDispatcher::sendStep(…, $ctx->edit_message_id, $ctx->priority)`;
   - on `ok`: append `message_id` to `message_ids`; set `$ctx->edit_message_id = $send->message_id`;
   - on `isPermanent()`: return `failed` (after_send skipped);
   - on `isTransient()` (retries exhausted) / `isUnknown()` / `isRejected()`: log ERROR, continue as if sent (at-most-once).
3. If the block is a waiting block and `mode = 'webhook'`: `FSM::releaseBusy()` now, so the user's answer is not dropped while after_send runs.
4. `ActionRunner::run($block, 'after_send', $ctx, $send->message_id ?? null)` — also runs when the block had no content (today's botIndex behaviour).
5. Waiting block → `waiting`. Else `next_state` set → next hop (this block counts as left by auto-advance). Else `completed`.

**Chain message (`edit_message_id`).** Existing webhook behaviour (processStep turns `last_message_id` into an edit), now for every caller: after a send, the next hop edits the message just sent. So every message of one chain lands in one Telegram message — the clicked message for a callback entry, otherwise the chain's first sent message. That is how a "Думаю…" loader is replaced by the answer. `sendStepMessage()` may return a new id when it switches between text and media; that id becomes the chain message.

### 5.6 `BlockRenderer::render(array $block, ExecutionContext $ctx, ?string $error = null): RenderedMessage`

- `text = VariableManager::replaceVarsInText($block, $chat_id, $ctx->vars, $objSubscribers, $objHistory)` — pass the full block (`block_tags` are required for tag resolution).
- `$error` is only passed by botIndex after a failed validation (§9.1 step 7). When set, the text becomes `'❗ ' . htmlspecialchars($error) . "\n\nПопробуйте еще раз.\n\n" . $text` (the block text is already HTML, the error text is not).
- Keyboard: decode `keyboard_json`; for each button, `unset($btn['points'])`; if `text` contains `{`, replace it with `replaceVarsInText(array_merge($block, ['message_text' => $btn['text']]), …)`.
- `media_id = $block['media_id'] ?: null`.

### 5.7 `StepResolver::resolve(array $router, ExecutionContext $ctx): ?string`

A move of `handleRouterLogic()` (botIndex L1177–1338), unchanged in semantics: conditions grouped by `group_id` (no `group_id` = own group); groups evaluated in order; a group matches when all its conditions match; the first matching group's `target` wins; no match → `next_state`. Operators: `==`, `!=`, `>`, `>=`, `<`, `<=`, `range` (and legacy `from`/`to`), `contains`, `not_contains`, `starts_with`, `ends_with`, `in`, `not_in`, `is_empty`, `is_not_empty`. Numeric comparison when either side is numeric. Both sides resolved through `replaceVarsInText()` with the router block merged in. Uses `$ctx->vars`, so actions run on the router (step 4 of the hop) are visible.

### 5.8 Schedule block

A move of processStep L951–996:

1. `$schedule_id = $block['next_module_id']`; empty → `completed` + WARNING.
2. Set the bot timezone: `ScheduleModule::setBotTimezone(TimezoneHelper::getBotTimezoneFromBotId($id_bot, $objBots))`.
3. `$ui = ScheduleModule::getScheduleInterface($schedule_id, $block['id_state'], "Sc:{$id_scenario}:{$block['next_state']}", null)`.
4. `$ui['no_slots']` and the block's `no_slots_target` pin (`params_json`, read as `getSchedulePinTargets()` does) → next hop with that key.
5. Otherwise show the UI through the user slot: `sendStep()` with `RenderedMessage(text: $ui['text'], keyboard: $ui['keyboard_json'], media_id: null)` and `$ctx->edit_message_id`; update `edit_message_id`; return `waiting`.

Schedule callbacks (`Sch|…`) stay in botIndex unchanged; their outcomes call `enter()` for pin targets and `next_state`.

---

## 6. History and actions

### 6.1 `HistoryRecorder`

One history row per block, written when the user leaves it; never on entry.

| Method | Called by | Writes when | Row content |
| --- | --- | --- | --- |
| `recordAnswer(array $leaving, array $fsmRow, ?string $callback_data, ?string $input, ExecutionContext $ctx): void` | botIndex, before `enter()` | not `/start`; `$leaving['type_text'] !== 'trigger'`; and (`save_all_steps_to_history` or the block has `saveUserAnswer`) | A move of botIndex L721–837: resolve button texts and `points` in `keyboard_json`, `buildHistoryData($callback_data, $input, …)`, `saveFsmStep()`, then the `q_<key>` / `a_<key>` variables when `is_answer`. Also the `ai_dialog_<key>_question` variable when the block has `saveDialogQuestion` (independent of history settings) |
| `recordPassed(array $block, ExecutionContext $ctx): void` | executor, when a block was left by auto-advance | `save_all_steps_to_history` and `type_text !== 'trigger'` | `buildHistoryData(null, null, $block, $fsmRow, $id_user, $id_scenario)` with `$fsmRow['current_state'] = $block['state_key']` |
| `recordTriggerFired(array $trigger, array $condition, string $rule_type, ExecutionContext $ctx): void` | trigger_checker, after delivery (`last_send->ok`) | `save_all_steps_to_history` | The trigger block with `message_text` replaced by the condition text: relative `ждать не менее N <unit>`, absolute `за N <unit> до/после события`, Russian plural rules as in trigger_checker today; `current_state` = the trigger's key |

A block where the chain ends with `completed` (no next, no wait) gets no row, as today.

### 6.2 `ActionRunner`

- `run(array $block, string $phase, ExecutionContext $ctx, ?int $sent_message_id = null): void`
  - `$phase = 'process'`: every action whose `hook` (default `'process'`) is not `validate` or `after_send` — i.e. `process`, `begin_attempt`, `finalize`, in list order. `begin_attempt` and `finalize` are labels, not separate phases.
  - `$phase = 'after_send'`: actions with `hook = 'after_send'`.
  - Each action is called as `$handler->{$function}(['chat_id', 'id_bot', 'id_scenario', 'stepData' => $block, 'params' => $action['params'] ?? [], 'context' => $ctx->vars, 'sent_message_id' => …])`; an array result is merged into `$ctx->vars`.
  - Unknown function → WARNING, skip. Exception → `catch (Throwable)`, ERROR log, continue with the next action.
  - An action that took more than 10 s → `$objData->pdo = $objData->getFreshConnection()`.
- `validate(array $block, string $text, string $chat_id, int $id_bot, string $token): ?string` — runs `hook = 'validate'` actions as botIndex does today (`['user_text', 'chat_id']`, botIndex L632–640); returns `null` when all pass, otherwise the error text of the first failing validator.
  - The validators (`validate_email`, `validate_phone`, `validate_fio`, `validate_url`, `validate_hh_resume`, `validate_text_only`, `validate_integer_only`, [ActionHandler.php:1303–1347](classes/ActionHandler.php#L1303-L1347)) currently send their error themselves through `sendValidationError()` and return `false`. Change: they store the text in a property and return `false`; `ActionHandler::getValidationError(): ?string` returns it (reset at the start of every validator call); `ActionRunner::validate()` reads it. `validate_hh_resume` has two messages ("Это не похоже на ссылку.", "…именно на сайт hh.ru"); both stay, one per failure path. `sendValidationError()` is deleted.
- `ActionHandler` instances are cached per `id_bot` (the constructor takes the token).

Default hooks (editor `data-hook`): `askAiDialog` and `assessQuestionnaireWithAi` are `after_send`, so the loader text sits on the same block as the AI action. Unchanged.

---

## 7. Concurrency

### 7.1 Busy flag (webhook only)

- Column `fsm_subscribers.busy_until DATETIME NULL`.
- botIndex calls `FSM::claimBusy()` after parsing the update. Failure → exit silently (HTTP 200, nothing processed). `/start` claims with `force = true`: it always proceeds and protects its own chain like any other webhook entry.
- Extended by every `moveTo()` in webhook mode; released by botIndex at the end, or early by the executor for waiting blocks (§5.5 step 3). Expires on its own after 60 s if the process dies.
- Every process that claimed the flag (including `/start`) releases it at the end. There is no owner check, so a process whose flag was overwritten by `/start` still clears the flag when it finishes (§7.3).
- A column, not `GET_LOCK()`: that lock belongs to the connection, and `getFreshConnection()` after long AI actions would silently release it.
- Triggers and bulk ignore the flag; conflicts with them are caught by the state check.

### 7.2 Early connection release

botIndex calls `fastcgi_finish_request()` right after the busy claim and the activity reset, before any action runs. botIndex never returns content to Telegram, so nothing is lost, and slow actions can no longer cause Telegram to redeliver the update.

### 7.3 Accepted races (not solved on purpose)

When `/start` arrives while another chain is mid-hop (e.g. inside an AI action):

- The old chain's current hop finishes: its actions still write (`scenario_variables`, `current_try`, history), possibly after the `start` block's actions, and its send can replace `/start`'s message. It stops at its next hop's state check (§5.3). The user sees `/start` take effect first and can press it again.
- The old chain releases the flag when it ends, clearing the flag that `/start` (or a later tap) now holds. For the rest of that chain, a double-tap is not blocked.

Both need `/start` mid-hop and are not worth an interrupt or ownership mechanism.

---

## 8. Activity columns and triggers

How relative triggers work (unchanged): the user waits on a block (e.g. 7); trigger_checker scans that block's exits (`next_state` and button targets) for trigger blocks and evaluates their conditions against `date_last_visit`. After a reminder, `stuck_on_step` keeps pointing at the waiting block, so every condition on the trigger fires in turn until the user acts.

| Event | `stuck_on_step`, `sent_relative_triggers`, `trigger_immunity_until` | `date_last_visit` | Written by |
| --- | --- | --- | --- |
| Any webhook update, even without a state change | `stuck_on_step` NULL, `sent_relative_triggers` NULL, **immunity untouched** | NOW() | `FSM::resetActivity()` in botIndex (replaces L154) |
| Any `moveTo()` without progress (webhook, bulk, /start, absolute trigger) | NULL | NOW() | `FSM::moveTo()` |
| Any `moveTo()` in a relative trigger's chain | `stuck_on_step = COALESCE(stuck_on_step, original waiting block)`, `sent_relative_triggers` = previous list + the fired condition's `uuid`, immunity NULL | NOW() | `FSM::moveTo()` with `relative_trigger_progress` |

- `date_last_visit` is the relative-trigger clock: after a reminder, the next condition counts from the reminder.
- `stuck_on_step`, `sent_relative_triggers` and `date_last_visit` always change together: `sent_relative_triggers` only has meaning for its own `stuck_on_step`, and a fresh `stuck_on_step` with a stale `date_last_visit` would fire every condition of the trigger at once. So any activity resets all three.
- `trigger_immunity_until` (set for every subscriber of a scenario by `Scenarios::stopTriggers()` on reconnect, so stale reminders do not go out) is cleared **only by a state change** (`moveTo()`, today `processStep()` L701), not by free text or other activity. It is a gate on the whole user in the relative selection (trigger_checker L73); the absolute branch does not read it (its queue is cancelled by `stopTriggers()` instead). It can coexist with `stuck_on_step` after a reconnect while users are mid-sequence; that is harmless, the user is simply skipped until they move.
- trigger_checker builds `relative_trigger_progress` before calling `enter()`: `stuck_on_step` = `$user['stuck_state_key']`, `sent_relative_triggers` = `$sent_notifications` + the condition's `uuid`. Because it is written when the user is moved, a failed send leaves the condition marked as sent (at-most-once). A first-hop mismatch writes nothing.
- trigger_checker then writes only queue state (`trigger_queue.processed_conditions`, `status`). Its UPDATEs at L413 and L847 are deleted.
- `trigger_queue` is never touched by state changes; only `Scenarios::stopTriggers()` on reconnect cancels it.
- `current_try`, `current_try_with_tag`, `scenario_variables` and `busy_until` are never touched by a move.

---

## 9. Callers

### 9.1 botIndex

1. Parse the update (existing). Admin commands (`/del`, `/ban`, `/set`, …) reply via `TelegramDispatcher::sendText(priority 1)` and exit.
2. `FSM::claimBusy()`, with `force = true` for `/start`; failure → exit. Success → `$holds_busy = true` (default `false`).
3. `FSM::resetActivity()`.
4. `fastcgi_finish_request()`.
5. Read the user state (`getFsmSubscriber`) → `$expected = current_state`.
6. Callback: `removeKeyboard()` on the clicked message (existing L97). Schedule callbacks (`Sch|…`): unchanged, their follow-ups call `enter()`.
7. Text input: `$error = ActionRunner::validate()` on the current block. On failure (`$error !== null`) show the same block again with the error in its text: `$msg = BlockRenderer::render($block, $ctx, $error)`, then `TelegramDispatcher::sendStep()` with `edit_message_id = null` (the old question is deleted, the new message lands below the user's input and notifies them; a second failure renders from the block again, so errors do not stack). **No `enter()`:** no state write, no actions, no `after_send`, no history, no answer saved. Then go to step 12. Limitation: vars that exist only as an action's return value in the original entry are not persisted, so they render empty here; DB variables render normally.
8. If not `/start`: `HistoryRecorder::recordAnswer()` for the current block.
9. Target: `/start` → `'start'`; callback → `getTargetFromCallback()`; text → current block's `next_state`.
10. `enter()` with:

| Field | Value |
| --- | --- |
| `priority` | 1 |
| `mode` | `'webhook'` |
| `entry` | `'start'`, `'callback'` or `'input'` |
| `expected_state` | `$expected`; `null` for `/start` |
| `edit_message_id` | the clicked message id for callbacks; `null` for text input and `/start` |
| `vars` | `first_name`, `last_name`, `username` from `from`; `group_id` |

11. `banned` → send the ban text via `sendText()` (edit the clicked message for callbacks).
12. If `$holds_busy`: `FSM::releaseBusy()`.

### 9.2 trigger_checker

Selection logic stays. Per fired condition:

| Field | Relative | Absolute |
| --- | --- | --- |
| `priority` | 3 | 3 |
| `mode` | `'cron'` | `'cron'` |
| `entry` | `'trigger_relative'` | `'trigger_absolute'` |
| `expected_state` | `current_state` from the selection row (add `fsm.current_state` to the block 2 SELECT; today it selects only `COALESCE(fsm.stuck_on_step, fsm.current_state) AS stuck_state_key`) | `current_state` from `$user_data` (`SELECT fsm.*`, already present) |
| `relative_trigger_progress` | §8 | null |
| `vars` | subscriber row | `$user_data` row |

After `enter()`:

- `stopped_externally` → nothing.
- Relative: nothing else to write (progress already written). `recordTriggerFired()` if `last_send->ok`.
- Absolute: if delivered, or `last_send->isPermanent()` → add the condition to `processed_conditions`; permanent also sets the task `status = 'cancelled'` (today's behaviour). `recordTriggerFired()` if `last_send->ok`.
- The router copy (`resolveRouterForTrigger`) and the history formatting are deleted.
- Stop taking new users when the time budget (§5.2) is spent.

### 9.3 cron_bulk_messaging

Per recipient: `enter()` with `priority 5`, `mode 'cron'`, `entry 'bulk'`, `expected_state null`, `vars` = `first_name`, `last_name`, `user_name`, `id_user`. Stop taking new recipients when the time budget is spent; the rest stay `pending`.

Recipient status from `BlockResult`, first matching rule wins:

| # | Condition | Recipient status |
| --- | --- | --- |
| 1 | `status = 'banned'` | `failed`, error `'banned'` |
| 2 | `status = 'budget_exceeded'` and `hops = 0` | stays `pending` (nothing was written; the next run picks it up) |
| 3 | `message_ids` not empty | `sent`, message id = last element |
| 4 | `last_send` set and not `ok` (covers `failed`) | `failed`, error `last_send->description` |
| 5 | anything else (the chain ran, no block had content to send) | `sent`, no message id |

A recipient with `hops >= 1` is never re-entered, even after a transient failure: its pre-send actions have already run, and a second entry would run them again.

**Resuming a cut-short run (required change, checked against the cron):** today the cron claims only `status = 'ready'` executions ([cron_bulk_messaging.php:52](processing/bulk_messages/cron_bulk_messaging.php#L52)) and always finishes with `status = 'completed'` after the recipient loop (L246), so recipients left `pending` would never be picked up. When the loop stops on the time budget (or a recipient stays `pending` under rule 2), the cron must set the execution back to `status = 'ready'` (keeping the `sent_count` / `failed_count` so far, no `completed_at`) instead of `completed`. The next run re-claims it and its recipient query already selects only `pending` rows, so it resumes where it stopped. Set `completed` only when no `pending` recipient is left.

### 9.4 Callers outside the FSM

- Reporters (`AnalyticsReporter`, `ScheduleReporter`, `GamificationReporter`) → `sendReport()` (report slot), priority 5. `PinnedMessagePoster` is folded into the dispatcher or kept as a thin wrapper around it.
- `ActionHandler::notifyAdmins()` → `sendText()` (no slot), priority 5.
- Validation errors: no separate send any more (§6.2, §9.1 step 7).
- botIndex admin command replies (L222–378) → `sendText()` (no slot), priority 1.
- botIndex schedule-callback branch (the `Sch` prefix, L407–590): its `editMessageText` calls (L431, L564, L585) → `editText()` on the clicked message, priority 1. Its follow-ups already call `enter()`.
- botIndex ban message (processStep L712–716) → `editText()` / `sendText()`, priority 1.
- `Subscribers::sendBulkMessages()` is **not touched** (§13).

### 9.5 Editor

`views/scenarios/scenarioContentView.php`: add a jsPlumb `beforeDrop` that rejects a connection whose target block is a module of type `bulkMessages`, `analytics` or `gamification`.

---

## 10. DB change

```sql
ALTER TABLE fsm_subscribers ADD COLUMN busy_until DATETIME NULL DEFAULT NULL;
```

---

## 11. Phases

Each phase ships on its own. Phases 0–5 build the shared classes and move the existing paths (`processStep`, `MessageSender`, trigger_checker) onto them. Phases 6a–6c switch one caller each to `BlockExecutor`, behind a per-caller switch (§11.1). Phase 7 deletes the old paths.

| # | Content | Behaviour change |
| --- | --- | --- |
| 0 | trigger_checker L338 compares `'rate_limit_exceeded'`, MessageSender returns `'rate_limit_deadline_exceeded'`; L854 binds `new_id`, which is not in the SQL (HY093 swallowed by `Data::Query`, which catches `PDOException` and returns `false`; `date_last_visit` never updated); MessageSender sends blocks with no text or media (Telegram 400); message tracking written twice (TGbot + caller) and not at all on the media-missing fallback (TGbot L276); `Subscribers::sendBulkMessages` counts every send as success (this one-line count fix stays even though the method is otherwise out of scope); bulk cron marks an execution `completed` with `pending` recipients left (§9.3); remove the unused `$objMessageSender` from `AnalyticsReporter` (constructor) and `cron_update_analytics.php`; update KNOWNBUGS.md item 5; editor `beforeDrop` (§9.5) | fixes only |
| 1 | DB column; `FSM::claimBusy`, `releaseBusy`, `resetActivity` (does not touch immunity); botIndex steps 2–4 and 12 of §9.1 (`/start` force claim included) | text sent while a chain runs is dropped; free text now also refreshes `date_last_visit` and clears `sent_relative_triggers` together with `stuck_on_step` (today `date_last_visit` and the sent list survive free text); immunity still survives free text |
| 2 | `RateLimiter`, `TelegramDispatcher`, `SendResult`, `TGbot::getLastCurlErrno()`; all direct sends moved (§9.4, botIndex admin replies, schedule-callback edits, ban message, processStep sends, MessageSender send); 3 s webhook deadline | rate limiting covers every send; 429/5xx and never-sent network failures retried |
| 3 | `BlockRenderer`, `ActionRunner`, used by processStep and MessageSender; validators return their error text and `sendValidationError()` is deleted (§6.2); botIndex shows the block again with the error in its text (§9.1 step 7) | a throwing action is logged and skipped instead of aborting the request; a failed validation replaces the question with the question plus the error instead of adding a separate message |
| 4 | `StepResolver`; both router copies deleted (processStep and the trigger_checker loops call it) | none |
| 5 | `HistoryRecorder` (§6.1) used by processStep, MessageSender and trigger_checker | duplicate history rows removed; original input no longer saved onto auto-advanced blocks |
| 6a | `ExecutionContext`, `BlockResult`, `BlockExecutor`, `FSM::readState` / `moveTo`, per-hop checks, time budgets. cron_bulk_messaging calls `enter()` when `executor.bulk` is on, including the resume-as-`ready` change (§9.3) | campaigns get router actions, auto-advance, the schedule UI, the ban check and the state check; a campaign move resets the activity columns and lifts reconnect immunity for that user; a cut-short campaign resumes on the next run |
| 6b | trigger_checker, both branches, calls `enter()` when `executor.triggers` is on (§9.2): SELECT change, progress through `moveTo()`. With the switch on, skip the router loops, the history formatting and the UPDATEs at L413 and L847 | reminders get router actions and auto-advance; a reminder is skipped if the user acted after selection; reminders no longer stranded by a failed send |
| 6c | botIndex steps 5–11 of §9.1 when `executor.webhook` is on | webhook chains stop on moves made by cron; `module_key` / `module_id` written from the block (§12 decision 2) |
| 7 | Remove the switches. Grep for callers, then delete `MessageSender` (and its `requireClasses.php` entries), the `processStep()` body, the trigger_checker send code kept for the switch, `setFsmSubscriber()` if unused, the router TODO comments in botIndex, `tmp/test_step_router.php` | none |

**Transition (6a–6b):** until 6c, webhook chains run the old `processStep()` and do not check state, so a webhook chain can overwrite a move made by a cron chain. The cron chain still stops itself through its own state check. This is no worse than today.

### 11.1 Per-caller switch

`config.php` → `'executor' => ['bulk' => false, 'triggers' => false, 'webhook' => false]`. Each caller reads its flag once, at its single call site: on → `enter()`; off → the old path (`MessageSender::sendFsmBlockMessage()` / `processStep()`, already running on the phase 2–5 classes). Flip a flag back to roll back without a deploy. Removed in phase 7.

### 11.2 Verification

**Every phase:** `php -l` on every touched file; check `bot_rate_log` rows and `logEvent` output for the test bot.

**`tmp/test_step_router.php` (phase 4, before the old copies are deleted):** standalone CLI script, no framework. Runs `StepResolver::resolve()` and both old functions on the same router blocks and vars, and fails on any difference. Cases: every operator in §5.7, `range` and legacy `from`/`to`, grouped AND, standalone conditions, no match → `next_state`. Also covers `SendResult::isPermanent()` / `isTransient()` / `isUnknown()` / `isRejected()` (phase 2) on sample Telegram responses and cURL errnos (7 → transient, 28 → unknown).

**Manual checks on a test bot:**

| Phase | Checks |
| --- | --- |
| 0 | absolute trigger updates `date_last_visit`; rate-limit deadline on a trigger is not treated as permanent; bulk counts failures; block with no content is skipped |
| 1 | double-click a button; send text during an AI action; `/start` during a running chain (start message shown; its buttons work once `/start`'s chain ends); free text clears `stuck_on_step` + `sent_relative_triggers` and refreshes `date_last_visit` but leaves `trigger_immunity_until` set after a scenario reconnect; a button click clears immunity |
| 2 | bulk run (sent / failed / pending); relative and absolute trigger; a reporter cron (report slot edit + new message); webhook callback, router step, admin command; webhook send under rate pressure gives up after 3 s and sends anyway |
| 3–5 | the phase 2 matrix again; history rows match the §6.1 rules; each validator rejects bad input with the question + `❗ error` + «Попробуйте еще раз.» in one message, no state change, no history row, second failure does not stack errors |
| 6a | campaign into a router block, an auto-advance chain, a schedule block; banned user; blocked user; budget cut mid-run leaves the rest `pending` and the execution `ready`, the next run finishes them; previous message deleted (and keyboard stripped when older than 48 h) |
| 6b | relative reminder into a router; user acts between selection and send (nothing sent, nothing written); several conditions fire in sequence; permanent failure marks the condition as sent |
| 6c | callback edit in place; validation failure; double-click; text during an AI action; `/start` mid-chain; ban message |

**Before/after diff (6a–6c):** run the same scripted scenario with the caller's switch off, then on. Compare `fsm_states_history` rows, `current_state`, the activity columns and `subscribers.last_bot_message_id`. Only the behaviour changes listed for that phase may differ.

## 12. Decisions to confirm before phase 6a

Decided: validation errors are shown inside the re-rendered block (§9.1 step 7); `trigger_immunity_until` is lifted only by a state change (§8); freeform bulk is out of scope (§13).

1. **Absolute trigger history** (§6.1): today the absolute branch writes the "trigger fired" row regardless of `save_all_steps_to_history`; the spec makes both branches honour the setting.
2. **`module_key` / `module_id`** (§4.3): written from the block definition everywhere; webhook rows change from `'scenario'`/`null` for schedule and module blocks.

## 13. Out of scope

- `Subscribers::sendBulkMessages()` (freeform subscriber-list send) stays on direct `TGbot` calls, unthrottled, until a proper design exists (it does not move the user, and through the user slot it would delete the waiting block's buttons). Not for production use until then.

- Timeout action (timed tests, ending closed loops).
- A dedicated user-activity column (`last_activity_at`) for future "inactive for N days" conditions.
- Deduplication by `update_id`.
- Per-chat and per-group Telegram limits in `RateLimiter`.