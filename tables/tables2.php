<?php

/*
*	Файл с таблицами проекта 
*	Автоматически сгенерировано: 2025-09-03 21:46:02
*/

$tables = [

    'bot_pinned_messages' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'group_chat_id' => 'varchar(100) NOT NULL',
        'message_type' => 'varchar(50) NOT NULL',
        'message_id' => 'int(11) NOT NULL',
        'last_updated' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ],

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
        'photo' => 'varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL',
        'actions_json' => 'text COLLATE utf8mb4_unicode_ci',
        'keyboard_json' => 'text COLLATE utf8mb4_unicode_ci',
        'next_state' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'ключ следующего шага\'',
        'module_key' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'это ключ, который твой FSM-обработчик поймёт: нужно подключить scheduleModule.php и передать ему управление\'',
        'next_module_key' => 'mediumtext COLLATE utf8mb4_unicode_ci',
        'next_module_id' => 'int(10) DEFAULT NULL COMMENT \'id модуля в его таблице чтобы его найти\'',
        'previous_state' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'предыдущий шаг\'',
        'method' => 'mediumtext COLLATE utf8mb4_unicode_ci COMMENT \'название метода для отправки сообщения\'',
        'type_text' => 'text COLLATE utf8mb4_unicode_ci',
        'conditions_json' => 'text COLLATE utf8mb4_unicode_ci COMMENT \'массив conditions из блока-маршрутизатора\'',
        'preaction' => 'text COLLATE utf8mb4_unicode_ci',
        'action' => 'text COLLATE utf8mb4_unicode_ci',
        'postaction' => 'text COLLATE utf8mb4_unicode_ci',
    ],

    'fsm_states_history' => [
        'id' => 'int(10) NOT NULL AUTO_INCREMENT',
        'id_user' => 'int(10) DEFAULT NULL COMMENT \'id пользователя на сайте\'',
        'id_bot' => 'int(10) DEFAULT NULL COMMENT \'id бота на сайте \'',
        'id_scenario' => 'int(10) DEFAULT NULL COMMENT \'id сценария\'',
        'module_key' => 'text COMMENT \'название модуля, например analytics\'',
        'module_id' => 'int(10) DEFAULT NULL COMMENT \'id этого модуля, например id_schedule из таблицы schedules\'',
        'chat_id' => 'text COMMENT \'id подписчика в ТГ\'',
        'type_text' => 'text COMMENT \'тип блока в модуле\'',
        'id_info_block' => 'int(10) DEFAULT NULL COMMENT \'id инфоблока из модуля\'',
        'state_key' => 'text COMMENT \'его порядковый номер в модуле\'',
        'text_info_block' => 'text CHARACTER SET utf8mb4 COMMENT \'тест вопроса например\'',
        'text_answer' => 'text CHARACTER SET utf8mb4 COMMENT \'текст ответа\'',
        'answer' => 'text COMMENT \'ответ подписчика колдата что он нажал\'',
        'score' => 'varchar(10) DEFAULT NULL',
        'date_time_created' => 'datetime NOT NULL COMMENT \'дата создания\'',
        'num_try' => 'int(10) DEFAULT NULL COMMENT \'номер попытки\'',
    ],

    'fsm_subscribers' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'chat_id' => 'text COMMENT \'id пользователя в ТГ\'',
        'id_scenario' => 'int(10) DEFAULT NULL COMMENT \'id сценария\'',
        'current_state' => 'text COMMENT \'текущее состояние пользователя в сценарии\'',
        'module_key' => 'text',
        'module_id' => 'text',
        'current_try' => 'int(11) DEFAULT NULL',
        'date_last_visit' => 'datetime DEFAULT NULL COMMENT \'дата и время последнего визита\'',
        'trigger_immunity_until' => 'datetime DEFAULT NULL',
        'last_bot_message_id' => 'int(11) DEFAULT NULL',
        'sent_relative_triggers' => 'text',
    ],

    'help_content' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'parent_id' => 'int(11) DEFAULT NULL',
        'title' => 'varchar(255) NOT NULL',
        'content' => 'mediumtext',
        'type' => 'enum(\'section\',\'article\') NOT NULL DEFAULT \'section\'',
        'sort_order' => 'int(11) DEFAULT \'0\'',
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
        'json_scenario' => 'mediumtext CHARACTER SET utf8mb4',
        'editing_token' => 'varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL',
    ],

    'schedule_bookings' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'id_slot' => 'int(11) NOT NULL',
        'chat_id' => 'bigint(20) NOT NULL COMMENT \'ID пользователя в Telegram\'',
        'booking_time' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'status' => 'enum(\'active\',\'cancelled_by_user\',\'cancelled_by_admin\') NOT NULL DEFAULT \'active\'',
        'user_info_json' => 'text COMMENT \'Дополнительная информация о пользователе на момент записи (first_name, username)\'',
    ],

    'schedule_slots' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'id_schedule' => 'int(11) NOT NULL',
        'slot_time_start' => 'datetime NOT NULL COMMENT \'Точное время начала слота, напр. 2024-07-15 10:00:00\'',
        'slot_time_end' => 'datetime NOT NULL COMMENT \'Точное время конца слота\'',
        'status' => 'enum(\'available\',\'booked\',\'cancelled\') NOT NULL DEFAULT \'available\' COMMENT \'Статус слота: доступен, занят, отменен\'',
        'max_bookings' => 'int(11) NOT NULL DEFAULT \'1\' COMMENT \'Сколько человек могут записаться на этот слот\'',
        'is_visible' => 'tinyint(1) NOT NULL DEFAULT \'1\' COMMENT \'Видимость слота (1 - виден, 0 - скрыт/заблокирован)\'',
        'current_bookings' => 'int(11) NOT NULL DEFAULT \'0\' COMMENT \'Текущее кол-во записей на слот\'',
    ],

    'schedules' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'id_user' => 'int(11) NOT NULL',
        'name' => 'varchar(255) NOT NULL COMMENT \'Название расписания, напр. Собеседования на Junior\'',
        'id_scenario' => 'int(10) DEFAULT NULL',
        'settings_json' => 'text COMMENT \'Все настройки генерации из админки в формате JSON\'',
        'created_at' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'booking_lead_time_minutes' => 'int(11) NOT NULL DEFAULT \'0\' COMMENT \'Запретить бронь менее чем за X минут\'',
        'booking_window_days' => 'int(11) NOT NULL DEFAULT \'90\' COMMENT \'Показывать слоты на Y дней вперед\'',
        'destinations' => 'bigint(20) DEFAULT NULL',
    ],

    'subscribers' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT COMMENT \'id строки в бд\'',
        'id_user' => 'text COMMENT \'id пользователя на сайте\'',
        'id_bot' => 'int(11) NOT NULL',
        'id_scenario' => 'int(11) DEFAULT NULL',
        'chat_id' => 'bigint(20) NOT NULL',
        'first_name' => 'text COMMENT \'имя пользователя в ТГ\'',
        'last_name' => 'text COMMENT \'Фамилия пользователя в ТГ\'',
        'user_name' => 'text COMMENT \'ник пользователя в ТГ\'',
        'custom_variables' => 'text',
        'is_banned' => 'tinyint(1) NOT NULL DEFAULT \'0\'',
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
        'cancellation_count' => 'int(11) NOT NULL DEFAULT \'0\'',
        'reschedule_count' => 'int(11) NOT NULL DEFAULT \'0\'',
    ],

    'toasts' => [
        'id_toast' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id строки в бд\'',
        'id_user' => 'int(10) DEFAULT NULL COMMENT \'idпользователя\'',
        'date_time_toast' => 'datetime DEFAULT NULL COMMENT \'дата и время \'',
        'toast' => 'text COMMENT \'текст сообщения\'',
        'type_toast' => 'varchar(100) DEFAULT NULL COMMENT \'тип (предупреждение, объявление и т.п.)\'',
        'status' => 'int(1) DEFAULT NULL COMMENT \'статус показано или не показано\'',
    ],

    'trigger_queue' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'chat_id' => 'bigint(20) NOT NULL',
        'id_bot' => 'int(11) NOT NULL',
        'id_scenario' => 'int(11) NOT NULL',
        'trigger_block_key' => 'varchar(255) NOT NULL',
        'base_datetime' => 'datetime NOT NULL',
        'status' => 'enum(\'pending\',\'processed\',\'cancelled\') NOT NULL DEFAULT \'pending\'',
        'processed_conditions' => 'text',
        'created_at' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ],

    'user_schedule_stats' => [
        'id' => 'int(11) NOT NULL AUTO_INCREMENT',
        'id_user' => 'int(11) NOT NULL',
        'id_bot' => 'int(11) NOT NULL',
        'chat_id' => 'bigint(20) NOT NULL',
        'id_schedule' => 'int(11) NOT NULL',
        'tag' => 'varchar(100) NOT NULL DEFAULT \'default\'',
        'cancellation_count' => 'int(11) NOT NULL DEFAULT \'0\'',
        'reschedule_count' => 'int(11) NOT NULL DEFAULT \'0\'',
        'last_updated' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ],

    'users' => [
        'id_user' => 'int(10) NOT NULL AUTO_INCREMENT COMMENT \'id пользователя на сайте \'',
        'login' => 'varchar(64) DEFAULT NULL COMMENT \'логин на сайте\'',
        'password' => 'varchar(64) DEFAULT NULL COMMENT \'пароль на сайте\'',
        'ip' => 'text COMMENT \'ip адрес пользователя\'',
        'rights' => 'varchar(100) DEFAULT NULL COMMENT \'права (роль пользователя)\'',
        'id_user_tg' => 'text COMMENT \'id пользователя в телеграмм\'',
        'filt_param' => 'text COMMENT \'МАССИВ JSON ДЛЯ ФИЛЬТРАЦИИ АНКЕТ В АНАЛИТИКЕ\'',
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
