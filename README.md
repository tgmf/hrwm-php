# Telegram Bot Management Platform
## Developer Documentation

---

## 📋 Overview

A PHP-based platform for creating and managing Telegram bots with visual scenario builders, FSM-driven conversation flows, and modular functionality for scheduling, testing, and analytics.

### Technology Stack
- **Backend**: PHP 5.4+ (compatible with PHP 8.x)
- **Database**: MySQL 5.6+
- **Web Server**: Apache/Nginx with SSL
- **API**: Telegram Bot API (webhooks)
- **Processing**: Cron-based background jobs

---

## 🏗️ Architecture

### System Flow
```
Telegram Users → Telegram API → botIndex.php → FSM Engine → Modules
                                                      ↓
                                              Database Layer
```

### Core Components
- **botIndex.php**: Webhook entry point, receives and routes Telegram updates
- **FSM.php**: State machine managing conversation flow and user sessions
- **FSM_states.php**: State definitions and transition logic
- **ActionHandler.php**: Processes actions attached to FSM states (validation, saving answers, etc.)
- **VariableManager.php**: Unified variable lifecycle management (set, replace, tag-scoped storage)
- **Base.php/Data.php**: Database abstraction layer
- **TGbot.php**: Telegram API wrapper
- **Modules**: Pluggable functionality (scheduling, testing, analytics)

### Data Flow
1. Webhook receives Telegram update
2. System identifies user and current state
3. FSM processes input and determines next action
4. VariableManager replaces placeholders in messages
5. Module handles request if needed
6. Response sent to user
7. State and variables updated in database

---

## 🚀 Installation

### Prerequisites
- PHP 5.4+ with PDO extension
- MySQL 5.6+ with utf8mb4 support
- SSL certificate (required for webhooks)
- Cron job access

### Setup Steps

**1. Database**
```sql
CREATE DATABASE telegram_bots CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Import schema from tables.php
```

**2. Configuration** (`config.php`)
```php
<?php
return [
    'db' => [
        'host' => 'localhost',
        'database' => 'telegram_bots',
        'username' => 'your_username',
        'password' => 'your_password',
        'charset' => 'utf8mb4'
    ],
    'APIUrl' => [
        'APIUrlTG' => 'https://api.telegram.org/bot',
        'botIndex' => 'https://yourdomain.com/__HR/botIndex.php'
    ],
    'tables' => [
        'bots' => 'bots',
        'fsm_states' => 'fsm_states',
        'fsm_subscribers' => 'fsm_subscribers',
        'scenarios' => 'scenarios',
        'tests' => 'tests',
        'test' => 'test',
        'test_history_answers' => 'test_history_answers',
        'test_history_try' => 'test_history_try',
        'schedules' => 'schedules',
        'schedule_bookings' => 'schedule_bookings',
        'schedule_slots' => 'schedule_slots',
        'fsm_states_history' => 'fsm_states_history'
    ]
];
```

**3. Webhooks**
```bash
# Register webhook for each bot
https://api.telegram.org/bot{TOKEN}/setWebhook?url=https://yourdomain.com/__HR/botIndex.php?id={BOT_ID}
```

**4. Permissions**
```bash
chmod 755 processing/
chmod 644 *.php
chmod 666 *.log
```

**5. Cron Jobs**
```bash
# Trigger processing (every minute)
* * * * * php /path/to/trigger_checker.php

# Analytics (daily at 2 AM)
0 2 * * * php /path/to/processing/analytics/cron_update_analytics.php

# Schedule reports (weekly on Monday at 9 AM)
0 9 * * 1 php /path/to/processing/schedules/cron_update_schedule.php
```

**Note:** All cron scripts should set `date_default_timezone_set('UTC')` for consistency

---

## 💡 Core Systems

### FSM (Finite State Machine)

The FSM tracks user conversation state and manages transitions between steps.

