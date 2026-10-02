# Task 04 — Dispatcher retries

Source: [fsm-migration.md](../fsm-migration.md) §3.3 and §4.2 (retry paragraph). **Depends on task 02 step 1** (`TelegramDispatcher`, `SendResult`).

## Change
- `TGbot::apiRequest()` returns `null` on a cURL failure and only logs `curl_errno`: keep it in a property, add `getLastCurlErrno(): ?int` (reset to `null` at the start of every request).
- `SendResult`: add `curl_errno ?int` and `isUnknown()`. Classification becomes:
  - `isTransient()`: `error_code` 429 or ≥ 500, `'rate_limit_deadline'`, or a network failure with `curl_errno` 6, 7 or 35 (request never left).
  - `isUnknown()`: network failure with any other errno (28 timeout, 52, 56…): Telegram may have delivered; never retried.
  - `isPermanent()` and `isRejected()` unchanged.
- Dispatcher: retry `isTransient()` (not `'rate_limit_deadline'`) up to 2 more times; sleep `retry_after` on 429 (cap 5 s), else 1 s. Never retry permanent, unknown or rejected. `attempts` counts calls.
- Executor/callers: `isUnknown()` is treated like rejected (log ERROR, continue as if sent: at-most-once).

## Verify
Extend `tmp/test_step_router.php` (or a sibling script) with classification cases: errno 7 → transient, 28 → unknown, 429/502 → transient, 403 → permanent, 400 "chat not found" → permanent, 400 other → rejected. Manual: kill network briefly on a test bot, confirm one delivery and no duplicate on a timeout.
