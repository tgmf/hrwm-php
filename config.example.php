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

// =====================================
// TELEGRAM-FACING DOMAIN (no trailing slash)
// Only used where Telegram itself calls into your server (webhook) or fetches a
// file from it (media URL) - those need an absolute URL since Telegram can't resolve
// relative paths. Every other link/redirect in the app is relative on purpose, so it
// works no matter which domain is used to reach the site.
// =====================================
$telegramBaseDomain = 'https://yourdomain.com';

return [

    // Available as $config['telegramBaseDomain'] / $this->getFromConfig('telegramBaseDomain')
    'telegramBaseDomain' => $telegramBaseDomain,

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
        'botTokenEncryptionKey' => 'YOUR_64_CHAR_HEX_KEY_HERE',
        // HMAC key for the per-bot webhook secret (setWebhook secret_token, checked by botIndex.php).
        // Generate: php -r "echo bin2hex(random_bytes(32));"
        // Changing it invalidates every bot's webhook: re-run tmp/set_webhook_secrets.php right after.
        'webhookSecretKey' => 'YOUR_64_CHAR_HEX_KEY_HERE',
        // false: a request with a missing/wrong secret is only logged (WARNING) and processed.
        // true: it is rejected with HTTP 403. Turn on only after re-registering all bots and a clean log.
        'webhookSecretEnforce' => false,
        // Get reCAPTCHA keys from https://www.google.com/recaptcha/admin
        'RecaphaSiteKey' => 'YOUR_RECAPTCHA_SITE_KEY_HERE',
        'RecaphaSecretKey' => 'YOUR_RECAPTCHA_SECRET_KEY_HERE'
    ],
	
    // =====================================
    // API URLS AND ENDPOINTS
    // =====================================
    'APIUrl' => [
        'APIUrlTG' => 'https://api.telegram.org/bot',           // Telegram Bot API URL (usually no need to change)
        'botIndex' => $telegramBaseDomain . '/botIndex.php'     // Your webhook URL for Telegram bot
    ],

	// НАСТРОЙКИ МУЛЬТИМЕДИА
	'multimedia' => [
		'media_storage_path' => 'media/',        // Local storage path
		'media_storage_url' => $telegramBaseDomain . '/media/' // Public URL for media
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
        'scenario_tabs' => 'scenario_tabs',                     // User tabs that group scenarios on the scenarios page
        'fsm_subscribers' => 'fsm_subscribers',                 // Subscriber states in FSM
        'fsm_states' => 'fsm_states',                          // FSM states and scenarios
        'fsm_states_history' => 'fsm_states_history',          // User interaction history
        
        // Schedule module tables
        'schedules' => 'schedules',                             // Schedule configurations
        'schedule_bookings' => 'schedule_bookings',             // User bookings
        'schedule_slots' => 'schedule_slots',                   // Available time slots

        // Analytics module tables
        'analytics_templates' => 'analytics_templates',         // Analytics report templates
        'analytics_blocks_index' => 'analytics_blocks_index',   // Analytics blocks index

        // Public site blog tables
        'blog_posts' => 'blog_posts',                           // Blog posts
        'blog_tags' => 'blog_tags',                             // Blog tags
        'blog_post_tags' => 'blog_post_tags',                   // Blog post <-> tag links
        'blog_post_variants' => 'blog_post_variants',           // A/B variants of blog posts
        'site_content' => 'site_content',                           // Editable public site copy and settings
        'site_pages' => 'site_pages',                               // Landing pages of the public site (editor)
    ],

    // =====================================
    // PUBLIC SITE + BLOG
    // =====================================
    'site' => [
        'brand' => 'tgbottech',
        'langs' => ['ru', 'en'],
        'default_lang' => 'ru',              // served at root, others under /{lang}/
        'noindex' => true,                   // robots noindex,nofollow site-wide until real domain
        'cta' => [                           // all Telegram links, change here only
            'default' => 'https://t.me/mikail301',
            'hr' => 'https://t.me/mikail301',
            'partners' => 'https://t.me/mikail301',
            'integration' => 'https://t.me/mikail301',
        ],
        'blog_per_page' => 9,
        'blog_upload_dir' => 'uploads/blog/',
    ],

    // =====================================
    // URL REDIRECTS FOR DIFFERENT SECTIONS
    // =====================================
    // Relative on purpose - these are browser redirects/form actions, resolved against
    // whatever domain served the page.
    'redirects' => [
        // Authentication URLs
        'login_redirect_url' => '/login',
        'admin_redirect_url' => '/controllers/scenarios/scenariosController.php',
        'user_redirect_url'  => '/login',

        // Controller URLs
        'profile_controller_redirect_url' => '/controllers/profile/profileController.php',
        'users_controller_redirect_url' => '/controllers/user/userController.php',
        'bots_controller_redirect_url' => '/controllers/bots/botsController.php',
        'subscribers_controller_redirect_url' => '/controllers/subscribers/subscribersController.php',
        'scenarios_controller_redirect_url' => '/controllers/scenarios/scenariosController.php',
        'modules_controller_redirect_url' => '/modules/modulesController.php',

        // Module-specific URLs
        'schedules_controller_redirect_url' => '/controllers/modules/schedules/schedulesController.php',
        'analytics_controller_redirect_url' => '/controllers/modules/analytics/analyticsTemplatesController.php',
        'bulk_messages_controller_redirect_url' => '/controllers/modules/bulk_messages/bulkMessagesListController.php'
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
 * 7. Import database schema using tables.php
 * 
 * SECURITY CHECKLIST:
 * □ config.php is in .gitignore
 * □ Database password is strong
 * □ Bot tokens are kept secure
 * □ HTTPS is used for webhook URL
 * □ File permissions are properly set
 */