```php
// Get user's current state
$fsmSubscriber = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
$current_state = $fsmSubscriber['current_state'] ?? null;

// Process and get next step data from scenario
$nextStepData = $objFSMstates->getCurrentStep($id_scenario, $current_state, $module_key, $module_id);

// Update user state
$objFSM->setFsmSubscriber($chat_id, $id_scenario, $state_key, $module_key, $module_id);
```

**Key Tables:**
- `fsm_subscribers`: User sessions and current states (includes `scenario_variables` JSON)
- `fsm_states`: State definitions and transitions
- `scenarios`: Bot conversation flows

### Variable Management

VariableManager provides unified lifecycle for user-specific variables with tag-scoped storage.

```php
// Initialize (already available globally)
$objVariableManager = new VariableManager($config);
$objVariableManager->getObjDatabase($objData);

// Save variables (tag-scoped)
$vars = ['score' => 85, 'name' => 'John'];
$objVariableManager->set($chat_id, $id_scenario, $vars, $tag);

// Replace variables in text
$message = "Hello {name}, your score is {score}";
$replaced = $objVariableManager->replaceVarsInText(
    ['message_text' => $message],
    $chat_id,
    $context,  // Pre-populated system vars
    $objSubscribers,
    $objHistory
);
// Result: "Hello John, your score is 85"
```

**Variable Syntax:**
- Simple: `{variable_name}` - Resolves from current tag scope
- Tag-prefixed: `{tag_name:variable_name}` - Cross-tag access
- System: `{first_name}`, `{chat_id}`, `{bot_name}`, `{current_state}`, `{previous_state}`, `{last_visit}` - Auto-populated. `{previous_state}` is the block the user was on before the current hop (read before `moveTo()`); on the first hop of a trigger/bulk redirect it is where the user was waiting, so a `setVariables` action on the target block can save it (`triggered_from = {previous_state}`); later hops of the chain overwrite it. Both `current_state` and `previous_state` are also written to the `default` tag of `scenario_variables` at the end of every chain (so `{default:current_state}` works anywhere, and `{previous_state}` resolves in button targets at click time); the real state stays in `fsm_subscribers.current_state`. `{last_visit}` is the user's last activity (any user action, not state changes by triggers/bulk), as a `{datetime}`-format date in the bot timezone, so `{= datetime - last_visit}` is seconds away. Stored as `last_visit` in the `default` tag of `scenario_variables` (written in botIndex on every update; read from there whatever the block's tag). During a user's own update it holds the activity *before* that update; empty for a user with no recorded activity yet. `{current_state}` is the id of the block being processed (set on every executor hop; for a button click, the block holding the button); user variables cannot override it
- Nested: `{result{x}}` - Inner variable is resolved first (`x = 1` → `{result1}`); works in tags (`{quiz{n}:score}`) and expressions (`{= score{x} * 2}`), up to 5 nested layers
- Math: `{= score * 2 + quiz_1:bonus}` - Arithmetic over bare variable names (plain, tagged, `agg.*`)
  - Operators: `+ - * / %`, unary minus, parentheses
  - Functions: `round(x[, n])`, `floor(x)`, `ceil(x)`, `abs(x)`, `min(a, b, ...)`, `max(a, b, ...)`
  - Non-numeric or empty values count as `0`; `3,5` is read as `3.5`
  - Result uses `.` as decimal separator, integers without decimals (`0.1 + 0.2` → `0.3`)
  - Invalid expression or division by zero → empty string + WARNING in log
  - Dates: a variable holding `Y-m-d`, `d.m.Y` (optionally with `H:i` / `H:i:s`) or the bot's slash format is a date (`DateValue`); numbers in date math are seconds. `date + n`, `n + date`, `date - n` → date in the same format; `date - date` → seconds; other operators/functions on dates → empty string. Calculated in UTC
  - Comparisons: `== != > >= < <=` return `1` or `0`: `{= score > 3}`, `{= city != "Paris"}`. Lowest precedence, no chaining (`1 < x < 5` → empty string); use parentheses inside a larger expression: `(score > 10) * 5`. Two dates compare by moment, numbers as numbers; a non-numeric variable against a number counts as `0`, but against a `"literal"` the comparison is by text (`0 == "abc"` → `0`). Case-sensitive
  - Text: `&` joins operands as a string (lower precedence than arithmetic), `"literals"` in double quotes: `{= date & " " & time}` → `27.09.2026 14:05`. Variables keep their raw text (`05` stays `05`); text can't be used in arithmetic (→ empty string). Router variable field: `= date & " " & time`
