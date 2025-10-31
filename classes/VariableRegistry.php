<?php
// file: classes/VariableRegistry.php

class VariableRegistry extends Base
{
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		// $this->tablebots = $this->getFromConfig('tables.bots'); 
		
		// определяем редирект на котроллер profile из конфига 
		// $this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');  
		 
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
        // ==========================================================
        // Категория 1: Системные переменные
        // TODO: move var def to cms+db
        // ==========================================================
        $system_variables = [
            '{first_name}' => ['label' => 'Имя пользователя', 'type' => 'string', 'source' => 'Система'],
            '{last_name}'  => ['label' => 'Фамилия пользователя', 'type' => 'string', 'source' => 'Система'],
            '{username}'   => ['label' => 'Никнейм (@username)', 'type' => 'string', 'source' => 'Система'],
            '{chat_id}'    => ['label' => 'ID пользователя в Telegram', 'type' => 'number', 'source' => 'Система'],

            '{chat_ids}'      => ['label' => 'ID чата для уведомлений (ЛС)', 'type' => 'string', 'source' => 'Сценарий'],
            '{group_chat_id}' => ['label' => 'ID группы для уведомлений', 'type' => 'string', 'source' => 'Сценарий']
			
        ];

        // ==========================================================
        // Категория 2: Переменные, генерируемые действиями
        // ==========================================================
        $action_variables = [
            // От действия 'saveUserAnswer'
            '{user_answer}' => ['label' => 'Последний ответ пользователя', 'type' => 'any', 'source' => 'Сохранить ответ'],
            
            // От действия 'incrementAttemptCounter'
            '{attempt_count}' => ['label' => 'Номер текущей попытки', 'type' => 'number', 'source' => 'Начать попытку'],
            
            // От действия 'calculateAndShowResults'
            '{total_score}' => ['label' => 'Итоговый балл', 'type' => 'number', 'source' => 'Посчитать результаты'],
            '{results}' => ['label' => 'Текст вердикта', 'type' => 'string', 'source' => 'Посчитать результаты'],
            
            // От действия 'generateAndShowQuestionnaire'
            '{questionnaire}' => ['label' => 'Полная анкета пользователя', 'type' => 'string', 'source' => 'Сформировать анкету'],

            // От действия 'injectUserCounters'
            '{cancellation_count}' => ['label' => 'Количество отмен', 'type' => 'number', 'source' => 'Проверить счетчики'],
            '{reschedule_count}' => ['label' => 'Количество переносов', 'type' => 'number', 'source' => 'Проверить счетчики'],

            // От действия 'assessQuestionnaireWithAi'
            '{ai_assessment}' => ['label' => 'Полная оценка ИИ (форматированная)', 'type' => 'string', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_overall_score}' => ['label' => 'ИИ: Общая оценка (число)', 'type' => 'number', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_verdict}' => ['label' => 'ИИ: Вердикт', 'type' => 'string', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_strengths}' => ['label' => 'ИИ: Сильные стороны', 'type' => 'string', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_weaknesses}' => ['label' => 'ИИ: Слабые стороны', 'type' => 'string', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_q1_score}' => ['label' => 'ИИ: Оценка вопроса 1', 'type' => 'number', 'source' => 'Действие: assessQuestionnaireWithAi'],
            '{ai_q1_comment}' => ['label' => 'ИИ: Комментарий к вопросу 1', 'type' => 'string', 'source' => 'Действие: assessQuestionnaireWithAi'],
        ];
		
        // ==========================================================
        // Категория 3: Переменные от модулей
        // ==========================================================
        $module_variables = [
            // От модуля 'schedule' (через действия injectBookingStatus или getBookingInfo)
            '{booking_status}' => ['label' => 'Статус записи', 'type' => 'string', 'source' => 'Модуль Расписание'],
            
            '{booking_time_formatted}' => [
                'label' => 'Дата и время записи (для вывода)', 
                'type' => 'string', 
                'source' => 'Модуль Расписание'
            ],
            
            // >>>>> НАЧАЛО НОВЫХ ПЕРЕМЕННЫХ <<<<<
            '{booking_date}' => [
                'label' => 'Дата записи (ГГГГ-ММ-ДД)', 
                'type' => 'string', // Роутер будет сравнивать как строку
                'source' => 'Модуль Расписание'
            ],
            '{booking_time_start}' => [
                'label' => 'Время начала (ЧЧ:ММ)', 
                'type' => 'string', // Роутер будет сравнивать как строку
                'source' => 'Модуль Расписание'
            ],
            '{booking_time_end}' => [
                'label' => 'Время окончания (ЧЧ:ММ)', 
                'type' => 'string', 
                'source' => 'Модуль Расписание'
            ],
            // >>>>> КОНЕЦ НОВЫХ ПЕРЕМЕННЫХ <<<<<
		];
		
        // Собираем финальный массив для передачи на фронтенд
        $variables = [
            'Системные переменные'   => $system_variables,
            'Переменные из действий' => $action_variables, 
            'Переменные из модулей'  => $module_variables
        ];

        return $variables;
    }
}