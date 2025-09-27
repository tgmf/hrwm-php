<?php

/**
 * Configuration Template for HRWM PHP Telegram Bot Management System
 * 
 * Copy this file to config.php and fill in your actual values
 * 
 * IMPORTANT SECURITY NOTES:
 * - Never commit config.php to version control
 * - Keep your tokens and passwords secure
 * - Use environment-specific configurations for production
 * 
 * @version 1.0
 * @author HRWM Team
 */

return [

    // =====================================
    // DATABASE CONNECTION SETTINGS
    // =====================================
    'db' => [
        'host' => 'localhost',                  // Database server address
        'database' => 'your_database_name',     // Database name
        'user' => 'your_db_username',           // Database username
        'password' => 'your_db_password'        // Database password
    ],

    // =====================================
    // API TOKENS AND KEYS
    // =====================================
    'tokens' => [
        // Get your bot token from @BotFather on Telegram
        'BOT_TOKEN' => 'YOUR_TELEGRAM_BOT_TOKEN_HERE',
        
        // Get reCAPTCHA keys from https://www.google.com/recaptcha/admin
        'RecaphaSiteKey' => 'YOUR_RECAPTCHA_SITE_KEY_HERE',
        'RecaphaSecretKey' => 'YOUR_RECAPTCHA_SECRET_KEY_HERE'
    ],
	
    // =====================================
    // API URLS AND ENDPOINTS
    // =====================================
    'APIUrl' => [
        'APIUrlTG' => 'https://api.telegram.org/bot',           // Telegram Bot API URL (usually no need to change)
        'botIndex' => 'https://yourdomain.com/botIndex.php'     // Your webhook URL for Telegram bot
    ],

    // =====================================
    // DATABASE TABLE NAMES
    // =====================================
    'tables' => [
        // Core user management tables
        'users' => 'users',                                     // Website users table
        'subscribers' => 'subscribers',                         // Telegram bot subscribers table
        'users_profiles' => 'users_profiles',                   // User profile data table
        
        // Security and authentication tables
        'try_login' => 'users_try_login',                       // Failed login attempts tracking
        'blocked_ips' => 'users_blocked_ip',                    // Blocked IP addresses
        'try_log' => 'users_try_log',                          // Login attempt history
        
        // Bot management tables
        'bots' => 'bots',                                       // Bot configurations and connections
        'toasts' => 'toasts',                                   // User notification messages
        
        // Scenario management tables
        'scenarios' => 'scenarios',                             // Bot scenarios list
        'fsm_subscribers' => 'fsm_subscribers',                 // Subscriber states in FSM
        'fsm_states' => 'fsm_states',                          // FSM states and scenarios
        'fsm_states_history' => 'fsm_states_history',          // User interaction history
        
        // Test module tables
        'tests' => 'tests',                                     // Test configurations
        'test' => 'test',                                       // Test content and questions
        'test_history_answers' => 'test_history_answers',       // User test answers
        'test_history_try' => 'test_history_try',              // Test attempt history
        
        // Schedule module tables
        'schedules' => 'schedules',                             // Schedule configurations
        'schedule_bookings' => 'schedule_bookings',             // User bookings
        'schedule_slots' => 'schedule_slots',                   // Available time slots
        'user_schedule_stats' => 'user_schedule_stats'          // User scheduling statistics
    ],

    // =====================================
    // URL REDIRECTS FOR DIFFERENT SECTIONS
    // =====================================
    'redirects' => [
        // Authentication URLs
        'login_redirect_url' => 'https://yourdomain.com/login.php',
        'admin_redirect_url' => 'https://yourdomain.com/controllers/profile/profileController.php',
        'user_redirect_url'  => 'https://yourdomain.com/login.php',
        
        // Controller URLs
        'profile_controller_redirect_url' => 'https://yourdomain.com/controllers/profile/profileController.php',
        'users_controller_redirect_url' => 'https://yourdomain.com/controllers/user/userController.php',
        'bots_controller_redirect_url' => 'https://yourdomain.com/controllers/bots/botsController.php',
        'subscribers_controller_redirect_url' => 'https://yourdomain.com/controllers/subscribers/subscribersController.php',
        'scenarios_controller_redirect_url' => 'https://yourdomain.com/controllers/scenarios/scenariosController.php',
        'modules_controller_redirect_url' => 'https://yourdomain.com/modules/modulesController.php',
        
        // Module-specific URLs
        'tests_controller_redirect_url' => 'https://yourdomain.com/controllers/modules/tests/testsController.php',
        'test_controller_redirect_url' => 'https://yourdomain.com/controllers/modules/tests/testController.php',
        'schedules_controller_redirect_url' => 'https://yourdomain.com/controllers/modules/schedules/schedulesController.php',
        'analytics_controller_redirect_url' => 'https://yourdomain.com/controllers/analytics/analyticsController.php'
    ]
];

/**
 * SETUP INSTRUCTIONS:
 * 
 * 1. Copy this file to config.php:
 *    cp config.example.php config.php
 * 
 * 2. Create your MySQL database and update the 'db' section
 * 
 * 3. Create a Telegram bot:
 *    - Message @BotFather on Telegram
 *    - Use /newbot command
 *    - Copy the token to 'BOT_TOKEN'
 * 
 * 4. Set up reCAPTCHA (optional):
 *    - Visit https://www.google.com/recaptcha/admin
 *    - Add your domain
 *    - Copy site key and secret key
 * 
 * 5. Update all URLs with your actual domain
 * 
 * 6. Set up webhook for your bot:
 *    https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook?url=<YOUR_WEBHOOK_URL>
 * 
 * 7. Import database schema using tables.php or tables2.php
 * 
 * SECURITY CHECKLIST:
 * □ config.php is in .gitignore
 * □ Database password is strong
 * □ Bot token is kept secure
 * □ HTTPS is used for webhook URL
 * □ File permissions are properly set
 */