- Date: `{date}` - Current date in bot timezone, format by timezone region (`TimezoneHelper::getDateFormat`): US `m/d/Y`; Japan/China/Korea/Taiwan `Y-m-d`; UK, Ireland, France, Spain, Italy, Portugal, Belgium, Latin America, Canada, India, Australia, NZ `d/m/Y`; everything else `d.m.Y`. Slash dates are recognized only in the bot's own order
- Datetime: `{datetime}` - Current date and time in bot timezone, `{date}` format + ` H:i` (e.g. `27.09.2026 14:05`); unlike `{date}` (midnight) it carries the current time
- Seconds: `{seconds}` - Current Unix timestamp (seconds since 1970-01-01 UTC), timezone-independent; a number, not a date (`{= seconds - start}` → elapsed seconds)
- Router conditions: when both sides are dates, `== != > >= < <=` compare by timestamp (formats may differ); otherwise numeric if either side is a number, else string
  - Block targets: every output port has an ID field (typing an ID replaces dragging the connector; connected ports show the ID). It accepts `{var}` / `{= expr}`, resolved at run time (buttons: on click); no connector is drawn for such a port. A trigger reachable only via a variable target is not found by the stuck-user scan
  - Works everywhere `{var}` works: messages, button text/points, block targets, action params, setVariables (`counter = {= counter + 1}`), router conditions, analytics templates

**Storage Structure:**
```json
{
  "default": {"score": 85, "name": "John"},
  "quiz_1": {"total_score": 90, "passed": true},
  "quiz_2": {"total_score": 75}
}
```

**Key Features:**
- Tag-based isolation (each scenario/quiz has own namespace)
- Batched database queries for efficiency
- Cross-tag variable access with `{tag:variable}` syntax
- System variables pre-populated from webhook context
- Automatic replacement in messages and action parameters

**Scenario settings variables — bulk import:**
The scenario settings modal can fill its custom variables from a `.csv` file or a Google Sheet (columns: name, value, comment, hidden; optional header row). Merge mode: same name is updated, new names are added. The import only fills the form; the regular save button persists it. Parsing/validation: `classes/utils/SettingsVarsImport.php`; endpoint: `processing/scenarios/importSettingsVars.php`; Google access: `classes/GoogleSheetsClient.php` (shared with `ActionHandler` for appending rows).

