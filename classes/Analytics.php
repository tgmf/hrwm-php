<?php
/*
	Analytics.php
	
	Аналитика по воронке взаимодействия пользователя с ботом:
	от первого запуска до бронирования собеседования.
	
	ИТОГОВЫЕ ПОКАЗАТЕЛИ ДЛЯ РАСЧЕТА:
	1. Количество подписчиков (уникальных пользователей, запустивших бота).
	2. Количество пользователей, начавших проходить анкету.
	3. Итоговое количество пользователей с активной бронью на собеседование.
	4. Количество пользователей, отменивших бронь хотя бы раз.
*/
 
class Analytics extends Base
{ 
	// --- Свойства для хранения названий таблиц ---
	protected $bots;
	protected $subscribers;
	protected $scenarios;
	protected $fsm_history;
	protected $schedules;
	protected $schedule_slots;
	protected $schedule_bookings;
	protected $user_schedule_stats;
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// Определяем таблицы из конфига для удобства использования
		// Убедитесь, что все эти ключи существуют в вашем файле конфигурации!
		$this->users = $this->getFromConfig('tables.users'); 
		$this->bots = $this->getFromConfig('tables.bots'); 
		$this->subscribers = $this->getFromConfig('tables.subscribers'); 
		$this->scenarios = $this->getFromConfig('tables.scenarios');
		$this->fsm_history = $this->getFromConfig('tables.fsm_states_history');
		$this->schedules = $this->getFromConfig('tables.schedules');
		$this->schedule_slots = $this->getFromConfig('tables.schedule_slots');
		$this->schedule_bookings = $this->getFromConfig('tables.schedule_bookings');
		$this->user_schedule_stats = $this->getFromConfig('tables.user_schedule_stats');
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLAnalytics = $this->getFromConfig('redirects.analytics_controller_redirect_url');  
		 
    } 


		// обновить параметры фильтрации анкет в аналитике 
	public function setFiltParam(
		$id_user,
		$id_bot,	// выбраннный владельцем бот  
		$statusFiltAncets		// Done Failed
	)
	{ 
		if (empty($id_bot) || empty($statusFiltAncets)) {
			return false;
		}
		
		//echo 'users: '.$this->users.'<br>'; 
				 
		
		// соберем массив Json для хранения дданных в массиве 
		$filt_param = [  
					'id_bot' => $id_bot,
					'statusFiltAncets' => $statusFiltAncets
				];
				
				
				
		// Json
		$filt_param_json = json_encode($filt_param);		
		
		//print_r($filt_param_json);
			
		// Считаем именно уникальные chat_id, чтобы избежать дублей, если пользователь перезапускал бота
		$query = "
			UPDATE 
				{$this->users}  
			SET 
				filt_param = :filt_param
			WHERE 
				id_user = :id_user
		";
		
		$params = [ 
			'filt_param' => $filt_param_json,
			'id_user' => $id_user
		];
					 
		$this->objDatabase->Query($query, $params, 0, 0);	
		
	}	



	/**
	 * 1. Получить количество уникальных подписчиков бота.
	 * Считает уникальных пользователей, которые когда-либо запускали бота.
	 *
	 * @param int $id_user ID владельца бота.
	 * @param int $id_bot ID бота.
	 * @return int|bool Количество подписчиков или 0. Возвращает false при ошибке входных данных.
	 */
	public function getSubscribersCount($id_user, $id_bot)
	{ 
		if (empty($id_user) || empty($id_bot)) {
			return false;
		}
			
		// Считаем именно уникальные chat_id, чтобы избежать дублей, если пользователь перезапускал бота
		$query = "
			SELECT COUNT(DISTINCT chat_id) as total
			FROM {$this->subscribers}  
			WHERE 
				id_bot = :id_bot 
			AND 
				id_user = :id_user
		";
		
		$params = [ 
			'id_user' => $id_user,
			'id_bot' => $id_bot
		];
					 
		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0; 
	}	

	/**
	 * 2. Получить количество пользователей, начавших анкету.
	 * Считает уникальных пользователей, у которых есть хотя бы один ответ в истории сценария.
	 *
	 * @param int $id_bot ID бота.
	 * @param int $id_scenario ID сценария, по которому ведется аналитика.
	 * @return int|bool Количество пользователей или 0. Возвращает false при ошибке входных данных.
	 */
	public function getQuestionnaireStartersCount($id_bot, $id_scenario)
	{
		if (empty($id_bot) || empty($id_scenario)) {
			return false;
		}

		$query = "
			SELECT COUNT(DISTINCT chat_id) as total
			FROM {$this->fsm_history}
			WHERE 
				id_bot = :id_bot
			AND 
				id_scenario = :id_scenario
		";

		$params = [
			'id_bot' => $id_bot,
			'id_scenario' => $id_scenario
		];

		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0; 
	}

	/**
	 * 3. Получить итоговое количество записанных на собеседование.
	 * Считает уникальных пользователей с активной бронью, связанной с конкретным ботом.
	 *
	 * @param int $id_bot ID бота.
	 * @return int|bool Количество активных броней или 0. Возвращает false при ошибке входных данных.
	 */
	public function getActiveBookingsCount($id_bot)
	{
		if (empty($id_bot)) {
			return false;
		}

		// Сложный запрос, который связывает брони с ботом через несколько таблиц
		$query = "
			SELECT COUNT(DISTINCT b.chat_id) as total
			FROM {$this->schedule_bookings} as b
			JOIN {$this->schedule_slots} as sl ON b.id_slot = sl.id
			JOIN {$this->schedules} as s ON sl.id_schedule = s.id
			JOIN {$this->scenarios} as sc ON s.id_scenario = sc.id_scenario
			WHERE sc.id_bot = :id_bot AND b.status = 'active'
		";

		$params = [
			'id_bot' => $id_bot
		];

		$res = $this->objDatabase->Query($query, $params, 1, 1);

		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0;
	}

	/**
	 * 4. Получить количество пользователей, отменивших бронь.
	 * Считает уникальных пользователей, которые отменили бронь хотя бы 1 раз.
	 *
	 * @param int $id_bot ID бота.
	 * @return int|bool Количество пользователей или 0. Возвращает false при ошибке входных данных.
	 */
	public function getCancellationUsersCount($id_bot)
	{
		if (empty($id_bot)) {
			return false;
		}

		$query = "
			SELECT COUNT(DISTINCT chat_id) as total
			FROM {$this->user_schedule_stats}
			WHERE 
				id_bot = :id_bot
			AND 
				cancellation_count > 0
		";

		$params = [
			'id_bot' => $id_bot
		];

		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0; 
	}
	
	
	/**
	 * 5. Получить количество забаненных подписчиков.
	 * Считает уникальных пользователей, у которых стоит флаг is_banned = 1.
	 *
	 * @param int $id_user ID владельца бота.
	 * @param int $id_bot ID бота.
	 * @return int|bool Количество забаненных или 0. Возвращает false при ошибке входных данных.
	 */
	public function getBannedUsersCount($id_user, $id_bot)
	{ 
		if (empty($id_user) || empty($id_bot)) {
			return false;
		}
			
		$query = "
			SELECT COUNT(DISTINCT chat_id) as total
			FROM {$this->subscribers}  
			WHERE 
				id_bot = :id_bot 
			AND 
				id_user = :id_user
			AND
				is_banned = 1
		";
		
		$params = [ 
			'id_user' => $id_user,
			'id_bot' => $id_bot
		];
					 
		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0; 
	}	
	
	
	/**
	 * Получить количество пользователей, переносивших собеседование.
	 * Считает уникальных пользователей, у которых reschedule_count > 0.
	 *
	 * @param int $id_bot ID бота, для которого ведется подсчет.
	 * @return int|bool Количество пользователей или 0. Возвращает false при ошибке входных данных.
	 */
	public function getRescheduleUsersCount($id_bot)
	{
		if (empty($id_bot)) {
			return false;
		}

		// Запрос нацелен на поле reschedule_count в таблице статистики
		$query = "
			SELECT COUNT(DISTINCT chat_id) as total
			FROM {$this->user_schedule_stats}
			WHERE 
				id_bot = :id_bot
			AND 
				reschedule_count > 0
		";

		$params = [
			'id_bot' => $id_bot
		];

		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		if (!empty($res) && isset($res[0]['total'])) {  
			return (int)$res[0]['total'];				
		}
		
		return 0; 
	}	
	
	
	/*
		получить все анкеты по id боту по сценарию и по id_user  id_scenario
	
	*/

