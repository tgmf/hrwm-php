<?php
/*
Schedules.php
*/
 
class Schedules extends Base
{

    private $schedules;
    private $schedule_bookings; 
    private $schedule_slots;
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->schedules = $this->getFromConfig('tables.schedules');
		$this->schedule_bookings = $this->getFromConfig('tables.schedule_bookings');
		$this->schedule_slots = $this->getFromConfig('tables.schedule_slots');
		 
    } 
	
     /**
     * [ИСПРАВЛЕННАЯ ВЕРСИЯ]
     * Обновляет основные настройки расписания (имя и json-настройки).
     * Добавлена проверка на пустое имя.
     *
     * @param int $scheduleId ID расписания для обновления.
     * @param int $id_user ID пользователя, владельца расписания.
     * @param array $settings Массив с настройками, содержащий ключ 'name'.
     * @param string $settings_json Настройки в формате JSON.
     */
    public function updateSchedules($scheduleId, $id_user, $settings, $settings_json)
    {	
        // >>> НАЧАЛО ИЗМЕНЕНИЯ <<<
        
        // 1. Безопасно извлекаем имя из настроек
        // trim() убирает пробелы в начале и в конце
        $scheduleName = isset($settings['name']) ? trim($settings['name']) : '';

        // 2. Если имя после очистки оказалось пустым, даем ему значение по умолчанию
        if (empty($scheduleName)) {
            $scheduleName = 'Расписание без названия';
        }

        // >>> КОНЕЦ ИЗМЕНЕНИЯ <<<

		$query = "
            UPDATE 
                {$this->schedules}
            SET 
                name = :name, 
                settings_json = :settings 
            WHERE 
                id = :id AND id_user = :id_user 
		";
		
		$params = [
            'name' => $scheduleName, // Используем безопасную переменную
            'settings' => $settings_json, 
            'id' => $scheduleId,
            'id_user' => $id_user
        ];
         
		$this->objDatabase->Query($query, $params, 0, 0);
	}

    /**
     * Получает все расписания, привязанные к конкретному сценарию.
     * Используется в конструкторе сценариев для построения списка выбора.
     *
     * @param int $id_scenario ID сценария, для которого ищем расписания.
     * @return array Массив расписаний или пустой массив.
     */
    public function getSchedulesForScenario($id_scenario)
    {
        if (empty($id_scenario)) {
            return [];
        }

        $query = "
            SELECT
                id,
                name
            FROM
                {$this->schedules}
            WHERE
                id_scenario = :id_scenario
            ORDER BY
                name ASC
        ";

        $params = [':id_scenario' => (int)$id_scenario];
        
        return $this->objDatabase->Query($query, $params, 1, 1);
    }


    /** Whether the schedule belongs to the user: slots have no owner of their own */
    public function scheduleBelongsToUser($id_user, $id_schedule): bool
    {
        return !empty($this->objDatabase->Query(
            "SELECT id FROM {$this->schedules} WHERE id = :id AND id_user = :id_user",
            ['id' => (int)$id_schedule, 'id_user' => (int)$id_user],
            0, 1
        ));
    }

    public function getSchedulesForUser($id_user)
    {
        if (empty($id_user)) {
                return [];
        }

            $query = "
                SELECT
                    id,
                    name
                FROM
                    {$this->schedules}
                WHERE
                    id_user = :id_user
                ORDER BY
                    id ASC
            ";

        $params = [':id_user' => (int)$id_user];
            
        return $this->objDatabase->Query($query, $params, 1, 1);
    }

    /**
     * Removes a dead report destination (any thread of the chat) from the destinations setting of every
     * schedule of the scenario. {placeholders} are left alone; an emptied setting becomes NULL, so the
     * scenario-wide default applies again (see ScheduleReporter::composeTargets).
     *
     * @param int        $id_scenario
     * @param string|int $chat_id
     */
    public function removeDestinationChat(int $id_scenario, $chat_id): void
    {
        $rows = $this->objDatabase->Query(
            'SELECT id, destinations FROM ' . $this->schedules . ' WHERE id_scenario = :id_scenario AND destinations IS NOT NULL',
            [':id_scenario' => $id_scenario], true, true
        );

        foreach ((array)$rows as $row) {
            $clean = ReportingHelper::removeChat($row['destinations'], $chat_id);
            if ($clean === $row['destinations']) {
                continue;
            }
            $this->objDatabase->Query(
                'UPDATE ' . $this->schedules . ' SET destinations = :destinations WHERE id = :id',
                [':destinations' => $clean !== '' ? $clean : null, ':id' => $row['id']], false, false
            );
        }
    }
}