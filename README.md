# V1 Telegram Bot Management Platform
## Comprehensive Documentation

---

## 🎯 1. Project Overview

### Description
The V1 Telegram Bot Management Platform is a production PHP-based system that enables users to create, manage, and deploy sophisticated Telegram bots without coding knowledge. The platform provides a visual scenario builder, finite state machine (FSM) for conversation flow management, and integrated modules for scheduling, testing, and analytics.

### Key Features
- **Visual Scenario Builder**: Drag-and-drop interface for creating bot conversation flows
- **Multi-bot Management**: Support for multiple bots per user account
- **FSM-based Conversation Engine**: State management for complex conversation flows
- **Modular Architecture**: Extensible system with pluggable modules
- **Scheduling Module**: Appointment booking and calendar management
- **Testing Module**: Quiz/survey creation and response tracking
- **Analytics System**: Comprehensive usage tracking and reporting
- **Automated Triggers**: Time-based and relative message triggers
- **Variable System**: Dynamic content insertion and user data management

### Technology Stack
- **Backend**: PHP 5.4+ (compatible up to PHP 8.x)
- **Database**: MySQL 5.6+
- **Web Server**: Apache/Nginx
- **API Integration**: Telegram Bot API
- **Frontend**: Bootstrap 5, jQuery
- **Message Queue**: Cron-based job processing

### Production Status
The system is currently in active production serving multiple clients with dozens of active bots handling thousands of daily interactions.

---

## 🏗️ 2. Architecture Overview

### System Architecture
```
┌─────────────────────────────────────────────────┐
│              Telegram Users                      │
└─────────────────┬───────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────────────┐
│         Telegram Bot API (Webhooks)              │
└─────────────────┬───────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────────────┐
│     botIndex.php (Webhook Entry Point)           │
├─────────────────────────────────────────────────┤
│  • Receive updates from Telegram                 │
│  • Parse user input                              │
│  • Route to FSM Engine                           │
└─────────────────┬───────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────────────┐
│         FSM Engine (FSM.php)                     │
├─────────────────────────────────────────────────┤
│  • State management                              │
│  • Transition logic                              │
│  • Module routing                                │
└────────┬────────────────────┬───────────────────┘
         │                    │
         ▼                    ▼
┌────────────────┐    ┌──────────────────────────┐
│    Modules     │    │    Database Layer        │
├────────────────┤    ├──────────────────────────┤
│ • Scheduling   │    │ • Base.php               │
│ • Testing      │    │ • Data.php               │
│ • Analytics    │    │ • MySQL connections      │
└────────────────┘    └──────────────────────────┘
```

### Component Relationships
- **FSM.php** ← manages → **FSM_states.php** (state definitions)
- **botIndex.php** ← uses → **TGbot.php** (Telegram API wrapper)
- **Modules** ← extend → **Base.php** (common functionality)
- **ActionHandler.php** ← processes → **Variable substitutions**
- **Cron jobs** ← trigger → **Background processing**

### Data Flow
1. **Webhook Reception**: Telegram sends update to botIndex.php
2. **User Identification**: System identifies user and current state
3. **State Processing**: FSM engine determines next action
4. **Module Routing**: If needed, specific module handles the request
5. **Response Generation**: System prepares and sends response
6. **State Update**: User's current state is updated in database

---

## 🚀 3. Installation & Setup

### Prerequisites
- PHP 5.4+ (recommended PHP 7.4+)
- MySQL 5.6+
- Apache 2.4+ or Nginx
- SSL certificate (required for Telegram webhooks)
- Cron job support

### Configuration Setup

#### 1. Database Setup
```sql
-- Create database
CREATE DATABASE telegram_bots CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Import schema (use tables.php structure)
-- Run migration scripts from /processing/db/
```

#### 2. Configuration File (config.php)
```php
<?php
return [
    // Database configuration
    'db' => [
        'type' => 'mysql',
        'host' => 'localhost',
        'database' => 'telegram_bots',
        'username' => 'your_username',
        'password' => 'your_password',
        'charset' => 'utf8mb4'
    ],
    
    // Telegram API settings
    'APIUrl' => [
        'APIUrlTG' => 'https://api.telegram.org/bot',
        'botIndex' => 'https://yourdomain.com/__HR/botIndex.php'
    ],
    
    // Table names
    'tables' => [
        'bots' => 'bots',
        'fsm_states' => 'fsm_states',
        'fsm_subscribers' => 'fsm_subscribers',
        'scenarios' => 'scenarios',
        'tests' => 'tests',
        'schedules' => 'schedules',
        'analytics' => 'analytics_events'
    ],
    
    // Redirect URLs
    'redirects' => [
        'bots_controller_redirect_url' => '/controllers/bots/botsController.php'
    ]
];
```

