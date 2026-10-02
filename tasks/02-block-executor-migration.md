# Task 02 — Unify senders and FSM execution (BlockExecutor migration)

Reference spec: [fsm-migration.md](../fsm-migration.md). Apply it **with these cuts** (they are moved to tasks 03 and 04 or dropped):

- **No busy flag** (spec §7, `FSM::claimBusy/releaseBusy`, `ExecutionContext.mode`, early release in §5.5 step 3, botIndex steps 2 and 12 of §9.1, §10 DB column) → task 03.
- **No retries** in the dispatcher, no `TGbot::getLastCurlErrno()`, no `curl_errno`/`isUnknown()` → task 04. Keep `isPermanent()`, `isTransient()` (429, ≥500, network failure, `rate_limit_deadline`), `isRejected()`, as classification only.
- **`RateLimiter` is not a class:** `claim()` and `currentRate()` become private methods of `TelegramDispatcher`.
- **No `sendReport()` in the dispatcher.** Keep `PinnedMessagePoster`; replace its claim+send/edit with `sendText()`/`editText()`.
- **One switch only:** `executor.webhook` (spec §11.1). Bulk and triggers switch over with their commit; rollback is a revert.
- Drop `BlockResult.entry` (callers log it). Drop spec §9.5 (editor) and the KNOWNBUGS edit. Drop phase 0 (task 01).
- `Subscribers::sendBulkMessages` is out of scope (spec §13). Decisions in spec §12 stay open items 1–2.

## Steps (each ships on its own; `php -l` + manual checks from spec §11.2 after each)
1. **Dispatcher.** `SendResult`, `TelegramDispatcher` (`sendStep`, `sendText`, `editText`, `delete`, one-bot-message rule §4.4, tracking written only here, priority-1 best-effort on rate deadline, 3 s webhook deadline). Move every direct send (spec §9.4 including schedule-callback edits and ban message, MessageSender send, processStep sends). Remove tracking from `TGbot::sendStepMessage`.
2. **FSM helper classes.** `BlockRenderer`, `ActionRunner` (with `validate()` returning the error text; validators stop sending; `sendValidationError()` deleted), `StepResolver` (delete both router copies; add `tmp/test_step_router.php` before deleting them), `HistoryRecorder`. Used by existing `processStep` and `MessageSender`.
3. **BlockExecutor + bulk.** `ExecutionContext`, `BlockResult`, `BlockExecutor`, `FSM::readState/moveTo/resetActivity` (§4.3, §8: `resetActivity` does not touch immunity). Bulk cron calls `enter()` (§9.3, including resume-as-`ready`).
4. **Triggers.** trigger_checker both branches call `enter()` (§9.2); delete router loops, history formatting and the UPDATEs at L413 and L847.
5. **Webhook.** botIndex §9.1 (minus busy-flag steps) behind `executor.webhook`; validation error shown inside the re-rendered block (§9.1 step 7).
6. **Cleanup.** Remove the switch, delete `MessageSender`, `processStep` body, dead code.

Depends on: task 01 done first (it fixes the bulk resume and tracking duplicates this relies on).