function getAllAnketsByIdBot(
        $id_user
)
{
    // echo 'fsm_history '.$this->fsm_history.'<br>';
    // echo 'id_user '.$id_user.'<br>';
    // echo 'id_bot '.$id_bot.'<br>';
    // echo 'id_scenario '.$id_scenario.'<br>';
    
    if (empty($id_user)) {
        return false;
    }

	// получаем параметры фильтрации     $filt_param

		$query = "
			SELECT 
				*
			FROM 
				{$this->users}
			WHERE 
				id_user = :id_user
		";

		$params = [
			'id_user' => $id_user
		];

		$res = $this->objDatabase->Query($query, $params, 1, 1);

        if (empty($res[0]['filt_param'])) {
            return false;
        }

		// {"id_bot":"114","statusFiltAncets":"Failed"}
		$filt_param_json	 = $res[0]['filt_param'];
		
		$filt_param = json_decode($filt_param_json);
		
        if ($filt_param === null) {
            return false;
        }

		$id_bot = isset($filt_param->id_bot) ? $filt_param->id_bot : null;
		$statusFiltAncets = isset($filt_param->statusFiltAncets) ? $filt_param->statusFiltAncets : null;
		
		if (empty($id_bot) || empty($statusFiltAncets)) {  
			return false;				
		}
 
		//echo 'Селект статуса анкеты: '.$statusFiltAncets.'<br>';    
		//echo 'Bot: '.$id_bot.'<br>';  		

		/* 
			если статус $statusFiltAncets = Failed, то выбираем все анкеты у которых 
				есть ответ на вопрос о телефоне
				хотя бы 1 ответ в истории ответов имеет score < 0
		*/
		
		/* 
			если статус $statusFiltAncets = Done, то выбираем все анкеты у которых 				
				есть ответ на вопрос о телефоне
				все ответы в истории ответов имеет score >0
		*/
		
        $sql = null;

        if ($statusFiltAncets == 'Failed') {
            // Этот запрос быстрый и работает правильно
            $sql = "
                SELECT 
                    h.* 
                FROM 
                    {$this->fsm_history} h
                JOIN (
                    SELECT chat_id, MAX(date_time_created) AS max_date_for_chat FROM {$this->fsm_history} WHERE id_user = :id_user AND id_bot = :id_bot GROUP BY chat_id
                ) AS max_dates ON h.chat_id = max_dates.chat_id
                WHERE 
                    h.id_user = :id_user AND h.id_bot = :id_bot
                AND
                    h.chat_id IN (SELECT DISTINCT chat_id FROM {$this->fsm_history} WHERE id_user = :id_user AND id_bot = :id_bot AND text_info_block LIKE '%телефон%' AND text_answer IS NOT NULL AND text_answer != '')
                AND 
                    h.chat_id IN (SELECT DISTINCT chat_id FROM {$this->fsm_history} WHERE id_user = :id_user AND id_bot = :id_bot AND score < 0)
            ";
        }
        elseif ($statusFiltAncets == 'Done') {
            // БЫСТРАЯ ВЕРСИЯ ЗАПРОСА ДЛЯ "ПРОШЕЛ" С ИСПОЛЬЗОВАНИЕМ LEFT JOIN
            $sql = "
                SELECT 
                    h.* 
                FROM 
                    {$this->fsm_history} h
                
                JOIN (
                    SELECT chat_id, MAX(date_time_created) AS max_date_for_chat FROM {$this->fsm_history} WHERE id_user = :id_user AND id_bot = :id_bot GROUP BY chat_id
                ) AS max_dates ON h.chat_id = max_dates.chat_id

                LEFT JOIN (
                    SELECT DISTINCT chat_id
                    FROM {$this->fsm_history}
                    WHERE 
                        id_user = :id_user
                    AND  
                        id_bot = :id_bot
                    AND 
                        score < 0
                ) AS failed_chats ON h.chat_id = failed_chats.chat_id

                WHERE 
                    h.id_user = :id_user
                AND 
                    h.id_bot = :id_bot
                AND
                    h.chat_id IN (SELECT DISTINCT chat_id FROM {$this->fsm_history} WHERE id_user = :id_user AND id_bot = :id_bot AND text_info_block LIKE '%телефон%' AND text_answer IS NOT NULL AND text_answer != '')
                AND 
                    failed_chats.chat_id IS NULL 
            ";
        }

        if ($sql) {
            $sql .= " ORDER BY max_dates.max_date_for_chat DESC, h.chat_id, h.date_time_created ASC";
            $params = ['id_user' => $id_user, 'id_bot' => $id_bot];
            $res_ankets = $this->objDatabase->Query($sql, $params, 1, 1);
            if (!empty($res_ankets)) {
                return $res_ankets;
            }
        }

        return false;

/* 
    // Запрос выбирает все поля для пользователей, у которых есть ответ на вопрос о телефоне
    $query = "
        SELECT 
            h.* 
        FROM 
            {$this->fsm_history} h
        
        -- Соединяем таблицу саму с собой через подзапрос, чтобы найти дату последнего ответа для каждого пользователя
        JOIN (
            SELECT 
                chat_id, 
                MAX(date_time_created) AS max_date_for_chat
            FROM 
                {$this->fsm_history}
            WHERE
                id_user = :id_user
            AND  
                id_bot = :id_bot
            GROUP BY 
                chat_id
        ) AS max_dates ON h.chat_id = max_dates.chat_id

        WHERE 
            h.id_user = :id_user
        AND  
            h.id_bot = :id_bot
        AND
            -- Основное условие: chat_id должен быть в списке тех, кто оставил телефон
            h.chat_id IN (
                SELECT DISTINCT chat_id
                FROM {$this->fsm_history}
                WHERE 
                    id_user = :id_user
                AND  
                    id_bot = :id_bot
                -- Находим запись с вопросом о телефоне
                AND text_info_block LIKE '%телефон%'
                AND text_answer IS NOT NULL AND text_answer != ''
            )
        ORDER BY 
            -- 1. Сначала сортируем по максимальной дате группы (самые свежие анкеты вверху)
            max_dates.max_date_for_chat DESC,
            
            -- 2. Затем по ID чата, чтобы сгруппировать ответы одного пользователя
            h.chat_id,
            
            -- 3. Внутри группы пользователя сортируем ответы по времени их создания
            h.date_time_created ASC
    ";

    $params = [
        'id_user' => $id_user,
        'id_bot' => $id_bot
    ];

    $res = $this->objDatabase->Query($query, $params, 1, 1);	
    
    if ( !empty($res) ) {  
        return $res;				
    } */
            
}