#### 3. Webhook Configuration
```bash
# Set webhook for each bot
https://api.telegram.org/bot{TOKEN}/setWebhook?url=https://yourdomain.com/__HR/botIndex.php?id={BOT_ID}
```

### Local Development Environment
1. Clone repository
2. Configure local database
3. Copy `config.example.php` to `config.php`
4. Set up virtual host
5. Use ngrok for webhook testing

### Production Deployment
1. Upload files to server
2. Configure database credentials
3. Set proper file permissions:
   ```bash
   chmod 755 processing/
   chmod 644 *.php
   ```
4. Configure cron jobs (see Section 6)
5. Register bot webhooks

---

## 💡 4. Core System Documentation

### 4.1 FSM (Finite State Machine) System

#### Overview
The FSM system manages conversation flow by tracking user states and handling transitions between conversation steps.

#### Key Components

**FSM.php**
- Manages user state tracking
- Handles state initialization
- Updates user progress

**FSM_states.php**
- Retrieves state definitions from database
- Manages state transition logic
- Handles conditional routing

#### State Management Flow
```php
// 1. Get current user state
$currentState = $objFSM->getCurrentState($chat_id, $id_bot);

// 2. Process user input
$nextState = $objFSMstates->determineNextState($currentState, $userInput);

// 3. Update state
$objFSM->updateState($chat_id, $id_bot, $nextState);
```

#### User Session Handling
- Sessions stored in `fsm_subscribers` table
- Each user-bot pair has unique session
- State persistence across conversations

### 4.2 Module System

#### Architecture
Modules extend base functionality through a plugin pattern, integrating seamlessly with the FSM system.

#### Module Integration
```php
// Module activation in FSM state
if ($module_key == 'schedule') {
    $objScheduleModule->processRequest($chat_id, $module_id, $context);
}
```

#### Available Modules

**Scheduling Module**
- Appointment booking
- Slot availability management
- Calendar navigation
- Reminder system

**Testing/Quiz Module**
- Test creation and management
- Answer collection and scoring
- Result calculation
- History tracking

**Analytics Module**
- Event tracking
- User behavior analysis
- Report generation

#### Creating Custom Modules
1. Extend `Base` class
2. Implement required methods
3. Register in module system
4. Add module key to FSM states

### 4.3 Database Layer

#### Database Abstraction
**Base.php**: Common database functionality
```php
class Base {
    protected $objDatabase;
    protected $config;
    
    public function __construct($config) {
        $this->config = $config;
    }
}
```

**Data.php**: Database connection and query execution
```php
class Data {
    public function Query($sql, $params, $return_type, $fetch_all) {
        // PDO-based query execution
    }
}
```

#### Key Tables

**Core Tables**
- `bots`: Bot configurations and tokens
- `fsm_states`: Scenario step definitions
- `fsm_subscribers`: User state management
- `scenarios`: Bot conversation flows

**Module Tables**
- `schedules`: Booking system configuration
- `schedule_slots`: Available time slots
- `tests`: Quiz definitions
- `test_answers`: User responses

---

## 📦 5. Module Documentation

### 5.1 Scheduling Module

#### Architecture
The scheduling module provides a complete appointment booking system with calendar interface and slot management.

#### Key Classes
- **ScheduleModule.php**: Main module controller
- **Schedules.php**: Schedule management
- **ScheduleReporter.php**: Automated reporting

#### Features
- Dynamic slot generation
- Booking conflict prevention
- Calendar navigation via callbacks
- Automated confirmation messages
- Cancellation and rescheduling

#### Integration Points
```php
// FSM state configuration
'module_key' => 'schedule',
'module_id' => 123  // Schedule configuration ID
```

### 5.2 Testing/Quiz Module

#### Components
- **Tests.php**: Test management
- **Test.php**: Individual test operations
- **History.php**: Response tracking

#### Test Flow
1. Test initialization
2. Question presentation
3. Answer collection
4. Score calculation
5. Result display

