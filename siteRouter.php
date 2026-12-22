<?php
header('Content-Type: text/html; charset=utf-8');
// siteRouter.php
// подключаем файл конфигурации  
$config = require_once 'config.php';
// подгружаем классы
require_once 'classes/requireClasses.php';

// Стартуем сессию через класс
$objSession->startSession();

// Проверка авторизации
if (!isset($_SESSION['login'])) {
    header('Location: /login');
    exit;
}


$id_user = $objAccess->accountId();
$login = $_SESSION['login'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

$objScenarios->getObjDatabase($objData);


// Если это POST-запрос — обрабатываем действия
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // save_profile сохранить настройки профиля 
    if (isset($_POST['save_profile'])) {
        $first_name_user = $_POST['first_name_user'];
        $last_name_user = $_POST['last_name_user'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $company_name_user = $_POST['company_name_user'];
        $company_field_of_activity = $_POST['company_field_of_activity'];

        // Подключаем обработчик сохранения профиля
        require_once 'processing/profile/profileProc.php';
        exit; // Выходим после обработки POST
    }

    // save_user_settings сохранить настройки пользователя 
    if (isset($_POST['save_user_settings'])) {
        $login = $_POST['login'];
        $password = $_POST['password'];
        $id_user_tg = $_POST['id_user_tg'];

        // Подключаем обработчик сохранения пользователя
        require_once 'processing/user/userProc.php';
        exit; // Выходим после обработки POST
    }

    // СОХРАНИТЬ НАСТРОЙКИ НА СТРАНИЦЕ С БОТАМИ 
    // create_bot создать бота 	
    if (isset($_POST['create_bot'])) {
        // для обработчика что нужно создать бот (проверка для if в обработчике, чтобы точно вызывал создать бота) 
        $create_bot = 1;

        $bot_name_tg = $_POST['bot_name_tg'];
        $token = $_POST['token'];
        $bot_name_user = $_POST['bot_name_user'];
        $bot_discription = $_POST['bot_discription'];

        // Подключаем обработчик создания бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }

    // delete_bot удалить бота 	
    if (isset($_POST['delete_bot'])) {
        // получаем скрытое поле в котором есть id_bot для удаления 
        $id_bot_delete = $_POST['delete_bot_hidden'];
        // получаем скрытое поле в котором есть bot_name_tg для удаления 
        $delete_bot_name_tg_hidden = $_POST['delete_bot_name_tg_hidden'];

        // Подключаем обработчик удалить бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }

    // restore_bot восстановить бот 
    if (isset($_POST['restore_bot'])) {
        // получаем скрытое поле в котором есть id_bot для восстановления
        $id_bot_restore = $_POST['restore_bot_hidden'];
        // получаем скрытое поле в котором есть bot_name_tg для восстановления 
        $restore_bot_name_tg_hidden = $_POST['restore_bot_name_tg_hidden'];

        // Подключаем обработчик восстановить бота
        require_once 'processing/bots/botsDeleteProc.php';
        exit; // Выходим после обработки POST
    }

    // play_bot ПОДКЛЮЧИТЬ бот 
    if (isset($_POST['play_bot'])) {
        // получаем скрытое поле в котором есть id_bot для подключения
        $id_bot_play = $_POST['play_bot_hidden'];
        // получаем скрытое поле в котором есть bot_name_tg для подключения 
        $play_bot_name_tg_hidden = $_POST['play_bot_name_tg_hidden'];
        // получаем инпут в котором есть token для отключения 
        $token = $_POST['token'];
        // получаем timezones_bot
        $timezones_bot = $_POST['timezones_bot'];
        // echo 'timezones_bot '.$timezones_bot.'<br>';
        // смена часового пояса бота с расписаниями/напоминаниями: fix | move
        $tz_change_mode = isset($_POST['tz_change_mode']) ? $_POST['tz_change_mode'] : '';

        // Подключаем обработчик подключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }

    // stop_bot ОТКЛЮЧИТЬ бот 
    if (isset($_POST['stop_bot'])) {
        // получаем скрытое поле в котором есть id_bot для отключения
        $id_bot_stop = $_POST['stop_bot_hidden'];
        // получаем скрытое поле в котором есть bot_name_tg для отключения 
        $stop_bot_name_tg_hidden = $_POST['stop_bot_name_tg_hidden'];

        // Подключаем обработчик отключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }

    // refresh_bot ОБНОВИТЬ бот 
    if (isset($_POST['refresh_bot'])) {
        // получаем скрытое поле в котором есть id_bot для отключения
        $id_bot_refresh = $_POST['refresh_bot_hidden'];
        // получаем скрытое поле в котором есть bot_name_tg для отключения 
        $refresh_bot_name_tg_hidden = $_POST['refresh_bot_name_tg_hidden'];

        // Подключаем обработчик отключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }

    $subscriber_actions = [
        'delete_history_tg_user',
        'lock_tg_user',
        'apply_filter',
        'clear_filter',
        'save_filter_as_group',
        'load_group',
        'delete_group',
        'send_bulk_messages',
        'apply_json_filter',
        'update_selections',
        'set_per_page'
    ];

    foreach ($subscriber_actions as $action) {
        if (isset($_POST[$action])) {
            require_once 'processing/subscribers/subscribersProc.php';
            exit;
        }
    }

    // create_scenario создать сценарий
    if (isset($_POST['create_scenario'])) {
        // вкладка, открытая на странице при создании ('' — без вкладки)
        $create_id_tab = (int)($_POST['id_tab'] ?? 0);
        // «Создать из»: '' — пустой, template — шаблон template_id, file/json — текст scenario_json
        $create_from = $_POST['create_from'] ?? '';
        $create_template_id = (int)($_POST['template_id'] ?? 0);
        $create_json = $_POST['scenario_json'] ?? '';
        // получаем  имя сценария scenario_name
        $scenario_name = $_POST['scenario_name'];
        // echo $scenario_name.'<br>';	 

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // connect_bot связать сценарий с ботом 
    if (isset($_POST['connect_bot'])) {
        //echo 'connect_bot<br>';	 
        // получаем  choice_bot
        $choice_bot = $_POST['choice_bot'];
        // получаем id сценариев для связки 
        $id_scenario = $_POST['id_scenario'];
        //echo 'choice_bot '.$choice_bot.'<br>';	
        //echo 'id_scenario '.$id_scenario.'<br>';

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // settings_scenario Настройки сценария
    if (isset($_POST['settings_scenario'])) {
        $marker_settings_scenario = 'settings_scenario';
        $id_scenario = $_POST['id_scenario'];
        $administrators = $_POST['administrators'] ?? '';
        $destinations = $_POST['destinations'] ?? '';
        $google_credentials = $_POST['google_credentials'];
        $google_location = $_POST['google_location'];
        $save_all_steps_to_history = isset($_POST['save_all_steps_to_history']) ? 1 : 0;
        $forward_user_messages = isset($_POST['forward_user_messages']) ? 1 : 0;
        $forward_user_messages_destinations = trim($_POST['forward_user_messages_destinations'] ?? '');

        if (isset($_POST['custom_var_keys']) && is_array($_POST['custom_var_keys'])) {
            $custom_scenario_keys = $_POST['custom_var_keys'];
            $custom_scenario_values = $_POST['custom_var_values'] ?? [];
            $custom_scenario_comments = $_POST['custom_var_comments'] ?? [];
            $custom_scenario_hide_from_list = $_POST['custom_var_hide_from_list'] ?? [];
        } else {
            $custom_scenario_keys = [];
            $custom_scenario_values = [];
            $custom_scenario_comments = [];
            $custom_scenario_hide_from_list = [];
        }

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // redact_info_scenario редактировать имя и комментарий сценария  
    if (isset($_POST['redact_info_scenario'])) {
        //echo 'redact_info_scenario<br>';	

        // получаем id сценария		
        $id_scenario = $_POST['id_scenario'];
        //echo 'id_scenario '.$id_scenario.'<br>';

        // получаем  scenario_name
        $scenario_name = $_POST['scenario_name'];
        //echo 'scenario_name '.$scenario_name.'<br>';

        // получаем  comment
        $comment = $_POST['comment'];
        //echo 'comment '.$comment.'<br>';

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // clone_scenario Клонировать сценарий
    if (isset($_POST['clone_scenario'])) {

        $marker = 'clone_scenario';
        // echo 'clone_scenario<br>';	
        $id_scenario = $_POST['id_scenario'];

        // echo 'id_scenario '.$id_scenario.'<br>'; 

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // delete_scenario удалить сценарий  
    if (isset($_POST['delete_scenario'])) {

        // получаем id сценария		
        $id_scenario = $_POST['id_scenario'];
        $marker = 'delete_scenario';

        // echo 'Удаление сценария еще не работает! <br>'; 
        // echo 'id_scenario '.$id_scenario.'<br>'; 

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }

    // ============================================================================
    // BULK MESSAGES MODULE ROUTES
    // ============================================================================

    // create_campaign создать рассылку
    if (isset($_POST['create_campaign'])) {
        require_once 'processing/bulk_messages/bulkMessagesProc.php';
        exit;
    }

    // update_campaign обновить рассылку
    if (isset($_POST['update_campaign'])) {
        require_once 'processing/bulk_messages/bulkMessagesProc.php';
        exit;
    }

    // ============================================================================
    // BLOG ADMIN ROUTES (Admin only, checked again in blogProc.php)
    // ============================================================================

    // save_post / delete_post / toggle_post_status, A/B variants: save_variant / toggle_variant / delete_variant
    if (isset($_POST['save_post']) || isset($_POST['delete_post']) || isset($_POST['toggle_post_status'])
        || isset($_POST['save_variant']) || isset($_POST['toggle_variant']) || isset($_POST['delete_variant'])) {
        require_once 'processing/blog/blogProc.php';
        exit;
    }

    // ============================================================================
    // PUBLIC SITE EDITOR ROUTES (Admin only, checked again in siteProc.php)
    // ============================================================================

    // save_site_content / reset_site_content / save_site_settings / save_site_page / delete_site_page / import_site_pages
    if (isset($_POST['save_site_content']) || isset($_POST['save_site_page']) || isset($_POST['delete_site_page']) || isset($_POST['import_site_pages']) || isset($_POST['reset_site_content']) || isset($_POST['save_site_settings'])) {
        require_once 'processing/site/siteProc.php';
        exit;
    }

    // Если действие неизвестное
    echo 'Неизвестное действие';
    exit;
}

// Если это GET-запрос — обрабатываем страницу
$page = $_GET['page'] ?? 'logout';
$id_scenario = $_GET['id_scenario'] ?? null;

switch ($page) {
    // basket_delete_bots контроллер страницы удаленных ботов (КОРЗИНА)
    case 'basket_delete_bots':
        header('Location: controllers/bots/botsDeleteController.php');
        break;

    // basket_delete_bots контроллер страницы удаленных ботов (КОРЗИНА)
    case 'work_bots':
        header('Location: controllers/bots/botsController.php');
        break;

    // botsController контроллер страницы настроек подключения ботов 
    case 'bots_connection':
        header('Location: controllers/bots/botsController.php');
        break;

    // profileController контроллер страницы настроек profile пользователя
    case 'profile':
        header('Location: controllers/profile/profileController.php');
        break;

    // userController 
    case 'user_settings':
        header('Location: controllers/user/userController.php');
        break;

    // scenariosController 
    case 'scenarios':
        header('Location: controllers/scenarios/scenariosController.php');
        break;
    
    // settings_scenario - redirect after saving scenario settings
    case 'settings_scenario':
        header('Location: controllers/scenarios/scenariosController.php');
        break;

    // helpController справка
    case 'help':
        header('Location: controllers/help/helpController.php');
        break;

    // logout 
    case 'logout':
        session_destroy();
        header('Location: processing/out.php');
        break;

    // subscribers	
    case 'subscribers':
        header('Location: controllers/subscribers/subscribersController.php');
        break;

    // analytics	
    case 'analytics':
        header('Location: controllers/modules/analytics/analyticsTemplatesController.php');
        break;

    // modules	
    case 'modules':
        header('Location: controllers/modules/modulesController.php');
        break;

    // schedules	
    case 'schedules':
        header('Location: controllers/modules/schedules/schedulesController.php');
        break;

    // redact_scenario	
    case 'redact_scenario':
        // получим id активного выбранного сценария 
        $_SESSION['id_scenario'] = $_GET['id_scenario'];
        // сохраним активно выбранный сценарий в таблице scenarios в поле choice_status
        $objScenarios->setActiveScenarioInScenarios(
            $id_scenario,
            $id_user
        );

        header('Location: controllers/scenarios/scenarioController.php');
        break;

    default:
        header('Location: 404.php');
        break;
}
exit;