/**
 * Считает количество уникальных анкет со статусом "Провален".
 * (есть телефон и хотя бы один ответ с score < 0)
 *
 * @param int $id_user
 * @param int $id_bot
 * @return int Количество анкет.
 */
public function countFailedAnkets($id_user, $id_bot)
{
    if (empty($id_user) || empty($id_bot)) {
        return 0;
    }

    // Запрос почти такой же, но считает COUNT(DISTINCT h.chat_id) и не требует сложной сортировки
    $sql = "
        SELECT 
            COUNT(DISTINCT h.chat_id) as total
        FROM 
            {$this->fsm_history} h
        WHERE 
            h.id_user = :id_user AND h.id_bot = :id_bot
        -- Условие 1: У пользователя должен быть телефон
        AND
            h.chat_id IN (
                SELECT DISTINCT chat_id 
                FROM {$this->fsm_history} 
                WHERE id_user = :id_user AND id_bot = :id_bot AND text_info_block LIKE '%телефон%' AND text_answer IS NOT NULL AND text_answer != ''
            )
        -- Условие 2: У пользователя должен быть хотя бы один ответ с score < 0
        AND 
            h.chat_id IN (
                SELECT DISTINCT chat_id 
                FROM {$this->fsm_history} 
                WHERE id_user = :id_user AND id_bot = :id_bot AND score < 0
            )
    ";

    $params = [
        'id_user' => $id_user,
        'id_bot' => $id_bot
    ];

    $res = $this->objDatabase->Query($sql, $params, 1, 1);

    if (!empty($res[0]['total'])) {
        return (int)$res[0]['total'];
    }

    return 0;
}

