<?
/*
Scenario.php

*/
 
class Scenario extends Base
{
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableScenarios = $this->getFromConfig('tables.scenarios'); 
		$this->fsmstates = $this->getFromConfig('tables.fsm_states'); 
		
		
		// определяем редирект на котроллер profile из конфига 
		// $this->URLscenarios = $this->getFromConfig('redirects.scenario_controller_redirect_url');  
		 
    } 



	// получаем доступ к объекту objBots класса Bots
	public function getObjBots(Bots $objBots)
	{
		// если объект класса Bots пуст
		if (!$objBots) 
		{
			// выводим ошибку 
			echo 'Объекту класса Scenarios передан пустой объект objBots класса Bots!';
		} 
		else 
		{
			// если нет, то определяем объект 
			//echo 'Передан объект Bots в Scenarios<br>'; // для отладки
			$this->objBots = $objBots;
		}
	}


// Класс Scenario, файл Scenario.php

/**
 * [НАДЕЖНАЯ ВЕРСИЯ БЕЗ ИЗМЕНЕНИЯ МЕТОДА QUERY]
 * Сохраняет JSON-структуру и возвращает результат операции.
 *
 * @param int $id_user
 * @param string $json_scenario
 * @param int $id_scenario
 * @return int Количество обновленных строк (1 в случае успеха, 0 в случае неудачи).
 */
function saveScenario($id_user, $json_scenario, $id_scenario)
{
    if (empty($id_user) || empty($id_scenario)) {
        return 0; // Возвращаем 0, если нет данных
    }
    
    try {
        // Получаем "чистый" объект PDO из вашего класса Data
        $pdo = $this->objDatabase->getPDO();

        $query = "
                    UPDATE 
                        {$this->tableScenarios}
                    SET  		 
                        json_scenario = :json_scenario
                    WHERE
                        id_user = :id_user  	
                    AND 
                        id_scenario = :id_scenario
                ";
                                        
        $params = 	[   
                        'json_scenario' => $json_scenario,
                        'id_scenario'   => $id_scenario,
                        'id_user'       => $id_user 
                    ];
        
        // Шаг 1: Готовим запрос
        $statement = $pdo->prepare($query);
        
        // Шаг 2: Выполняем запрос
        $statement->execute($params);
        
        // Шаг 3: Возвращаем количество затронутых строк.
        // Это самый надежный способ проверить, сработал ли UPDATE.
        return $statement->rowCount();

    } catch (PDOException $e) {
        // Если произойдет реальная ошибка базы данных, мы ее здесь поймаем
        // и можем залогировать.
        // error_log("Ошибка в saveScenario: " . $e->getMessage());
        return 0; // В случае ошибки возвращаем 0
    }
}


/**
 * [ФИНАЛЬНАЯ, РАБОЧАЯ ВЕРСИЯ]
 * Сохраняет ВСЕ типы блоков, включая Триггер.
 */