#### Configuration
```php
// Test configuration in database
[
    'questions' => [...],
    'scoring' => [...],
    'max_attempts' => 3
]
```

### 5.3 Analytics Module

#### Data Collection
- User interactions
- Module usage
- Response times
- Error tracking

#### Reporting
- **Analytics.php**: Data aggregation
- **AnalyticsReporter.php**: Report generation

#### Metrics Tracked
- Daily active users
- Message volume
- Module engagement
- Error rates

---

## ⚙️ 6. Background Processing

### Cron Jobs Overview

#### Trigger Processing (Every minute)
```bash
* * * * * php /path/to/trigger_checker.php
```
Handles:
- Relative triggers (user inactivity)
- Absolute triggers (scheduled messages)

#### Analytics Updates (Daily)
```bash
0 2 * * * php /path/to/processing/analytics/cron_update_analytics.php
```

#### Schedule Reports (Weekly)
```bash
0 9 * * 1 php /path/to/processing/schedules/cron_update_schedule.php
```

### Trigger System

#### Relative Triggers
- Based on user inactivity
- Configured per scenario step
- Progressive messaging

#### Absolute Triggers
- Time-based scheduling
- Calendar integration
- Reminder system

### Processing Directory Structure
```
processing/
├── analytics/
│   ├── analyticsProc.php
│   └── cron_update_analytics.php
├── schedules/
│   ├── cron_update_schedule.php
│   └── debug_log.txt
├── triggers/
│   └── trigger_checker.php
└── bots/
    └── botsProc.php
```

---

## 🔌 7. API & Integration

### 7.1 Telegram Bot API Integration

#### Webhook Handler (botIndex.php)
```php
// Main webhook processing
$update = json_decode(file_get_contents("php://input"), true);

// Message handling
if (isset($update['message'])) {
    // Process text message
}

// Callback query handling
if (isset($update['callback_query'])) {
    // Process button press
}
```

#### TGbot.php Class
Key methods:
- `sendMessage()`: Send text messages
- `editMessageText()`: Update existing messages
- `answerCallbackQuery()`: Respond to button clicks
- `setWebhook()`: Configure webhook URL
- `getWebhookInfo()`: Check webhook status

### 7.2 Internal API Endpoints

#### Bot Management
- `/processing/bots/botsProc.php`: Create/update/delete bots
- `/controllers/bots/botsController.php`: Bot administration

#### Scenario Management
- `/controllers/scenarios/scenariosController.php`: Visual editor
- `/processing/scenarios/saveScenario.php`: Save scenario data

#### User Management
- `/processing/user/userProc.php`: User settings
- `/processing/profile/profileProc.php`: Profile updates

---

## 🛠️ 8. Development Guidelines

### 8.1 Code Structure

#### Class Naming Conventions
- PascalCase for class names: `ScheduleModule`
- camelCase for methods: `getCurrentState()`
- snake_case for database fields: `current_state`

#### File Organization
```
├── classes/          # Core system classes
├── controllers/      # Page controllers
├── views/           # UI templates
├── processing/      # Background jobs
├── js/             # Frontend scripts
└── css/            # Styles
```

### 8.2 Adding New Features

#### Creating New FSM States
1. Add state definition to scenario JSON
2. Configure transitions
3. Set up keyboard/actions
4. Test state flow

#### Adding New Modules
1. Create module class extending `Base`
2. Implement processing logic
3. Add module key to system
4. Create database tables if needed

### 8.3 Debugging & Troubleshooting

#### Log Files
- `/processing/schedules/debug_log.txt`: Schedule operations
- `/processing/analytics/analytics_cron_log.txt`: Analytics processing
- `/trigger_checker_log.txt`: Trigger execution
- `/webhook_log.txt`: Incoming webhooks

#### Debug Mode
Enable in specific controllers:
```php
$ViewAll = 1; // Enable debug output
```

---

## 📊 9. Database Reference

### 9.1 Core Tables

#### fsm_subscribers
User state management
```sql
- id: Primary key
- chat_id: Telegram user ID
- id_bot: Bot identifier
- current_state: Current FSM state
- module_key: Active module
- date_last_visit: Last activity
```

#### fsm_states
Scenario step definitions
```sql
- id_state: Primary key
- id_scenario: Scenario ID
- state_key: Unique state identifier
- message_text: Message content
- keyboard_json: Button configuration
- next_state: Default next state
- module_key: Module to activate
```

