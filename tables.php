<?php

/*
*	Файл с таблицами проекта 
*	Автоматически сгенерировано: 2025-06-20 14:48:00
*/

$tables = [

    'bots' => [
        'id_bot' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id бота на сайте\'',
        'status' => 'varchar(100) DEFAULT NULL COMMENT \'статус подключения (Создан, Подключен, Отключен,Ошибка)\'',
        'id_user' => 'int(10) DEFAULT NULL COMMENT \'id пользователя на сайте\'',
        'bot_name_user' => 'text COMMENT \'имя бота на сайте\'',
        'bot_discription' => 'text COMMENT \'описание бота на сайте\'',
        'bot_name_tg' => 'text COMMENT \'имя бота в ТГ\'',
        'token' => 'varchar(100) DEFAULT NULL COMMENT \'токен\'',
        'status_delete' => 'int(1) DEFAULT NULL COMMENT \'статус удаления бота (если 1, то бот отключается и перемещается в корзину)\'',
        'date_time_created' => 'datetime NOT NULL COMMENT \'дата и время создания\'',
        'comment' => 'text COMMENT \'комментарий к боту\'',
        'fsm_table' => 'text COMMENT \'FSM ТАБЛИЦА ДЛЯ БОТА\'',
        'webhook_link' => 'text COMMENT \'ссылка на вебхук \'',
        'webhook_Info' => 'text COMMENT \'информация о вебхуке \'',
        'bot_info' => 'text COMMENT \'информация о боте \'',
    ],

    'fsm_states' => [
        'id_state' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id строки в бд\'',
        'id_scenario' => 'int(10) DEFAULT NULL COMMENT \'ID сценария (воронки), чтобы разные сценарии не пересекались\'',
        'state_key' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'уникальный ключ шага\'',
        'message_text' => 'text COLLATE utf8mb4_unicode_ci',
        'keyboard_json' => 'text COLLATE utf8mb4_unicode_ci',
        'next_state' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'ключ следующего шага\'',
        'module_key' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'это ключ, который твой FSM-обработчик поймёт: нужно подключить scheduleModule.php и передать ему управление\'',
        'next_module_key' => 'mediumtext COLLATE utf8mb4_unicode_ci',
        'next_module_id' => 'int(10) DEFAULT NULL COMMENT \'id модуля в его таблице чтобы его найти\'',
        'previous_state' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'предыдущий шаг\'',
        'method' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'название метода для отправки сообщения\'',
        'type_text' => 'text COLLATE utf8mb4_unicode_ci',
        'conditions_json' => 'text COLLATE utf8mb4_unicode_ci COMMENT \'массив conditions из блока-маршрутизатора\'',
    ],

    'fsm_subscribers' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'chat_id' => 'text COMMENT \'id пользователя в ТГ\'',
        'id_bot' => 'int(10) DEFAULT NULL COMMENT \'id бота на сайте \'',
        'id_scenario' => 'int(10) DEFAULT NULL COMMENT \'id сценария\'',
        'current_state' => 'text COMMENT \'текущее состояние пользователя в сценарии\'',
        'module_key' => 'text',
        'module_id' => 'text',
        'date_last_visit' => 'datetime DEFAULT NULL COMMENT \'дата и время последнего визита\'',
    ],

    'scenarios' => [
        'id_scenario' => 'int(11) NOT NULL AUTO_INCREMENT COMMENT \'id сценария\'',
        'id_user' => 'int(10) NOT NULL COMMENT \'автор\'',
        'id_bot' => 'text COMMENT \'id бота\'',
        'date_time_created' => 'datetime DEFAULT NULL COMMENT \'дата и время создания\'',
        'status' => 'text COMMENT \'статус Active\'',
        'name' => 'text COMMENT \'название сценария\'',
        'comment' => 'text COMMENT \'комментарий\'',
        'choice_status' => 'text',
        'json_scenario' => 'text CHARACTER SET utf8mb4',
    ],

    'schedules' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
    ],

    'subscribers' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT COMMENT \'id строки в бд\'',
        'id_user' => 'text COMMENT \'id пользователя на сайте\'',
        'id_bot' => 'text COMMENT \'id бота на сайте \'',
        'chat_id' => 'text COMMENT \'id пользователя в телеграмм\'',
        'first_name' => 'text COMMENT \'имя пользователя в ТГ\'',
        'last_name' => 'text COMMENT \'Фамилия пользователя в ТГ\'',
        'user_name' => 'text COMMENT \'ник пользователя в ТГ\'',
        'date_time_created' => 'datetime DEFAULT NULL',
        'phone' => 'text',
        'age' => 'int(10) DEFAULT NULL',
        'sex' => 'text',
        'status' => 'text',
        'reiting' => 'int(10) DEFAULT NULL',
        'count_starts_bot' => 'int(10) DEFAULT NULL',
        'rights' => 'text',
        'date_last_visit' => 'datetime DEFAULT NULL',
        'id_segment' => 'text',
        'filt_status' => 'text COMMENT \'статус фильтрации (Active значит отфильтровать и показать))\'',
    ],

    'toasts' => [
        'id_toast' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id строки в бд\'',
        'id_user' => 'int(10) DEFAULT NULL COMMENT \'idпользователя\'',
        'date_time_toast' => 'datetime DEFAULT NULL COMMENT \'дата и время \'',
        'toast' => 'text COMMENT \'текст сообщения\'',
        'type_toast' => 'varchar(100) DEFAULT NULL COMMENT \'тип (предупреждение, объявление и т.п.)\'',
        'status' => 'int(1) DEFAULT NULL COMMENT \'статус показано или не показано\'',
    ],

    'users' => [
        'id_user' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id пользователя на сайте \'',
        'login' => 'varchar(64) DEFAULT NULL COMMENT \'логин на сайте\'',
        'password' => 'varchar(64) DEFAULT NULL COMMENT \'пароль на сайте\'',
        'ip' => 'text COMMENT \'ip адрес пользователя\'',
        'rights' => 'varchar(100) DEFAULT NULL COMMENT \'права (роль пользователя)\'',
        'id_user_tg' => 'text COMMENT \'id пользователя в телеграмм\'',
    ],

    'users_blocked_ip' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
        'ip' => 'text',
        'status' => 'varchar(100) DEFAULT NULL',
        'date_time_blocked' => 'datetime DEFAULT NULL',
        'minutes' => 'int(10) DEFAULT NULL',
        'status_view' => 'varchar(100) DEFAULT NULL',
    ],

    'users_profiles' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
        'id_user' => 'int(10) DEFAULT NULL COMMENT \'id пользователя на сайте\'',
        'first_name_user' => 'text COMMENT \'имя клиента\'',
        'last_name_user' => 'text COMMENT \'фамилия клиента\'',
        'company_name_user' => 'text COMMENT \'название компании клиента	\'',
        'email' => 'text COMMENT \'email\'',
        'phone' => 'text COMMENT \'phone\'',
        'company_field_of_activity' => 'text COMMENT \'сфера деятельности компании\'',
    ],

    'users_try_log' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
        'ip' => 'varchar(100) DEFAULT NULL',
        'date_time_try_login' => 'datetime DEFAULT NULL',
        'login' => 'varchar(100) DEFAULT NULL',
        'password' => 'varchar(100) DEFAULT NULL',
    ],

    'users_try_login' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
        'ip' => 'varchar(100) DEFAULT NULL',
        'date_time_try_login' => 'datetime DEFAULT NULL',
        'type_error' => 'varchar(100) DEFAULT NULL',
    ]

];