public function refreshScenarioInDB($DataScenario, $id_user)
{
    // --- 1. ПОДГОТОВКА И ОЧИСТКА (без изменений) ---
    if (empty($DataScenario[0]['id_scenario'])) { return; }
    $id_scenario = $DataScenario[0]['id_scenario'];
    $json_scenario = $DataScenario[0]['json_scenario'];
    $this->objDatabase->Query("DELETE FROM {$this->fsmstates} WHERE id_scenario = :id_scenario", array('id_scenario' => $id_scenario));
    $data = json_decode($json_scenario, true);
    if (empty($data['blocks']) || !is_array($data['blocks'])) { return; }
    $blocks_map = array();
    foreach ($data['blocks'] as $block) { $blocks_map[$block['id']] = $block; }
    $stateKeyToDbIdMap = array();

    // --- 2. ПЕРВЫЙ ПРОХОД: ВСТАВЛЯЕМ ВСЕ ШАГИ ---
    $query_insert = "
        INSERT INTO {$this->fsmstates}
        (id_scenario, state_key, message_text, photo, next_state, actions_json, type_text, conditions_json, module_key, next_module_id, block_tags)
        VALUES
        (:id_scenario, :state_key, :message_text, :photo, :next_state, :actions_json, :type_text, :conditions_json, :module_key, :next_module_id, :block_tags)";

    foreach ($data['blocks'] as $block) {
        
        $params = array(
            'id_scenario'     => $id_scenario,
            'state_key'       => $block['id'],
            'message_text'    => null,
            'photo'           => null,
            'next_state'      => null,
            'actions_json'    => null,
            'type_text'       => null,
            'conditions_json' => null,
            'module_key'      => null,
            'next_module_id'  => null,
            'block_tags'      => isset($block['block_tags']) && !empty($block['block_tags']) ? json_encode($block['block_tags'], JSON_UNESCAPED_UNICODE) : null
        );
        
        switch ($block['type']) {
            case 'router':
                $params['type_text'] = 'router';
                $params['next_state'] = isset($block['target_else']) ? $block['target_else'] : null;
                $params['conditions_json'] = isset($block['conditions']) ? json_encode($block['conditions'], JSON_UNESCAPED_UNICODE) : null;
                $actions_array_router = isset($block['actions']) && is_array($block['actions']) ? $block['actions'] : array();
    
                // Convert empty params arrays to objects before encoding
                foreach ($actions_array_router as &$action) {
                    if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                        $action['params'] = new stdClass(); // Will encode as {}
                    }
                }
                unset($action); // Break reference

                $params['actions_json'] = json_encode($actions_array_router, JSON_UNESCAPED_UNICODE);
                break;
            
            // !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
            // !!! ВОТ ГЛАВНОЕ ИСПРАВЛЕНИЕ: ДОБАВЛЕН БЛОК ДЛЯ ТРИГГЕРА !!!
            // !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
            case 'trigger':
                $params['type_text'] = 'trigger'; // Указываем правильный тип
                $params['next_state'] = isset($block['target_else']) ? $block['target_else'] : null; // Выход по умолчанию
                $params['conditions_json'] = isset($block['conditions']) ? json_encode($block['conditions'], JSON_UNESCAPED_UNICODE) : null; // Условия
                $actions_array_trigger = isset($block['actions']) && is_array($block['actions']) ? $block['actions'] : array();
                    
                // Convert empty params arrays to objects before encoding
                foreach ($actions_array_trigger as &$action) {
                    if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                        $action['params'] = new stdClass(); // Will encode as {}
                    }
                }
                unset($action); // Break reference
                
                $params['actions_json'] = json_encode($actions_array_trigger, JSON_UNESCAPED_UNICODE); // Действия
                break;
            
            case 'module':
                $params['type_text'] = 'module';
                if (isset($block['target'])) {
                   $params['next_state'] = $block['target'];
                }
                $params['module_key'] = isset($block['moduleType']) ? $block['moduleType'] : null;
                $params['next_module_id'] = isset($block['moduleId']) ? $block['moduleId'] : null;
                break;

            default: // 'scenario'
                $params['type_text'] = 'scenario';
                $params['message_text'] = isset($block['text']) ? $block['text'] : '';
                $params['photo'] = isset($block['photo']) && !empty($block['photo']) ? $block['photo'] : null;
                if (empty($block['buttons']) && isset($block['target'])) {
                   $params['next_state'] = $block['target'];
                }
                $actions_array = isset($block['actions']) && is_array($block['actions']) ? $block['actions'] : array();
                    
                // Convert empty params arrays to objects before encoding
                foreach ($actions_array as &$action) {
                    if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                        $action['params'] = new stdClass(); // Will encode as {}
                    }
                }
                unset($action); // Break reference

                $params['actions_json'] = json_encode($actions_array, JSON_UNESCAPED_UNICODE);
                break;
        }

        $this->objDatabase->Query($query_insert, $params, 0, 0);
        $newDbId = $this->objDatabase->getPDO()->lastInsertId();
        $stateKeyToDbIdMap[$block['id']] = $newDbId;
    }

    // --- 3. ВТОРОЙ ПРОХОД: ГЕНЕРИРУЕМ КЛАВИАТУРЫ (без изменений) ---
    foreach ($data['blocks'] as $block) {
        if (empty($block['buttons']) || !is_array($block['buttons']) || $block['type'] === 'router' || $block['type'] === 'trigger') { // Добавили проверку на триггер
            continue;
        }

        $inline_keyboard = array();
        $state_key_source = $block['id'];
        
        foreach ($block['buttons'] as $button_row_data) {
            $button_row = array();
            foreach ($button_row_data as $button_data) {
                
                $button_callback_data = isset($button_data['callback_data']) ? $button_data['callback_data'] : '';
                $event_part = "Sc:{$id_scenario}:{$state_key_source}:{$button_callback_data}";
                
                $points = isset($button_data['points']) ? (int)$button_data['points'] : 0;
                
                $db_id = isset($stateKeyToDbIdMap[$state_key_source]) ? $stateKeyToDbIdMap[$state_key_source] : 0;
                $params_part = http_build_query(array('b' => $db_id, 's' => $points));

                $navigation_part = ""; 
                $target_id = isset($button_data['target']) ? $button_data['target'] : null;
                
                if ($target_id !== null) {
                    $navigation_part = "Sc:{$id_scenario}:{$target_id}";
                }
                
                $final_callback_data = "{$event_part}|{$params_part}|{$navigation_part}";
                
                $clean_button = array(
                    "text" => isset($button_data['text']) ? $button_data['text'] : '',
                    "callback_data" => $final_callback_data
                );
                $button_row[] = $clean_button;
            }
            if (!empty($button_row)) {
                $inline_keyboard[] = $button_row;
            }
        }
        
        $keyboard_json = json_encode(array("inline_keyboard" => $inline_keyboard), JSON_UNESCAPED_UNICODE);
        
        $db_id_to_update = isset($stateKeyToDbIdMap[$state_key_source]) ? $stateKeyToDbIdMap[$state_key_source] : 0;
        if ($db_id_to_update) {
            $this->objDatabase->Query(
                "UPDATE {$this->fsmstates} SET keyboard_json = :keyboard_json WHERE id_state = :id_state",
                array(
                    'keyboard_json' => $keyboard_json,
                    'id_state' => $db_id_to_update
                )
            );
        }
    }
}


