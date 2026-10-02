# Task 03 — Per-user busy flag for webhook updates

Source: [fsm-migration.md](../fsm-migration.md) §7, §4.3 (`claimBusy`, `releaseBusy`), §10, phase 1. Independent: works on today's botIndex, before task 02.

## Problem
A second webhook update for the same user (double tap, text during a long AI action) runs concurrently with the first chain.

## Change
- DB: `ALTER TABLE fsm_subscribers ADD COLUMN busy_until DATETIME NULL DEFAULT NULL;`
- `FSM::claimBusy($chat_id, $id_scenario, $force = false): bool` — `UPDATE … SET busy_until = NOW() + INTERVAL 60 SECOND WHERE chat_id AND id_scenario AND (busy_until IS NULL OR busy_until < NOW())`; true if one row changed. `$force` (only `/start`) drops the `busy_until` condition.
- `FSM::releaseBusy($chat_id, $id_scenario)` — `SET busy_until = NULL`.
- botIndex: claim after parsing the update (`force = true` for `/start`); failure → exit silently (HTTP 200). `fastcgi_finish_request()` right after the claim and the existing activity reset, before any action runs. Release at the end of the request by every process that claimed. No owner check.
- Extend `busy_until` by 60 s on every state write made by this request's chain (today `FSM::setFsmSubscriber`).
- Waiting block (keyboard, `validate` hook, `saveUserAnswer`/`saveDialogQuestion`): release the flag before its `after_send` actions run, so the user's answer is not dropped while a slow AI action runs.
- Use a column, not `GET_LOCK()` (`getFreshConnection()` after long actions would drop the lock). Cron senders ignore the flag.

## Accepted races (do not solve)
`/start` during a running chain: the old chain's current hop finishes and may overwrite `/start`'s message and clear its flag. Document, don't fix.

## Verify
`php -l`; manual: double-click a button; send text during an AI action (dropped); `/start` during a chain (works, buttons work after the old chain ends); flag expires after 60 s if a request is killed.

## After task 02
Add `mode` to `ExecutionContext` (`'webhook'` extends the flag in `moveTo()` and releases early for waiting blocks) when botIndex moves onto `BlockExecutor`.