**Integration Points:**
- `ActionHandler`: All actions save variables via VariableManager
- `botIndex.php`: Message rendering uses `replaceVarsInText()`
- `trigger_checker.php`: Cron notifications support variables
- Absolute triggers: the anchor date (`date_variable`) is any variable or `{= expr}` (default `{booking_start_at}`; also `{booking_end_at}`, `{booking_created_at}`, `{last_visit}`, `{deadline}`...). There is no special booking branch: the anchor is resolved like everything a scenario reads (`BlockExecutor::resolveTarget`), as a date in the bot timezone in the bot's date format; the condition waits while it isn't a date. System dates (`booking_start_at`, `booking_end_at`, `booking_created_at`, `last_visit`) are stored in UTC `Y-m-d H:i:s` and converted to the bot timezone only when shown, by `VariableManager::replaceVarsInText()` (every stored `is_date` variable of `VariableRegistry` is in UTC; `booking_date` and `booking_time_formatted` are not stored, they are formed from the converted `booking_start_at`); `get()` stays raw for machinery. The queue (`trigger_queue`) has one row per (subscriber, scenario, trigger block), reused forever (UNIQUE key). `next_fire_at` (UTC) is when the cron must look at the row again; NULL = nothing to wait for. Change events only mark rows dirty (`next_fire_at = now`): any `VariableManager::set()` (`TriggerQueue::touch`), scenario publish (`syncScenarioTriggers`), scenario settings change, bot timezone change. `trigger_checker.php` is the only place that computes: it takes due rows (lease by `next_fire_at`), evaluates them (`AbsoluteTriggerEvaluator`), sends every due condition in time order, and stores the next fire time. Every condition fires at most once per anchor moment: `uuid@anchor_unix_ts` in `trigger_queue.processed_conditions` (entries older than 90 days or of deleted conditions are dropped); a new anchor (reschedule, new `{last_visit}`) fires again. Conditions more than 10 minutes late are skipped, not sent. Cancelled bookings clear the dates, so nothing is due. Rows of a disconnected scenario are `cancelled` (memory kept) and wake up on reconnect; rows of deleted trigger blocks, scenarios and subscribers are deleted (weekly orphan sweep in `cron_cleanupMedia.php`)

### Multimedia Support

- Upload images, videos, audio, documents (up to 50MB)
- Support for external URLs
- Automatic file_id caching per bot for fast delivery
- Smart fallback from cached file_id to URL if needed
- Automatic cleanup of unused media (weekly cron)
- Files stored in `/media/` directory, registered in `media_library` with clean URLs. Cache-busters added dynamically during send attempts to avoid Telegram's error caching.
- Cleanup script removes orphaned files and unused entries.
- `media_accounts` lists which accounts may use a file: whoever uploaded it, also when the same file was already stored for another account. A scenario with another account's file can't be published.

### Module System

Modules extend bot functionality through a plugin pattern.

```php
// Initialize ActionHandler with dependencies
$actionHandler = new ActionHandler($objData->getPDO(), $objHistory, $objTGbot, $token, $objBots, $objVariableManager, $objScheduleModule);

// Module activation via actions in FSM state
foreach ($actionsOnEnter as $action) {
    $functionName = $action['function'];
    if (method_exists($actionHandler, $functionName)) {
        $actionHandler->{$functionName}($params);
    }
}
```

**Available Modules:**
- **Scheduling**: Appointment booking and calendar management
- **Testing**: Quiz/survey creation and response tracking  
- **Analytics**: Event tracking and reporting
- **History**: User interaction and answer tracking (used across modules)

**Creating Custom Modules:**
1. Extend `Base` class
2. Implement processing logic
3. Register module key in system
4. Add database tables if needed
5. Create action methods for integration with ActionHandler

### Database Layer

All database operations use PDO through the abstraction layer.

```php
// Base class provides common functionality
class CustomModule extends Base {
    public function getData($id) {
        $sql = 'SELECT * FROM table WHERE id = :id';
        // Query($sql, $params, $return_type, $fetch_all)
        // return_type: 1=fetch, 0=execute
        // fetch_all: 1=fetchAll, 0=fetch
        return $this->objDatabase->Query($sql, [':id' => $id], 1, 1);
    }
}
```

**Core Tables:**
- `bots`: Bot configurations and tokens
- `fsm_states`: Scenario step definitions
- `fsm_subscribers`: User state management
- `scenarios`: Conversation flows

---

## 🔌 API Integration

### Telegram Bot API

The platform communicates with Telegram via webhooks and the Bot API.

```php
// Receiving updates (botIndex.php)
$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    // Handle text message
    $text = $update['message']['text'];
    $chat_id = $update['message']['chat']['id'];
}

if (isset($update['callback_query'])) {
    // Handle button press
    $callback_data = $update['callback_query']['data'];
}
```

**TGbot.php Methods:**
- `sendMessage($chat_id, $text, $keyboard)`: Send message
- `editMessageText($chat_id, $message_id, $text)`: Edit message
- `answerCallbackQuery($callback_id)`: Respond to button click