/**
 * [НОВАЯ ВЕРСИЯ] Сохраняет сценарий, используя новую структуру `actions_json`.
 *
 * @param array $DataScenario Массив с данными сценария.
 * @param int $id_user ID пользователя.
 */
/* public function refreshScenarioInDB($DataScenario, $id_user)
{
    // --- 1. ПОДГОТОВКА И ОЧИСТКА (без изменений) ---
    if (empty($DataScenario[0]['id_scenario'])) {
        return;
    }
    $id_scenario = $DataScenario[0]['id_scenario'];
    $json_scenario = $DataScenario[0]['json_scenario'];
    
    $this->objDatabase->Query(
        "DELETE FROM {$this->fsmstates} WHERE id_scenario = :id_scenario", 
        array('id_scenario' => $id_scenario)
    );

    $data = json_decode($json_scenario, true);
    if (empty($data['blocks']) || !is_array($data['blocks'])) {
        return;
    }

    $blocks_map = array();
    foreach ($data['blocks'] as $block) {
        $blocks_map[$block['id']] = $block;
    }

    // Карта для сопоставления state_key и ID в базе, нужна для кнопок
    $stateKeyToDbIdMap = array();

    // --- 2. ПЕРВЫЙ ПРОХОД: ВСТАВЛЯЕМ ВСЕ ШАГИ С НОВОЙ СТРУКТУРОЙ ---

    // SQL-запрос теперь намного проще!
    $query_insert = "
        INSERT INTO {$this->fsmstates} 
        (id_scenario, state_key, message_text, next_state, module_key, next_module_key, next_module_id, actions_json) 
        VALUES 
        (:id_scenario, :state_key, :message_text, :next_state, :module_key, :next_module_key, :next_module_id, :actions_json)";

    foreach ($data['blocks'] as $block) {
        
        // --- Подготовка базовых данных (как у вас было) ---
        $message_text = isset($block['text']) ? $block['text'] : '';
        
        $next_state = null;
        $next_module_key = null;
        $next_module_id = null;
        // Определяем next_state только для блоков без кнопок
        if (empty($block['buttons']) && isset($block['target'])) {
            $target_id = $block['target'];
            if (isset($blocks_map[$target_id])) {
                $target_block = $blocks_map[$target_id];
                if (isset($target_block['type']) && $target_block['type'] === 'module') {
                    $next_module_key = isset($target_block['moduleType']) ? $target_block['moduleType'] : null;
                    $next_module_id = isset($target_block['moduleId']) ? $target_block['moduleId'] : null;
                } else {
                    $next_state = $target_id;
                }
            }
        }
        
        // --- >>> ГЛАВНОЕ ИЗМЕНЕНИЕ <<< ---
        // 1. Получаем массив actions из JSON-а конструктора.
        $actions_array = isset($block['actions']) && is_array($block['actions']) ? $block['actions'] : array();
        // 2. Кодируем этот массив в JSON-строку для записи в базу.
        $actions_json_to_save = json_encode($actions_array, JSON_UNESCAPED_UNICODE);
            
        $params = array(
            'id_scenario'     => $id_scenario,
            'state_key'       => $block['id'], 
            'message_text'    => $message_text,
            'next_state'      => $next_state, 
            'module_key'      => 'scenario',
            'next_module_key' => $next_module_key, 
            'next_module_id'  => $next_module_id,   
            'actions_json'    => $actions_json_to_save // Сохраняем все действия в одно новое поле
        );
        
        $this->objDatabase->Query($query_insert, $params, 0, 0);

        // Получаем ID только что вставленной записи и сохраняем его
        $newDbId = $this->objDatabase->getPDO()->lastInsertId();
        $stateKeyToDbIdMap[$block['id']] = $newDbId;
    }

    // --- 3. ВТОРОЙ ПРОХОД: ГЕНЕРИРУЕМ КЛАВИАТУРЫ (без изменений) ---
    // Этот код у вас уже рабочий и правильный, оставляем его как есть.
    foreach ($data['blocks'] as $block) {
        if (empty($block['buttons']) || !is_array($block['buttons'])) {
            continue;
        }

        $inline_keyboard = array();
        $state_key_source = $block['id'];
        
        foreach ($block['buttons'] as $button_row_data) {
            $button_row = array();
            foreach ($button_row_data as $button_data) {
                
                $button_callback_data = $button_data['callback_data'];
                $event_part = "Sc:{$id_scenario}:{$state_key_source}:{$button_callback_data}";
                
                $points = isset($button_data['points']) ? (int)$button_data['points'] : 0;
                
                // Используем ID из базы, который мы сохранили на первом проходе
                $db_id = isset($stateKeyToDbIdMap[$state_key_source]) ? $stateKeyToDbIdMap[$state_key_source] : 0;
                $params_array = array(
                    'b' => $db_id,
                    's' => $points,
                );
                $params_part = http_build_query($params_array);

                $navigation_part = ""; 
                $target_id = isset($button_data['target']) ? $button_data['target'] : null;
                
                if ($target_id !== null && isset($blocks_map[$target_id])) {
                    $target_block = $blocks_map[$target_id];
                    
                    if (isset($target_block['type']) && $target_block['type'] === 'module' && isset($target_block['moduleType'])) {
                        $module_prefix = ucfirst(substr($target_block['moduleType'], 0, 2));
                        $module_id = $target_block['moduleId'];
                        $navigation_part = "{$module_prefix}:{$module_id}:1";
                    } else {
                        $navigation_part = "Sc:{$id_scenario}:{$target_id}";
                    }
                }
                
                $final_callback_data = "{$event_part}|{$params_part}|{$navigation_part}";
                
                $clean_button = array(
                    "text" => $button_data['text'],
                    "callback_data" => $final_callback_data
                );
                $button_row[] = $clean_button;
            }
            if (!empty($button_row)) {
                $inline_keyboard[] = $button_row;
            }
        }
        
        $keyboard_json = json_encode(array("inline_keyboard" => $inline_keyboard), JSON_UNESCAPED_UNICODE);
        
        $db_id_to_update = isset($stateKeyToDbIdMap[$state_key_source]) ? $stateKeyToDbIdMap[$state_key_source] : 0;
        if ($db_id_to_update) {
            $this->objDatabase->Query(
                "UPDATE {$this->fsmstates} SET keyboard_json = :keyboard_json WHERE id_state = :id_state",
                array(
                    'keyboard_json' => $keyboard_json,
                    'id_state' => $db_id_to_update
                ),
                0,
                0
            );
        }
    }
} */

