# Known Bugs

Found while researching the in-app help page («Справка»), 2026-09-27.

**Status:** **verified** means the code path was read and confirmed. **Unverified** means it was reported during exploration but not re-checked. **Fixed** means a fix has been committed.

---

## 🚨 Critical: security

### 27. Unauthenticated file upload allowed running PHP on the server
- **Where:** [processing/scenarios/uploadMedia.php](processing/scenarios/uploadMedia.php); also [registerMediaUrl.php](processing/scenarios/registerMediaUrl.php), [uploadPhoto.php](processing/scenarios/uploadPhoto.php), `deletePhoto.php` (removed later, nothing called it)
- **What happens:** found while fixing #19. None of the four endpoints checked the login. `uploadMedia.php` also kept the uploaded file's own extension and saved it into the web-served `/media/` folder. Anyone could upload `shell.php` and run it. The other three allowed anonymous media-library inserts, image uploads and deletes in `uploads/bot_photos/`.
- **Fix:** login check (JSON 401) on all four; `uploadMedia.php` accepts only media/document extensions (images, video, audio, pdf, office, txt, csv, zip).
- **Also do on the server** (`media/` is gitignored, so this isn't in the repo): check `media/` for any `.php` / `.phtml` files that shouldn't be there, and turn off script execution in `media/.htaccess`, e.g. `php_flag engine off` (mod_php) or `<FilesMatch "\.(php|phtml|phar)$">Require all denied</FilesMatch>`.
- **Status:** fixed (code); server steps pending

### 28. Actions by ID did not check the owner
- **Where:** [Bots.php](classes/Bots.php), [scenariosProc.php](processing/scenarios/scenariosProc.php), [scenarioController.php](controllers/scenarios/scenarioController.php), [save.php](processing/schedules/save.php), [linkScenario.php](processing/schedules/linkScenario.php), [BulkMessagesModule.php](classes/BulkMessagesModule.php), [Subscribers.php](classes/Subscribers.php), [uploadMedia.php](processing/scenarios/uploadMedia.php)
- **What happens:** a signed-in user could stop, delete or edit another client's bots, scenarios, schedule slots and campaigns by sending their ID, and could be given another client's file when uploading one with the same name.
- **Fix:** the owner is checked before anything is read or changed.
- **Status:** fixed

### 29. Login: stored passwords, short lockout, no CSRF protection
- **Where:** [Errors.php](classes/Errors.php), [loginProc.php](processing/loginProc.php), [Block.php](classes/Block.php), [Session.php](classes/Session.php), [userProc.php](processing/user/userProc.php)
- **What happens:** every login attempt saved the password as plain text in `users_try_log` and the login page filled it back in for the same IP. The unlock cron lifted IP blocks after 1 minute instead of 29. Forms accepted posts from other sites, and a password could be changed without the current one.
- **Fix:** all of the above, plus a new session ID on login and HttpOnly/SameSite cookies.
- **Also do on the server:** `UPDATE users_try_log SET password = '';`
- **Status:** fixed (code); server step pending

---

## 🔴 High: the feature silently does nothing

### 1. `injectUserCounters` always returns `[]`
- **Where:** [classes/ActionHandler.php:157](classes/ActionHandler.php#L157)
- **What happens:** the guard `if (empty($chat_id) || empty($id_bot)) return [];` uses `$id_bot`, which is never defined in the method. The editor action «Проверить счетчики отмен» therefore never initialises `cancellation_count` / `reschedule_count`.
- **Fix:** drop the `$id_bot` check (it isn't used afterwards), or read `$params_for_action['id_bot']`.
- **Status:** fixed — the guard now checks `$id_scenario`, which the method needs

### 2. Subscribers «Отправить сообщение» never sends
- **Where:** [views/subscribers/subscribersButtonView.php:103,138](views/subscribers/subscribersButtonView.php#L138)
- **What happens:** the modal form and button are named `send_bulk_message`. [siteRouter.php:146](siteRouter.php#L146) and [processing/subscribers/subscribersProc.php:194](processing/subscribers/subscribersProc.php#L194) expect `send_bulk_messages`, so the POST falls through to «Неизвестное действие».
- **Fix:** rename the form and button to `send_bulk_messages`. The older `.phpbck05` copy used the correct name.
- **Status:** fixed

### 3. «Распарсить резюме HH.ru» has no backend
- **Where:** [views/scenarios/scenarioContentView.php:111](views/scenarios/scenarioContentView.php#L111)
- **What happens:** the editor offers `parseHhResume`, but `ActionHandler` has no such method. `botIndex.php` skips unknown actions via `method_exists`, so the action silently does nothing.
- **Fix:** implement the method, or remove the option from the editor.
- **Status:** fixed — option removed from the editor; scenarios that already contain it show `parseHhResume (process)` and can delete it

### 4. AI actions fail on case-sensitive filesystems
- **Where:** [classes/ActionHandler.php:1656](classes/ActionHandler.php#L1656)
- **What happens:** the code has `require_once(__DIR__ . '/ai_models/AIModelFactory.php')`, but the file is `classes/ai_models/aiModelFactory.php`. It works on Windows and gives a fatal error on Linux.
- **Fix:** match the filename case in either the require or the file.
- **Status:** fixed — the require now uses `aiModelFactory.php`

### 5. «Сохранять все шаги в историю» is stored in two places
- **Where:** saved into `scenarios.settings` JSON at [processing/scenarios/scenariosProc.php:74](processing/scenarios/scenariosProc.php#L74); read from settings at [botIndex.php:723](botIndex.php#L723).
- **What happens:** three other readers use the `scenarios.save_all_steps_to_history` **column** instead:
  - the settings checkbox, [classes/View.php:1803](classes/View.php#L1803);
  - [trigger_checker.php:362](trigger_checker.php#L362);
  - [classes/MessageSender.php:346](classes/MessageSender.php#L346).

  As a result:
  - the checkbox doesn't reflect the saved value;
  - trigger- and cron-sent steps ignore the setting.
- **Fix:** read it from the settings JSON everywhere (`$all_settings['save_all_steps_to_history']` in View.php).
- **Status:** fixed — all readers use the settings JSON; the `scenarios.save_all_steps_to_history` column is no longer read and can be dropped

---

## 🟠 Medium: data loss or wrong behaviour

### 6. Slots with bookings can be deleted
- **Where:** [processing/schedules/save.php:190](processing/schedules/save.php#L190)
- **What happens:** the save step keeps slots only if `status != 'booked'`. Bookings set the status to `available` / `full` ([classes/ScheduleModule.php:306,345](classes/ScheduleModule.php#L306)), never `booked`. The guard never matches, so a slot with bookings can be deleted.
- **Fix:** guard on `current_bookings = 0`, or on `status NOT IN ('full')` plus a bookings check.
- **Status:** fixed — deletion requires `current_bookings = 0`; the save message reports how many booked slots were kept

### 7. Autosave stops after a failed media upload
- **Where:** [views/scenarios/scenarioContentView.php:3207](views/scenarios/scenarioContentView.php#L3207)
- **What happens:** `uploadInProgress = true` is set before the upload and reset only on success (line 3229). The `.catch` at line 3239 never resets it. After one failed upload, `saveAllBlocks()` returns early until the page is reloaded, and edits are lost.
- **Fix:** add `uploadInProgress = false;` in `.catch`, or use `.finally`.
- **Status:** fixed — the flag is reset on every outcome, and a failed upload triggers a save of edits made meanwhile

### 8. Deleting a block leaves dangling links
- **Where:** [views/scenarios/scenarioContentView.php:4099-4125](views/scenarios/scenarioContentView.php#L4099-L4125)
- **What happens:** cleanup clears `target`, button targets and router conditions. It does not clear:
  - trigger rule targets (`cond.target` on `type === 'trigger'`);
  - schedule-module outputs `no_slots_target` / `error_target`.
- **Fix:** extend the cleanup to those block types.
- **Status:** fixed — cleanup also covers trigger `target_else` / rule targets and `no_slots_target` / `error_target`

### 9. AI dialog ignores tagged question variables
- **Where:** [classes/ActionHandler.php:1133](classes/ActionHandler.php#L1133)
- **What happens:** the regex `/\{(ai_dialog_\d+_question)\}/` doesn't match the tagged form `{tag:ai_dialog_12_question}`, so a prompt written that way fails with «No ai_dialog_*_question variables found». Step keys are the editor's numeric block ids, except the first block, which is always `start`; so the numeric-only pattern also misses a question saved on the start block (rare).
- **Status:** fixed — `{tag:ai_dialog_…_question}` is matched and read from that tag; `start` is matched too

### 10. Gamification «Заданный период» drops the last day
- **Where:** [classes/GamificationReporter.php:239](classes/GamificationReporter.php#L239)
- **What happens:** `period_end` comes from `<input type="date">` (`YYYY-MM-DD`) and is used unchanged, so it compares as `00:00:00`. Registrations on the end day are excluded.
- **Fix:** append ` 23:59:59` to the end date. Subscribers filters already do this for `date_time_created_to`.
- **Status:** fixed

### 11. The booking prompt always says «(по МСК)»
- **Where:** [classes/ScheduleModule.php:283](classes/ScheduleModule.php#L283)
- **What happens:** slots are displayed in the bot's timezone, which may not be Moscow.
- **Fix:** show `{timezone}`, or drop the suffix.
- **Status:** fixed — «по МСК» for `Europe/Moscow`, otherwise «по времени <timezone>»

### 12. An empty AI model throws «Unknown model»
- **Where:** [classes/ActionHandler.php:1645](classes/ActionHandler.php#L1645)
- **What happens:** `$action_params['model'] ?? 'gemini-3.5-flash'` falls back only when the key is missing. An empty string (the «Выберите модель...» placeholder) reaches `AIModelFactory::create('')`, which throws.
- **Fix:** use `?: 'gemini-3.5-flash'` instead of `??`.
- **Status:** fixed (in «migrate ai model from 2.5 to 3.*»)

### 13. Scenario settings variables don't resolve in analytics templates
- **Where:** [classes/AnalyticsReporter.php:57-75](classes/AnalyticsReporter.php#L57-L75)
- **What happens:** the reporter loads `$settings` but passes neither them in `$render_context` nor via `setScenarioSettings()`. `{my_setting}` in a template renders empty, although the template modal says settings variables are available.
- **Fix:** call `$this->objVariableManager->setScenarioSettings($settings)` or merge `$settings` into `$render_context`.
- **Status:** fixed — both are done, so `{name}`, `{tag:name}` and `{= name …}` resolve

### 14. `destinations` edge cases
- **Where:** [classes/utils/ReportingHelper.php:5-6,41](classes/utils/ReportingHelper.php#L5)
- **What happens:**
  - `{destinations}:42` is substituted before splitting, so the thread applies only to the **last** id in the list.
  - A bare `:42` is rejected as an invalid chat_id, although the docblock says it is accepted.
- **Status:** fixed — placeholders expand per entry, and `{var}:42` applies thread 42 to each id without its own thread; the docblock no longer claims `:42` is accepted (it has no chat to attach to)

### 15. Booking display variables are missing or stale after booking and in reminders
- **What happens:** `{booking_time_formatted}`, `{booking_date}`, `{booking_time_start}`, `{booking_time_end}` were only set by «Проверить статус записи» (`injectBookingStatus`). Booking itself stored only `booking_datetime` (`Y-m-d H:i:s`) and the raw UTC slot times. So right after booking, or in a reminder, the display variables were empty unless that router action had run — and stale after a reschedule until it ran again. `trigger_checker.php` also put a formatted `booking_datetime` into the reminder context, but stored user variables override the context (`ensureVarsInContext`), so it never took effect.
- **Status:** fixed — booking/rescheduling now stores the four display variables (bot timezone, same format as `injectBookingStatus`); the dead `booking_datetime` override in `trigger_checker.php` is removed. `{booking_datetime}` stays machine-readable (`Y-m-d H:i:s`); use `{booking_time_formatted}` in texts.

### 16. Reminders are skipped when a trigger's first rule is «+ Ожидание»
- **Where:** [botIndex.php](botIndex.php) (booking-time trigger scheduling)
- **What happens:** `fsm_states.rule_type` is a generated column, `json_value(conditions_json, '$[0].rule_type')`, so it reflects only the **first** rule of a trigger block. A block can hold both «+ Ожидание» (relative) and «+ Напомнить» (absolute) rules, and `trigger_checker.php` processes each rule separately. When booking, `botIndex.php` looked for triggers with `rule_type = 'absolute'`, so a block whose first rule is relative never had its reminders queued.
- **Status:** fixed — the query checks `JSON_CONTAINS(conditions_json, '{"rule_type": "absolute"}')`, i.e. any rule. `rule_type` is no longer used by the code (and its index isn't used by this query); keep the column for ad-hoc queries or drop it.

---

## 🟡 Low: UI and consistency

### 17. «+ Напомнить» defaults to a variable that isn't in its dropdown
- **Where:** [views/scenarios/scenarioContentView.php:2319](views/scenarios/scenarioContentView.php#L2319)
- **What happens:** new reminders default to `date_variable: '{booking_datetime}'`, but the dropdown offers only `{booking_start_time}`, `{booking_end_time}`, `{booking_created_at}` (lines 32-38).
- **Status:** fixed — default is `{booking_start_time}` (same runtime behaviour)

### 18. The clipboard-fallback toast shows «undefined»
- **Where:** [views/scenarios/scenarioContentView.php:3893](views/scenarios/scenarioContentView.php#L3893)
- **What happens:** `showToast(..., 'info')` is called, but the `icons` map (line 490) has only `success` / `warning` / `error`.
- **Status:** fixed — uses `warning` (copied only locally, not to the system clipboard)

### 19. Documents can't be uploaded as media
- **Where:** [views/scenarios/scenarioContentView.php:231](views/scenarios/scenarioContentView.php#L231)
- **What happens:** `accept` covers only images, video and audio. The preview and `TGbot` support the `document` type, but PDFs etc. can't be picked.
- **Status:** fixed — picker accepts PDF, office files, TXT, CSV, ZIP (matching the server allowlist from #27)

### 20. Mixed languages in the editor
- **What happens:** copy/paste/delete toasts, the delete confirm and the 8-buttons-per-row warning are in English; the rest of the UI is Russian.
- **Status:** fixed — translated, plus the `value` placeholder in «Установить переменные»

### 21. «Горизонт авто-отчёта» fallback doesn't match the comment
- **Where:** [classes/ScheduleReporter.php:99-103](classes/ScheduleReporter.php#L99-L103)
- **What happens:** the comment says it "falls back to booking_window_days, then 30", but the code falls back straight to 30. The UI placeholder also mentions the booking window.
- **Status:** fixed — falls back to `booking_window_days`, then 30 (the "7-day cap" mentioned earlier doesn't exist in the code)

### 22. Registry entries that are wrong or dead
- **Where:** [classes/VariableRegistry.php](classes/VariableRegistry.php)
- **What happens:**
  - `{user_answer}` (line 44) is listed, but nothing sets it.
  - `{ai_probability}` (line 70) is labelled «Вероятность одобрения», but it holds the probability that answers are AI-generated.
- **Status:** fixed — `{user_answer}` removed (per-block answers are `{a_ID}`); `{ai_probability}` relabelled

### 23. Dead router entries
- **Where:** [siteRouter.php:147-148](siteRouter.php#L147-L148)
- **What happens:** `search_subscribes` and `create_segment` are in `$subscriber_actions`, but no form posts them and `subscribersProc.php` doesn't handle them.
- **Status:** fixed — removed

### 24. Password is visible in the page source
- **Where:** [views/user/userContentView.php:150](views/user/userContentView.php#L150)
- **What happens:** the «Пароль» input is pre-filled with the stored `$password` (the bcrypt hash, which was posted back and saved unchanged).
- **Status:** fixed — the field is empty with «Оставьте пустым, чтобы не менять»; a blank field keeps the password, anything entered is hashed

### 25. «Тег брони» doesn't update the live JSON preview
- **What happens:** on the Subscribers page the input is named `tag` rather than `filter_*`, so the sync listeners skip it. It is still sent on submit. It was also left enabled in advanced JSON mode.
- **Status:** fixed — both input selectors include `input[name="tag"]`

### 26. The Subscribers JSON help modal is inaccurate
- **What happens:**
  - it marks `booking_date_to` as array-capable, but the code isn't;
  - it omits `cancellation_count_max`, `reschedule_count_max`, `days_since_last_visit_max`, `date_last_visit_from/_to` and exact `date_time_created`.
- **Status:** fixed — `booking_date_to` marked «НЕТ», missing fields added

---

## Pitfalls (possibly by design)

- **`setVariables` reads bare `{var}` from the `default` tag.** Values are resolved with only `message_text` (no `block_tags`), so on a tagged block you must write `{tag:var}`. Also, keys in one action can't see each other's new values ([classes/ActionHandler.php:1056-1062](classes/ActionHandler.php#L1056-L1062)).
- **`{x:…}` suppresses `{x}`.** If a text contains `{x:` anywhere, a plain `{x}` in the same text is not replaced ([classes/VariableManager.php:333](classes/VariableManager.php#L333)).
- **Button clicks skip validation actions.** Only typed text is validated.
