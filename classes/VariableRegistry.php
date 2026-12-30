<?php
// file: classes/VariableRegistry.php

class VariableRegistry extends Base
{
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
    } 

    /**
     * Возвращает полный словарь всех переменных, доступных в сценариях.
     * Структура:
     * 'group_name' => [
     *     '{variable_name}' => ['label' => 'Человеческое название', 'type' => 'number|string|any', 'source' => 'Источник данных']
     * ]
     * @return array
     */
    public static function getAvailableVariables()
    {
        return [
            // ==========================================================
            // Категория 1: Системные переменные
            // ==========================================================
            '{first_name}' => ['label' => 'Имя пользователя', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{last_name}'  => ['label' => 'Фамилия пользователя', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{username}'   => ['label' => 'Никнейм (@username)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{chat_id}'    => ['label' => 'ID пользователя в Telegram', 'type' => 'number', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            // is_date (registry only): the value is a date. A stored one is kept in UTC (Y-m-d H:i:s) and shown in the
            // bot's timezone (VariableManager::replaceVarsInText); {date}/{datetime} come from the clock and are never
            // stored. The editor's own guess for scenario settings is called may_be_date (scenarioController).
            '{last_visit}' => ['label' => 'Последний визит пользователя (дата и время)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{subscribed_days}' => ['label' => 'Сколько дней был подписан до отписки от бота (число)', 'type' => 'number', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{subscribed_seconds}' => ['label' => 'Сколько секунд был подписан до отписки от бота (число)', 'type' => 'number', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{previous_state}' => ['label' => 'ID предыдущего блока (откуда пришёл пользователь)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{current_state}' => ['label' => 'ID текущего блока', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{start_param}' => ['label' => 'Параметр ссылки ?start=… (хранится в теге default)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{command}' => ['label' => 'Последняя команда сценария, без / (хранится в теге default)', 'type' => 'string', 'source' => 'Вход по команде', 'count' => 1, 'group' => 'Системные переменные'],

            '{administrators}'      => ['label' => 'ID чатов с правом администратора', 'type' => 'string', 'source' => 'Сценарий', 'count' => 1, 'group' => 'Системные переменные'],
            '{destinations}' => ['label' => 'ID групп и чатов для уведомлений', 'type' => 'string', 'source' => 'Сценарий', 'count' => 1, 'group' => 'Системные переменные'],

            '{date}'     => ['label' => 'Текущая дата (формат по региону бота)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{datetime}' => ['label' => 'Текущая дата и время (формат по региону бота)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{time}'     => ['label' => 'Текущее время (чч:мм)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{weekday}'  => ['label' => 'Текущий день недели (Пн-Вс)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{timezone}' => ['label' => 'Часовой пояс бота', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{seconds}'  => ['label' => 'Текущее время в секундах (Unix timestamp)', 'type' => 'number', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            // ==========================================================
            // Категория 2: Переменные, генерируемые действиями
            // ==========================================================
            // От действия 'incrementAttemptCounter'
            '{attempt_count}' => ['label' => 'Номер текущей попытки', 'type' => 'number', 'source' => 'Начать попытку', 'count' => 1, 'group' => 'Переменные из действий'],
            
            // От действия 'calculateAndShowResults'
            '{total_score}' => ['label' => 'Итоговый балл', 'type' => 'number', 'source' => 'Посчитать результаты', 'count' => 1, 'group' => 'Переменные из действий'],
            '{results}' => ['label' => 'Текст вердикта', 'type' => 'string', 'source' => 'Посчитать результаты', 'count' => 1, 'group' => 'Переменные из действий'],
            
            // From 'applicationPassed' action
            '{application_passed}' => ['label' => 'Пользователь одобрен ботом', 'type' => 'bool', 'source' => 'Анкета пройдена', 'count' => 1, 'group' => 'Переменные из действий'],            
            
            // От действия 'generateAndShowQuestionnaire'
            '{questionnaire}' => ['label' => 'Полная анкета пользователя', 'type' => 'string', 'source' => 'Сформировать анкету', 'count' => 1, 'group' => 'Переменные из действий'],

            // Счётчики записи: хранятся под тегом блока «Расписание» (по умолчанию 0)
            '{booking_cancel_count}' => ['label' => 'Количество отмен', 'type' => 'number', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            '{booking_reschedule_count}' => ['label' => 'Количество переносов', 'type' => 'number', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            // От действия 'assessQuestionnaireWithAi'
            '{ai_assessment}' => ['label' => 'Полная оценка ИИ (форматированная)', 'type' => 'string', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            '{ai_overall_score}' => ['label' => 'ИИ: Общая оценка (число)', 'type' => 'number', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            '{ai_verdict}' => ['label' => 'ИИ: Вердикт', 'type' => 'string', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            '{ai_strengths}' => ['label' => 'ИИ: Сильные стороны', 'type' => 'string', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            '{ai_weaknesses}' => ['label' => 'ИИ: Слабые стороны', 'type' => 'string', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            '{ai_probability}' => ['label' => 'ИИ: Вероятность, что ответы сгенерированы ИИ (0-100%)', 'type' => 'number', 'source' => 'Оценить анкету с помощью ИИ', 'count' => 1, 'group' => 'Переменные из действий'],
            // ==========================================================
            // Категория 3: Переменные от модулей
            // ==========================================================
            // От модуля 'schedule': хранятся под тегом блока «Расписание» (BookingService), без записи - пустые / none
            '{booking_status}' => ['label' => 'Статус записи (active / none)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            // Даты записи (is_date) хранятся в UTC, сценарий видит время бота в формате {datetime}
            '{booking_start_at}' => ['label' => 'Начало слота (дата и время)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей', 'is_date' => true],
            '{booking_end_at}' => ['label' => 'Конец слота (дата и время)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей', 'is_date' => true],
            '{booking_created_at}' => ['label' => 'Когда создана запись (дата и время)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей', 'is_date' => true],
            // Производные: не хранятся, считаются из booking_start_at при чтении
            '{booking_date}' => [
                'label' => 'Дата записи (формат по региону бота)',
                'type' => 'string',
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей',
                'is_date' => true // не хранится: считается из booking_start_at (VariableManager::replaceVarsInText), формат как у {date}
            ],
            '{booking_time_formatted}' => [
                'label' => 'Дата и время записи (текст вида «20.10.2026 в 14:00»)',
                'type' => 'string',
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей'
                // не хранится: считается из booking_start_at (VariableManager::replaceVarsInText)
            ],
            // От действия 'checkScheduleSlots': хранится под тегами блоков «Расписание» выбранного расписания, пока действие не выполнялось - пусто.
// Такое же число пишется в booking_places_available_<ID расписания> (под теми же тегами и под default); эти имена в редактор
// добавляет scenarioController - по одной на расписание сценария, с названием расписания в подписи.
            '{booking_places_available}' => ['label' => 'Свободных мест в расписании (число)', 'type' => 'number', 'source' => 'Проверить свободные места', 'count' => 1, 'group' => 'Переменные из модулей'],
            // От пина 'Ошибка' модуля "Расписание"
            '{booking_error}' => ['label' => 'Код ошибки бронирования (exception / refetch_failed)', 'type' => 'string', 'source' => 'Модуль "Расписание" — пин "Ошибка"', 'count' => 1, 'group' => 'Переменные из модулей'],
		];
    }
}