/**
 * Полностью обновляет шаги сценария в базе данных на основе JSON из конструктора.
 * Сначала удаляет все старые шаги, затем записывает новые с правильными колбеками.
 * Эта версия корректно обрабатывает вложенность кнопок, уникально их нумерует,
 * а также обрабатывает кнопки без связей.
 *
 * @param array $DataScenario Массив с данными сценария (id_scenario, json_scenario).
 * @param int $id_user ID текущего пользователя (для будущих проверок).
 *//* 
public function refreshScenarioInDB($DataScenario, $id_user)
{
    // --- 1. ПРОВЕРКА ВХОДНЫХ ДАННЫХ ---

    // Проверяем, что ID сценария передан. Если нет, то нечего обновлять.
    if (empty($DataScenario[0]['id_scenario'])) {
        return;
    }
    
    // Извлекаем нужные переменные для удобства.
    $id_scenario = $DataScenario[0]['id_scenario'];
    $json_scenario = $DataScenario[0]['json_scenario'];
    
    // --- 2. ОЧИСТКА СТАРОЙ ВЕРСИИ СЦЕНАРИЯ ---
    
    // Это гарантирует, что мы заменяем сценарий, а не добавляем к нему.
    $this->objDatabase->Query(
        "DELETE FROM {$this->fsmstates} WHERE id_scenario = :id_scenario", 
        array('id_scenario' => $id_scenario)
    );

    // Раскодируем JSON-структуру, полученную от конструктора.
    $data = json_decode($json_scenario, true);
    
    // Проверяем, что JSON был корректным и содержит массив блоков.
    if (empty($data['blocks']) or !is_array($data['blocks'])) {
        // Если структура нарушена, прерываем выполнение, чтобы не оставить сценарий пустым.
        return;
    }

    // Создаем карту блоков для быстрого "заглядывания вперед" в свойства целевых блоков.
    // Это нужно, чтобы определить, куда ведет та или иная кнопка.
    $blocks_map = array();
    foreach ($data['blocks'] as $block) {
        $blocks_map[$block['id']] = $block;
    }

    // --- 3. ГЛАВНЫЙ ЦИКЛ: ОБРАБОТКА И ЗАПИСЬ НОВЫХ ШАГОВ ---

    // Проходим по каждому блоку из JSON-структуры конструктора.
    foreach ($data['blocks'] as $block) {
        
        // --- 3.1. Подготовка основных данных для записи в базу ---
        
        $state_key_source = $block['id'];
        $message_text = isset($block['text']) ? $block['text'] : '';
        $keyboard_json = null; // По умолчанию клавиатуры нет.
        $module_key_to_save = 'scenario'; // Для этого метода модуль всегда 'scenario'.

        // --- 3.2. Генерация клавиатуры, если у блока есть кнопки ---
        if (!empty($block['buttons']) and is_array($block['buttons'])) {
            
            $inline_keyboard = array();
            
            // Создаем единый счетчик для всех кнопок в этом блоке, чтобы их индексы были уникальны (1, 2, 3...).
            $absolute_button_index = 1;

            // Проходим по рядам кнопок.
            foreach ($block['buttons'] as $button_row_data) {
                $button_row = array();
                // Проходим по кнопкам в ряду.
                foreach ($button_row_data as $button_data) {
                    
                    // --- Собираем callback_data в формате [Событие]|[Параметры]|[Навигация] ---
                    
                    // Часть 1: Событие. "Где и какая кнопка была нажата".
                    $event_part = "Sc:{$id_scenario}:{$state_key_source}:{$absolute_button_index}";
                    
                    // Часть 2: Параметры. Для сценариев они пока не используются, поэтому часть пустая.
                    $params_part = "";

                    // Часть 3: Навигация. "Куда идти дальше".
                    $navigation_part = ""; 
                    $target_id = isset($button_data['target']) ? $button_data['target'] : null;

                    // Проверяем, есть ли у кнопки связь (цель)
                    if ($target_id !== null and isset($blocks_map[$target_id])) {
                        // Если связь есть, формируем навигационную часть колбека.
                        $target_block = $blocks_map[$target_id];
                        if ($target_block['type'] === 'module') {
                            $module_prefix = ucfirst(substr($target_block['moduleType'], 0, 2));
                            $module_id = $target_block['moduleId'];
                            $navigation_part = "{$module_prefix}:{$module_id}:1"; // Всегда на шаг 1 модуля.
                        } else {
                            $navigation_part = "Sc:{$id_scenario}:{$target_id}";
                        }
                        $final_callback_data = "{$event_part}|{$params_part}|{$navigation_part}";
                    } else {
                        // Если у кнопки НЕТ СВЯЗИ, присваиваем ей специальный колбек-заглушку.
                        // Бэкенд, получив "ignore", просто ничего не будет делать.
                        $final_callback_data = "ignore";
                    }
                    
                    // Формируем "чистую" кнопку только с нужными для Telegram полями.
                    $clean_button = array(
                        "text" => $button_data['text'],
                        "callback_data" => $final_callback_data
                    );

                    // Добавляем готовую кнопку в текущий ряд.
                    $button_row[] = $clean_button;
                    
                    // Увеличиваем счетчик для следующей кнопки.
                    $absolute_button_index++;
                }
                if (!empty($button_row)) { $inline_keyboard[] = $button_row; }
            }
            
            // Кодируем финальную структуру клавиатуры в JSON.
            $keyboard_json = json_encode(array("inline_keyboard" => $inline_keyboard), JSON_UNESCAPED_UNICODE);
        }
        
        // --- 3.3. Определяем параметры перехода для блоков БЕЗ кнопок ---
        $next_state = null;
        $next_module_key = null;
        $next_module_id = null;
        
        if (empty($block['buttons']) and isset($block['target'])) {
            $target_id = $block['target'];
            if (isset($blocks_map[$target_id])) {
                $target_block = $blocks_map[$target_id];
                if ($target_block['type'] === 'module') {
                    $next_module_key = isset($target_block['moduleType']) ? $target_block['moduleType'] : null;
                    $next_module_id = isset($target_block['moduleId']) ? $target_block['moduleId'] : null;
                } else {
                    $next_state = $target_id;
                }
            }
        }

        // --- 3.4. Определяем специальный тип для блоков, ожидающих текстовый ввод ---
        $type_text_to_save = null;
        if ($block['type'] !== 'module' and empty($block['buttons'])) {
            $type_text_to_save = 'QuestionNotVar';
        }

        // --- 3.5. ЗАПИСЬ В БАЗУ ДАННЫХ ---
        $query_insert = "
            INSERT INTO {$this->fsmstates} 
            (id_scenario, state_key, message_text, keyboard_json, next_state, module_key, next_module_key, next_module_id, type_text) 
            VALUES 
            (:id_scenario, :state_key, :message_text, :keyboard_json, :next_state, :module_key, :next_module_key, :next_module_id, :type_text)";
            
        $params = array(
            'id_scenario' => $id_scenario,
            'state_key' => $block['id'], 
            'message_text' => $message_text, 
            'keyboard_json' => $keyboard_json, 
            'next_state' => $next_state, 
            'module_key' => $module_key_to_save,
            'next_module_key' => $next_module_key, 
            'next_module_id' => $next_module_id,   
            'type_text' => $type_text_to_save
        );
        $this->objDatabase->Query($query_insert, $params, 0, 0);
    } // Конец главного цикла foreach
}
 */


		// получить данные сценария по его id
		public function getDataScenario(
			$id_scenario	// id сценария 
		)
		{
			// проверка id_scenario
			if( $id_scenario != '')
			{ 
				
				// запрос в бд
				$query = "
						SELECT 
							* 
						FROM 
							{$this->fsmstates}  
						WHERE 
							id_scenario = :id_scenario
						ORDER BY 
							{$this->fsmstates}.id_state 
						ASC	
						";
				// массив с переменными
				$params = 	[ 
									'id_scenario' => $id_scenario
								];
						 
				// получаем данные 
				$res = $this -> objDatabase -> Query($query, $params, 1, 1);

				return($res);	
			}
	}

	
	// получить id активно выбранного сценария в редакторе на странице сценариев 
	public function getActiveScenario(
			$id_user		// пользователя сайта (админ бота) 
	)
	{ 
			// проверка id_user
			if( $id_user != '')
			{ 
				
				// запрос в бд
				$query = "
						SELECT 
							* 
						FROM 
							{$this->tableScenarios}  
						WHERE 
							id_user = :id_user
						AND
							choice_status = :choice_status
						";
				// массив с переменными
				$params = 	[ 
									'id_user' => $id_user,
									'choice_status' => 'Active' 
								];
						 
				// получаем данные о Tests
				$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
				$id_scenario = $res[0]['id_scenario'];	

				return($id_scenario);	
			}	
	} 
 
	
	// блокировать сценарий 
	public function blockScenario(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{ 
	
	} 
	 
	
	// проверить сценарий 
	public function checkScenario(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
 
	} 
	 
	
	
	// получить боты сценария  
	public function getStatusScenario(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status	// Active чтобы показать после фильтра 
	)
	{
		 		
 
	} 
	 	
	
	
	// установить статус сценария 
	public function setStatusScenario(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status,	// Active чтобы показать после фильтра
			$id_bot		// id_bot
	)
	{
  	
	} 	
	
	
	
	// получим список всех сценариев у пользователя 
	public function getAllScenarios(
			$id_user	// пользователя сайта (админ бота) 
	)
	{
		
	} 	
	
	

	










	
}	
	