### 9.2 Module Tables

#### schedules
Booking system configuration
```sql
- id: Primary key
- name: Schedule name
- id_scenario: Associated scenario
- booking_window_days: Advance booking limit
- reporting_group_id: Telegram group for reports
```

#### tests
Quiz/test definitions
```sql
- id_test: Primary key
- name: Test name
- questions_json: Question configuration
- scoring_config: Score calculation rules
```

---

## 🔒 10. Security & Configuration

### Environment Variables
Store sensitive data in `config.php`:
- Database credentials
- API endpoints
- Bot tokens

### Token Management
- Never commit tokens to repository
- Use environment-specific configs
- Rotate tokens regularly

### File Permissions
```bash
# Directories
chmod 755 /processing
chmod 755 /uploads

# PHP files
chmod 644 *.php

# Logs (writeable)
chmod 666 debug_log.txt
```

### Security Best Practices
- Validate all user input
- Use parameterized queries
- Implement rate limiting
- Regular security audits

---

## 📈 11. Performance & Monitoring

### Current Metrics
- Average webhook processing: ~500ms
- Concurrent users: 50-100 per bot
- Database queries per request: 5-10
- Memory usage: <50MB per request

### Bottlenecks
- Synchronous webhook processing
- Database connection pooling
- Large scenario JSON parsing
- Cron job scheduling limitations

### Monitoring Setup
- Application logs via `logger.php`
- Database slow query log
- Server resource monitoring
- Telegram API rate limit tracking

---

## 🔄 12. V2 Transition Information

### Migration Strategy
V2 (Python/FastAPI) will operate independently during development, with complete migration after feature parity is achieved.

### Feature Mapping
| V1 Component | V2 Equivalent |
|-------------|---------------|
| PHP/MySQL | Python/PostgreSQL |
| Cron triggers | APScheduler |
| FSM.php | State machine library |
| Manual caching | Redis |

### Data Migration
- Export/import scripts for user data
- Scenario format conversion
- Module data transformation
- History preservation

---

## ❓ 13. Troubleshooting & FAQ

### Common Issues

#### Webhook Not Responding
1. Check SSL certificate
2. Verify webhook URL
3. Check bot token
4. Review error logs

#### State Transitions Not Working
1. Verify scenario JSON
2. Check state keys
3. Review FSM logs
4. Test with debug mode

#### Cron Jobs Not Running
1. Verify cron syntax
2. Check PHP path
3. Review permissions
4. Check error logs

#### Database Connection Issues
1. Verify credentials
2. Check MySQL service
3. Review connection limits
4. Check firewall rules

---

## 📎 Appendices

### A. Complete Class Reference

#### Core Classes
- **Base.php**: Base class for all components
- **Data.php**: Database operations
- **FSM.php**: State machine engine
- **FSM_states.php**: State definitions
- **TGbot.php**: Telegram API wrapper

#### Module Classes
- **ScheduleModule.php**: Booking system
- **Tests.php**: Quiz management
- **Analytics.php**: Data tracking

#### Utility Classes
- **ActionHandler.php**: Action processing
- **VariableRegistry.php**: Variable management
- **Session.php**: Session handling

### B. Configuration Reference

#### Required Settings
- Database connection
- Telegram API URL
- Webhook endpoint

#### Optional Settings
- Debug mode
- Logging levels
- Cache settings

### C. Cron Job Reference

#### Essential Jobs
```bash
# Trigger processing (every minute)
* * * * * php trigger_checker.php

# Analytics (daily at 2 AM)
0 2 * * * php cron_update_analytics.php

# Reports (weekly on Monday)
0 9 * * 1 php cron_update_schedule.php
```

---

## 📝 Additional Documentation

### Supporting Files
- **INSTALL.md**: Step-by-step installation
- **DEVELOPMENT.md**: Development environment setup
- **API.md**: Complete API reference
- **MIGRATION.md**: V1 to V2 migration guide
- **TROUBLESHOOTING.md**: Extended troubleshooting

### Version History
- v1.0: Initial release with basic FSM
- v1.5: Added scheduling module
- v2.0: Integrated analytics
- v2.5: Variable system implementation
- Current: v3.0 with full module support

---

*This documentation provides comprehensive understanding of the V1 Telegram Bot Management Platform, enabling smooth transition to V2 while maintaining feature parity and system reliability.*