/**
 * Считает количество уникальных анкет со статусом "Пройден".
 * (есть телефон и НЕТ ни одного ответа с score < 0)
 *
 * @param int $id_user
 * @param int $id_bot
 * @return int Количество анкет.
 */
public function countDoneAnkets($id_user, $id_bot)
{
    if (empty($id_user) || empty($id_bot)) {
        return 0;
    }

    // Используем быструю версию с LEFT JOIN
    $sql = "
        SELECT 
            COUNT(DISTINCT h.chat_id) as total
        FROM 
            {$this->fsm_history} h
        
        -- Присоединяем список проваленных чатов
        LEFT JOIN (
            SELECT DISTINCT chat_id
            FROM {$this->fsm_history}
            WHERE id_user = :id_user AND id_bot = :id_bot AND score < 0
        ) AS failed_chats ON h.chat_id = failed_chats.chat_id

        WHERE 
            h.id_user = :id_user AND h.id_bot = :id_bot
        -- Условие 1: У пользователя должен быть телефон
        AND
            h.chat_id IN (
                SELECT DISTINCT chat_id 
                FROM {$this->fsm_history} 
                WHERE id_user = :id_user AND id_bot = :id_bot AND text_info_block LIKE '%телефон%' AND text_answer IS NOT NULL AND text_answer != ''
            )
        -- Условие 2: Берем только те, где НЕ нашлось соответствия в 
        AND 
            failed_chats.chat_id IS NULL 
    ";

    $params = [
        'id_user' => $id_user,
        'id_bot' => $id_bot
    ];

    $res = $this->objDatabase->Query($sql, $params, 1, 1);

    if (!empty($res[0]['total'])) {
        return (int)$res[0]['total'];
    }

    return 0;
}








	
	
}