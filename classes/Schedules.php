<?php
/*
Schedules.php
*/
 
class Schedules extends Base
{

    private $schedules;
    private $schedule_bookings; 
    private $schedule_slots;
    private $fsmStates;
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->schedules = $this->getFromConfig('tables.schedules');
		$this->schedule_bookings = $this->getFromConfig('tables.schedule_bookings');
		$this->schedule_slots = $this->getFromConfig('tables.schedule_slots');
        $this->fsmStates = $this->getFromConfig('tables.fsm_states'); 
		 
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
     * Syncs destinations field from scenario block params_json to schedules table.
     * Called on scenario publish and bot link/unlink.
     * Reads $.destinations from params_json of schedule module blocks
     * and writes it to schedules.destinations.
     *
     * @param int $id_scenario
     */
    public function syncDestinations(int $id_scenario): void
    {
        // JOIN on next_module_id = s.id links the fsm block to its schedule row.
        // Double NULLIF normalises both JSON null ('null') and empty string ('')
        // to SQL NULL — ensures ?: fallback in ScheduleReporter works correctly.
        $this->objDatabase->Query(
            'UPDATE ' . $this->schedules . ' s
            JOIN ' . $this->fsmStates . ' fs ON fs.next_module_id = s.id
            SET s.destinations = NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.destinations\')), \'null\'), \'\')
            WHERE fs.id_scenario = :id_scenario
            AND fs.module_key = :module_key',
            [':id_scenario' => $id_scenario, ':module_key' => 'schedule'],
            false, false
        );
    }
}