---

## 🛠️ Development

### Directory Structure
```
├── classes/          # Core system classes
├── controllers/      # Page controllers and UI
├── views/           # Templates and frontend
├── processing/      # Background jobs and cron scripts
├── js/             # Frontend JavaScript
└── css/            # Styles
```

### Adding New FSM States
1. Define state in scenario JSON
2. Configure message text and keyboard
3. Set transition logic
4. Test flow in bot

### Debugging
```php
// Enable debug mode in botIndex.php
$ViewAll = 1;

// Use logger for debugging
require_once 'logger.php';
logEvent('Debug message', ['data' => $value], 'INFO');
```

**Log Files:**
- `processing/schedules/debug_log.txt`
- `processing/analytics/analytics_cron_log.txt`  
- `trigger_checker_log.txt`
- `php_error.log` (PHP errors in botIndex.php)
- Custom logs via `logger.php`

---

## 📊 Database Schema

### Essential Tables

**fsm_subscribers** - User state tracking
```sql
- chat_id: Telegram user ID
- id_bot: Bot identifier
- current_state: Current FSM state key
- module_key: Active module ('scenario', 'test', 'schedule')
- module_id: ID of active module instance
- id_scenario: Current scenario ID
- scenario_variables: JSON storage for tag-scoped variables
- date_last_visit: Reminder clock (set on any update and on every state change, including triggers/bulk)
```

**fsm_states** - Conversation steps
```sql
- id_state: Primary key
- state_key: Unique state identifier
- id_scenario: Parent scenario
- message_text: Message to send
- media_id: Media file ID (Telegram)
- media_url: Media URL — Deprecated, use media_id
- keyboard_json: Button configuration
- actions_json: Actions to execute on step
- next_state: Default next state
- module_key: Module to activate
- next_module_id: Module instance ID
- method: Send method (sendMessage, editMessageText)
```

**schedules** - Booking configuration
```sql
- name: Schedule name
- id_scenario: Associated scenario
- booking_window_days: Advance booking limit
- destinations: Telegram group for reports
```

---

## 🔒 Security

### Best Practices
- Store credentials in `config.php` (never commit to repo)
- Use parameterized queries for all database operations
- Validate all user input before processing
- Implement rate limiting on webhook endpoint
- Rotate bot tokens regularly

### File Permissions
```bash
chmod 755 processing/ uploads/  # Directories
chmod 644 *.php                  # PHP files
chmod 666 *.log                  # Log files
```

---

## 📈 Performance

### Current Metrics
- Webhook processing: ~500ms average
- Concurrent users: 50-100 per bot
- Database queries: 5-10 per request
- Memory usage: <50MB per request

### Known Bottlenecks
- Synchronous webhook processing
- Large scenario JSON parsing
- Cron-based trigger delays

---

## ❓ Troubleshooting

### Webhook Issues
1. Verify SSL certificate is valid
2. Check webhook URL registration
3. Confirm bot token is correct
4. Review webhook logs

### State Transition Issues
1. Verify state keys match in database
2. Check scenario JSON structure
3. Enable debug mode and review logs
4. Test with simple flow first

### Cron Job Issues
1. Verify cron syntax and PHP path
2. Check file permissions
3. Review cron job logs
4. Ensure database connection works

---

## 📚 Resources

### Key Files
- `botIndex.php`: Webhook entry point
- `logger.php`: Centralized logging system
- `classes/FSM.php`: State machine core
- `classes/VariableManager.php`: Variable lifecycle manager
- `classes/ActionHandler.php`: Action processor
- `classes/GoogleSheetsClient.php`: Google Sheets API (service account auth, append/read rows)
- `classes/TGbot.php`: Telegram API wrapper
- `config.php`: Configuration settings

### Documentation
- Telegram Bot API: https://core.telegram.org/bots/api
- Project configuration in `config.php`
- Database schema in `tables.php`

---

*For questions or issues, review logs first, then check state definitions in database.*
