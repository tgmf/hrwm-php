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
            '{last_visit}' => ['label' => 'Последний визит пользователя (дата и время)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{previous_state}' => ['label' => 'ID предыдущего блока (откуда пришёл пользователь)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{current_state}' => ['label' => 'ID текущего блока', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],

            '{administrators}'      => ['label' => 'ID чатов с правом администратора', 'type' => 'string', 'source' => 'Сценарий', 'count' => 1, 'group' => 'Системные переменные'],
            '{destinations}' => ['label' => 'ID групп и чатов для уведомлений', 'type' => 'string', 'source' => 'Сценарий', 'count' => 1, 'group' => 'Системные переменные'],

            '{date}'     => ['label' => 'Текущая дата (формат по региону бота)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{datetime}' => ['label' => 'Текущая дата и время (формат по региону бота)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные', 'is_date' => true],
            '{time}'     => ['label' => 'Текущее время (чч:мм)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{weekday}'  => ['label' => 'Текущий день недели (Пн-Вс)', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
            '{timezone}' => ['label' => 'Часовой пояс бота', 'type' => 'string', 'source' => 'Система', 'count' => 1, 'group' => 'Системные переменные'],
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
            '{cancellation_count}' => ['label' => 'Количество отмен', 'type' => 'number', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            '{reschedule_count}' => ['label' => 'Количество переносов', 'type' => 'number', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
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
            '{booking_date}' => [
                'label' => 'Дата записи (ГГГГ-ММ-ДД)',
                'type' => 'string', // Роутер будет сравнивать как строку
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей',
                'is_date' => true
            ],
            '{booking_datetime}' => ['label' => 'Дата и время записи (ГГГГ-ММ-ДД ЧЧ:ММ:СС, часовой пояс бота)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            '{booking_start_time}' => ['label' => 'Начало слота (UTC, для напоминаний)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            '{booking_end_time}' => ['label' => 'Конец слота (UTC, для напоминаний)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            '{booking_created_at}' => ['label' => 'Когда создана запись (UTC, для напоминаний)', 'type' => 'string', 'source' => 'Модуль Расписание', 'count' => 1, 'group' => 'Переменные из модулей'],
            // Форматированные для вывода в сообщениях пользователю (по региону бота)
            '{booking_time_formatted}' => [
                'label' => 'Дата и время записи (для вывода)',
                'type' => 'string',
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей'
            ],
            '{booking_time_start}' => [
                'label' => 'Время начала (ЧЧ:ММ)',
                'type' => 'string', // Роутер будет сравнивать как строку
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей'
            ],
            '{booking_time_end}' => [
                'label' => 'Время окончания (ЧЧ:ММ)',
                'type' => 'string',
                'source' => 'Модуль Расписание',
                'count' => 1,
                'group' => 'Переменные из модулей'
            ],
            // От пина 'Ошибка' модуля "Расписание"
            '{booking_error}' => ['label' => 'Код ошибки бронирования (exception / refetch_failed)', 'type' => 'string', 'source' => 'Модуль "Расписание" — пин "Ошибка"', 'count' => 1, 'group' => 'Переменные из модулей'],
		];
    }
}