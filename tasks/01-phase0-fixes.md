# Task 01 — Phase 0: standalone fixes (no architecture change)

Independent of every other task. Each item is its own small change; do not refactor around them.

1. **Rate-limit error mismatch.** `trigger_checker.php:338` compares `'rate_limit_exceeded'`; `MessageSender` returns `'rate_limit_deadline_exceeded'` (MessageSender.php:234). Add `MessageSender::ERR_RATE_LIMIT = 'rate_limit_deadline_exceeded'` and use it in both places.
2. **Stray bind in absolute trigger UPDATE.** `trigger_checker.php:854` binds `new_id`, which is not in the SQL (HY093, swallowed by `Data::Query`), so that UPDATE never runs. `current_state` and `date_last_visit` are already written by `MessageSender` step 5 (`setFsmSubscriber`), so the effect is harmless today. Remove the `new_id` param only; do not delete the UPDATE (it goes away in task 02).
3. **Blocks with no content.** `MessageSender::sendFsmBlockMessage` sends even when text is empty and there is no media (Telegram 400). If `$message_replaced === ''` and no `media_id`: skip rate slot, send and tracking; still run after_send actions and history; return `success => true, message_id => null`.
4. **Message tracking written twice.** `TGbot::sendStepMessage` tracks (TGbot.php:263, :354) and callers track again (MessageSender.php:380, botIndex.php:1078). Remove the two caller calls; add tracking to the media-missing fallback in `sendStepMessage` (TGbot.php:276, text only → `has_media = false`). botIndex.php:992 (schedule branch, uses `sendMessage`, not `sendStepMessage`) stays.
5. **Bulk: rate-limit abort must not be permanent.** In `processing/bulk_messages/cron_bulk_messaging.php`, when the result error is `MessageSender::ERR_RATE_LIMIT`: leave the recipient `pending`, stop the recipient loop, and set the execution back to `status = 'ready'` (keep sent/failed counts, no `completed_at`) instead of `completed`. Set `completed` only when no recipient was left pending. (The cron claims only `ready` executions, so without this the pending rows are never retried.)
6. **`Subscribers::sendBulkMessages`** counts every send as success: count a failure when the Telegram response is not `ok`. Nothing else in that method changes (freeform bulk is out of scope).
7. **Unused dependency.** Remove `$objMessageSender` from the `AnalyticsReporter` constructor (AnalyticsReporter.php:24, :34, property :12) and from `processing/analytics/cron_update_analytics.php:50`.

Not in this task: editor `beforeDrop`, KNOWNBUGS.md edits.

## Verify
- `php -l` on every touched file.
- Grep: no remaining `'rate_limit_exceeded'`; `updateMessageTracking` callers are only TGbot (inside `sendStepMessage`) and botIndex.php:992.
- Manual on a test bot: a trigger fires and moves the user; a block with empty text and no media does not produce a Telegram error; bulk run under a forced rate-limit failure leaves recipients `pending` and the execution `ready`; the media-missing fallback still updates `last_bot_message_id`.
