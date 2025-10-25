<?
/*
Test.php

Методы для создания и редактирования теста (Админка):
createTestInfoBlock(...) - Главный метод для добавления нового шага в тест. Создает вопрос с вариантами, текстовый блок, блок результатов и т.д.
updateTestsInputs(...) - Главный метод для обновления шага. Меняет текст вопроса, текст вариантов, баллы и кнопки.
AddVar(...) - Добавляет новый пустой вариант ответа к текущему вопросу.
cleanVar(...) - Удаляет вариант ответа и сдвигает остальные вверх.
deleteTestInfoBlock(...) - Полностью удаляет текущий шаг из теста.
refreshCallbackdataAfterCreate(...) - Важный служебный метод! Его нужно вызывать сразу после createTestInfoBlock. 
Он вставляет правильный ID в кнопки только что созданного шага.

Методы для работы бота (Логика FSM):
calculateTestResults(...) - Считает результаты пройденного теста (баллы, проценты) и формирует итоговое сообщение.
saveVarAnswerTestInHistoryTest(...) - Сохраняет ответ пользователя на вопрос с вариантами в историю.
saveNotVarAnswerTestInHistoryTest(...) - Сохраняет текстовый ответ пользователя в историю.

Вспомогательные (служебные) методы:
formMessageText(...) - Собирает из текста вопроса и текстов вариантов единое сообщение для отправки в Telegram.
getAllByActiveChoiceStatus(...) - Находит в базе данных тот шаг теста, который сейчас редактируется в админке.
generateProgressBar(...) - Рисует красивый прогресс-бар из эмодзи (🟩⬜️).

И много других мелких методов для получения данных из БД.
*/
 
class Test extends Base
{
    // --- Свойства класса ---
    public $tablestests;
    public $tablesTest;
    public $fsmstates;
    public $test_history_answers;
    public $historyHistoryTry;
    public $URLtest;

    // --- Конструктор ---
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->tablestests = $this->getFromConfig('tables.tests');
        $this->tablesTest = $this->getFromConfig('tables.test');
        $this->fsmstates = $this->getFromConfig('tables.fsm_states');
        $this->test_history_answers = $this->getFromConfig('tables.test_history_answers');
        $this->historyHistoryTry = $this->getFromConfig('tables.test_history_try'); // Правильное имя
        $this->URLtest = $this->getFromConfig('redirects.test_controller_redirect_url');
    }



 







/**
 * Обновляет колбеки для всех шагов указанного теста.
 * Находит в JSON клавиатуры заглушку '_BLOCK_ID_' и заменяет ее
 * на реальный ID (primary key) строки этого шага.
 *
 * @param int $id_test ID теста, чьи колбеки нужно обновить.
 */
public function refreshCallbacksWithRealIds($id_test)
    {
        if (empty($id_test)) {
            return;
        }

        $query_select = "SELECT id, keyboard_json FROM {$this->tablesTest} WHERE id_test = :id_test";
        $all_steps = $this->objDatabase->Query($query_select, array('id_test' => $id_test), 1, 1);

        if (empty($all_steps)) {
            return;
        }

        foreach ($all_steps as $step) {
            $block_id = $step['id'];
            $keyboard_json = $step['keyboard_json'];

            if (empty($keyboard_json) or strpos($keyboard_json, '_BLOCK_ID_') === false) {
                continue;
            }

            $new_keyboard_json = str_replace('b=_BLOCK_ID_', 'b=' . $block_id, $keyboard_json);

            if ($new_keyboard_json !== $keyboard_json) {
                $query_update = "UPDATE {$this->tablesTest} SET keyboard_json = :kb WHERE id = :id";
                $params_update = array('kb' => $new_keyboard_json, 'id' => $block_id);
                $this->objDatabase->Query($query_update, $params_update, 0, 0);
            }
        }
    }


   // ===================================================================
    // НОВЫЙ МЕТОД 3: Простой метод для получения одного шага по его PK.
    // Он может понадобиться в refreshCallbacksWithRealIds, если uploadTest не возвращает ID.
    // Но так как мы изменили uploadTest, этот метод пока просто "на будущее".
    // ===================================================================
    public function getBlockById($block_id)
    {
        if (empty($block_id)) {
            return array();
        }
        $query = "SELECT * FROM {$this->tablesTest} WHERE id = :id LIMIT 1";
        $params = array('id' => (int)$block_id);
        return $this->objDatabase->Query($query, $params, 1, 1);
    }
 
/**
     * Внутренний метод для загрузки шага в БД. Используется createTestInfoBlock.
     */
    private function uploadTest($choice_status, $include_status, $id_test, $id_user, $id_scenario, $id_bot, $text, $message_text, $keyboard_json, $state_key, $next_state, $module_key, $next_module_id, $next_module_key, $type_text, $vars)
    {
        $query = "INSERT INTO {$this->tablesTest} (choice_status, include_status, id_test, id_user, keyboard_json, text, message_text, state_key, next_state, module_key, next_module_key, next_module_id, type_text, id_bot, id_scenario, var1, var2, var3, var4, var5, var6, var7, var8, var9, var10) VALUES (:choice_status, :include_status, :id_test, :id_user, :keyboard_json, :text, :message_text, :state_key, :next_state, :module_key, :next_module_key, :next_module_id, :type_text, :id_bot, :id_scenario, :var1, :var2, :var3, :var4, :var5, :var6, :var7, :var8, :var9, :var10)";
        $params = [
            'choice_status' => $choice_status, 'include_status' => $include_status, 'id_test' => $id_test, 'id_user' => $id_user, 
            'keyboard_json' => $keyboard_json, 'text' => $text, 'message_text' => $message_text, 'state_key' => $state_key, 
            'next_state' => $next_state, 'module_key' => $module_key, 'next_module_key' => $next_module_key, 
            'next_module_id' => $next_module_id, 'type_text' => $type_text, 'id_bot' => $id_bot, 'id_scenario' => $id_scenario
        ];
        $params = array_merge($params, $vars);
        return $this->objDatabase->Query($query, $params, 0, 0, true);
    }


/**
 * ГЛАВНЫЙ МЕТОД СОЗДАНИЯ ШАГА В ТЕСТЕ (ФИНАЛЬНАЯ ВЕРСИЯ)
 * Создает новый шаг, корректно обрабатывая все типы, включая Results.
 */
public function createTestInfoBlock($type_text, $id_test, $id_user, $id_bot, $id_scenario)
{
    if (empty($type_text) || empty($id_test)) {
        return false;
    }
    
    // --- ЭТАП 1: Определяем state_key для нового блока ---
    $resultsBlock = $this->objDatabase->Query("SELECT * FROM {$this->tablesTest} WHERE id_test = :id AND type_text = 'Results' LIMIT 1", ['id' => $id_test], 1, 1);

    if (!empty($resultsBlock) && $type_text !== 'Results') {
        // Если блок Results уже есть, вставляем новый шаг ПЕРЕД ним
        $state_key = $resultsBlock[0]['state_key'];
        // Сдвигаем все шаги, начиная с Results, на 1 вперед
        $this->objDatabase->Query("UPDATE {$this->tablesTest} SET state_key = state_key + 1 WHERE id_test = :id AND state_key >= :state", ['id' => $id_test, 'state' => $state_key]);
    } else {
        // Иначе просто добавляем в конец
        $Max_state_key = $this->getMaxStateKeyFromTest($id_user, $id_test);
        $state_key = ($Max_state_key === null) ? 1 : $Max_state_key + 1;
    }
    
    // --- ЭТАП 2: Готовим данные для вставки ---
    $keyboard_json = '{"inline_keyboard":[]}'; // По умолчанию пустая клавиатура
    $vars = array_fill_keys(array_map(function($i){ return 'var'.$i; }, range(1, 10)), '');
    $text_default = "Новый блок типа " . $type_text;

    // --- ГЕНЕРАЦИЯ ДАННЫХ В ЗАВИСИМОСТИ ОТ ТИПА ---

    if ($type_text === 'QuestionVar') {
        // Для вопроса создаем 3 пустых варианта по умолчанию
        for ($i = 1; $i <= 3; $i++) {
            $vars['var'.$i] = json_encode(['text' => 'Вариант ' . $i, 'score' => '0']);
        }
        // Клавиатура для QuestionVar будет сгенерирована позже методом rebuildAllLinksInTest
    
    } elseif ($type_text === 'Story') {
        // Для Истории клавиатура тоже будет сгенерирована позже
        // Ничего дополнительно делать не нужно

    } elseif ($type_text === 'Results') {
        // --- ВОТ ВОЗВРАЩЕНИЕ ВАШЕЙ ПРАВИЛЬНОЙ ЛОГИКИ ---
        // Собираем callback для кнопки "Пройти еще раз" (ведет на 1-й шаг этого же теста)
        $source_retry = "Te:{$id_test}:{$state_key}:1";
        $target_retry = "Te:{$id_test}:1"; // Всегда на первый шаг
        $callback_retry = "{$source_retry}||{$target_retry}";
        
        // Собираем callback для кнопки "Обратно" (ведет на старт главного сценария)
        $source_back = "Te:{$id_test}:{$state_key}:2";
        $target_back = "Sc:{$id_scenario}:start";
        $callback_back = "{$source_back}||{$target_back}";
        
        // Формируем JSON клавиатуры СРАЗУ, так как он не зависит от других шагов
        $keyboard_json = json_encode([
            'inline_keyboard' => [
                [['text' => 'Пройти тест еще раз 🔄', 'callback_data' => $callback_retry]],
                [['text' => '⬅️ Обратно', 'callback_data' => $callback_back]]
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    // --- ЭТАП 3: Запись нового шага в базу ---
    $this->uploadTest(
        'Active', 1, $id_test, $id_user, $id_scenario, $id_bot,
        $text_default, $text_default, $keyboard_json, 
        $state_key, ($state_key + 1), // next_state потом будет исправлен
        'test', $id_test, 'test', $type_text,
        $vars
    );
    
    // --- ЭТАП 4: Устанавливаем статус Active на новый блок ---
    $this->setChoiceStatusToIdOrder($id_user, $id_test, $state_key);

    // --- ЭТАП 5: ВЫЗЫВАЕМ УНИВЕРСАЛЬНЫЙ "РЕМОНТНЫЙ" МЕТОД ---
    // Он обновит next_state и сгенерирует callback_data для всех Story и QuestionVar
    $this->rebuildAllLinksInTest($id_test);
    
    return true;
}


	 /**
     * Внутренний метод для обновления только клавиатуры у шага.
     */
    private function updateKeyboardOnly($block_id, $new_keyboard_json)
    {
        if (empty($block_id) || !isset($new_keyboard_json)) return;
        $query = "UPDATE {$this->tablesTest} SET keyboard_json = :kb WHERE id = :id";
        $params = ['kb' => $new_keyboard_json, 'id' => (int)$block_id];
        $this->objDatabase->Query($query, $params, 0, 0);
    }
    

/**
     * Внутренний метод для полной пересборки клавиатуры у вопроса.
     * Вызывается после добавления/удаления варианта.
     */
    private function rebuildKeyboardForQuestion($id_user, $id_test)
    {
        $res = $this->getAllByActiveChoiceStatus($id_user, $id_test);
        if (empty($res)) return;
        $row = $res[0];

        $buttonRow = [];
        for ($i = 1; $i <= 10; $i++) {
            $varData = json_decode($row["var$i"], true);
            if (!empty($varData['text'])) {
                $source_part = "Te:{$row['id_test']}:{$row['state_key']}:{$i}";
                $payload_part = "b={$row['id']}&s=" . (isset($varData['score']) ? $varData['score'] : '0');
                $target_part = "Te:{$row['id_test']}:{$row['next_state']}";
                $buttonRow[] = ['text' => (string)$i, 'callback_data' => "{$source_part}|{$payload_part}|{$target_part}"];
            }
        }
        $keyboardJson = json_encode(['inline_keyboard' => [$buttonRow]], JSON_UNESCAPED_UNICODE);
        $this->updateKeyboardOnly($row['id'], $keyboardJson);
    }







    // ===================================================================
    // ВАЖНЫЙ СЛУЖЕБНЫЙ МЕТОД: Обновляет callback_data после создания блока
    // ===================================================================
 public function refreshCallbackdataAfterCreate($id_test, $id_user)
{
    $res = $this->getAllByActiveChoiceStatus($id_user, $id_test);
    if (empty($res)) { return; }

    $row = $res[0];
    $id = $row['id'];
    $keyboard = json_decode($row['keyboard_json'], true);

    if (!isset($keyboard['inline_keyboard'])) { return; }
    
    $is_changed = false;

    foreach ($keyboard['inline_keyboard'] as &$button_row) {
        foreach ($button_row as &$button) {
            // Ищем плейсхолдер в параметрах
            if (strpos($button['callback_data'], 'id_block=_id_') !== false) {
                // Заменяем его на реальный ID
                $button['callback_data'] = str_replace('id_block=_id_', 'id_block=' . $id, $button['callback_data']);
                $is_changed = true;
            }
        }
    }
    unset($button_row, $button);

    if ($is_changed) {
        $newKeyboardJson = json_encode($keyboard, JSON_UNESCAPED_UNICODE);
        $query = "UPDATE {$this->tablesTest} SET keyboard_json = :kb WHERE id = :id";
        $params = array('kb' => $newKeyboardJson, 'id' => $id);
        $this->objDatabase->Query($query, $params, 0, 0);
    }
}










	/*
		положить результаты попытки в таблицу historyHistoryTry
	*/

	public function setResultsTry(
			$id_user,				// id_user
			$id_bot,				// id_bot
			$id_scenario,			// id_scenario
			$module_key,			// module_key
			$module_id,				// module_id
			$chat_id,				// chat_id
			$score,					// score проходной балл 
			$num_try,				// num_try номер попытки 
			$type_system_score,		// type_system_score тип системы оценки прохождения теста sum сумма баллов по всем ответам,percent это процент правильных ответов
			$score_try,				// score_try набранное количество баллов или набранное значение процента правильных ответов
			$result_text			// result_text
	)
	{
		/*
			таблица test_history_try
				id_user  
				id_bot  
				id_scenario  
				module_key  
				module_id  
				chat_id  
				score  
				date_time_created  
				result_text  
				num_try  
				type_system_score  
				score_try
		*/		
		
		// проверяем нет ли уже записи по текущему номеру попытки num_try и по чат chat_id и по module_id и по module_key
		$query = "
					SELECT 
						*
					FROM 
						{$this->historyHistoryTry}  
					WHERE 
						chat_id = :chat_id  
					AND
						module_key = :module_key  
					AND
						module_id = :module_id  
					AND
						num_try = :num_try  
						
					";
		// массив с переменными
		$params = 	[ 
								'chat_id' => $chat_id,
								'module_key' => $module_key,
								'module_id' => $module_id,
								'num_try' => $num_try
							];
					 
		// получаем данные
		$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

		// проверяем есть ли запись  если нет, то
		if( empty($res) )
		{
			// создаем 
				$query = "
							INSERT INTO 
									{$this->historyHistoryTry} 
									(
										id_user,  
										id_bot, 
										id_scenario,
										module_key,  
										module_id,  
										chat_id,  
										score,  
										date_time_created,  
										result_text,  
										num_try,  
										type_system_score,  
										score_try 
										
									)		
							VALUES 
									(
										:id_user,  
										:id_bot, 
										:id_scenario,
										:module_key,  
										:module_id,  
										:chat_id,  
										:score,  
										:date_time_created,  
										:result_text,  
										:num_try,  
										:type_system_score,  
										:score_try 

									)					 
							";
				// массив с переменными
				$params = 	[   
										'id_user' => $id_user, 
										'id_bot' => $id_bot, 
										'id_scenario' => $id_scenario, 
										'module_key' => $module_key, 
										'module_id' => $module_id, 
										'chat_id' => $chat_id, 
										'score' => $score,
										'date_time_created' => date('Y-m-d H:i:s'),
										'result_text' => $result_text, 
										'num_try' => $num_try, 
										'type_system_score' => $type_system_score, 
										'score_try' => $score_try 
									];
							 
				//  создаем
				$this -> objDatabase -> Query($query, $params, 0, 0);				
			
		}	
		
		// если есть, то обновляем 
		if( !empty($res) )
		{
			// обновляем 
			
		}
	}


	// ПОЛУЧИТЬ score_system ПО id_test
	public function getScoreSystem (
			$id_test	// id_test
	)
	{
		// проверяем
		if(  $id_test!= '' )
		{
			//echo 'id_test '.$id_test.'<br>';  
			
			// получим score_system по id_test 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablestests}  
					WHERE 
						id_test = :id_test 
					
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test 
							];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
			//print_r($res);

			// получим score_system
			$score_system = $res[0]['score_system'];
			
			//echo 'score_system '.$score_system.'<br>'; 
			
			return $score_system;
		}
	}

	 /**
     * Считает и формирует финальный отчет с результатами теста.
     */
    public function calculateTestResults($id_user, $id_bot_from_webhook, $id_scenario, $module_key, $module_id, $chat_id, $num_try)
    {
        try {
            if (empty($module_id) || empty($chat_id) || empty($num_try)) { 
                return "Ошибка: недостаточно данных для подсчета результатов."; 
            }

            $testNameEscaped = htmlspecialchars($this->getNameTestByIdTest($module_id), ENT_QUOTES, 'UTF-8');
            $scoreSystem = json_decode($this->getScoreSystem($module_id));
            if (!$scoreSystem || !isset($scoreSystem->type)) { 
                return "Тест «{$testNameEscaped}» завершен!\n\nСистема подсчета результатов не настроена."; 
            }
            
            $system_type = $scoreSystem->type;
            $passing_score = (int)$scoreSystem->value;
            
            $resultTextForDb = 'НЕ ПРОЙДЕН';
            $user_score = 0;

            if ($system_type === 'percent') {
                $totalQuestions = (int)$this->getCountQuestion($module_id, 'QuestionVar');
                $correctAnswers = (int)$this->getCountRight($module_id, $chat_id, $num_try);
                $user_score = ($totalQuestions > 0) ? round(($correctAnswers / $totalQuestions) * 100) : 0;
                if ($user_score >= $passing_score) { $resultTextForDb = 'ПРОЙДЕН'; }
            }
            // Сюда можно будет добавить `elseif ($system_type === 'sum')` для подсчета по сумме баллов

            // Сохраняем результат попытки
            $this->setResultsTry($id_user, $id_bot_from_webhook, $id_scenario, $module_key, $module_id, $chat_id, $passing_score, $num_try, $system_type, $user_score, $resultTextForDb);
            
            // Формируем текст сообщения
            return $this->buildResultsMessage($testNameEscaped, $module_id, $chat_id, $num_try, $system_type, $passing_score, $user_score, $resultTextForDb);
            
        } catch (Exception $e) {
            // error_log($e->getMessage());
            return "Произошла критическая ошибка при подсчете результатов.";
        }
    }


/**
     * Собирает итоговое сообщение с результатами для отправки пользователю.
     */
    private function buildResultsMessage($testName, $module_id, $chat_id, $num_try, $system_type, $passing_score, $user_score, $resultTextForDb)
    {
        $lastAnswerDateStr = $this->getDateNumTry($module_id, $chat_id, $num_try);
        $formattedDate = $lastAnswerDateStr ? (new DateTime($lastAnswerDateStr))->format('d.m.Y в H:i') : "не определена";
        
        $totalQuestions = (int)$this->getCountQuestion($module_id, 'QuestionVar');
        $correctAnswers = (int)$this->getCountRight($module_id, $chat_id, $num_try);
        $errorsCount = $totalQuestions - $correctAnswers;

        $score_unit = ($system_type === 'percent') ? '%' : 'б.';
        $resultTextHtml = 'тест <b>' . strtoupper($resultTextForDb) . '!</b>';

        $total_tries = (int)$this->getTotalTriesCount($module_id, $chat_id);
        $avg_score = (int)$this->getAverageScorePercent($module_id, $chat_id);
        $error_stats_html = $this->getErrorStatsByQuestion($module_id, $chat_id);

        $message_text = "Тест «{$testName}» завершен!\n\n";
        $message_text .= "<b>--- Результаты попытки №{$num_try} ---</b>\n";
        $message_text .= "<i>Дата: {$formattedDate}</i>\n";
        $message_text .= "Всего вопросов: {$totalQuestions}\n";
        $message_text .= "✅ Правильно: {$correctAnswers}\n";
        $message_text .= "❌ Ошибок: {$errorsCount}\n";
        $message_text .= "Ваш результат: <b>{$user_score}{$score_unit}</b> (проходной: {$passing_score}{$score_unit})\n";
        $message_text .= "<b>📌 Итог: {$resultTextHtml}</b>\n\n";
        $message_text .= "<b>--- Общая статистика ---</b>\n";
        $message_text .= "Всего попыток: {$total_tries}\n";
        $message_text .= "Средний балл: {$avg_score}%\n\n";
        $message_text .= $error_stats_html;
        
        return trim($message_text);
    }





	// setResults
	public function setResults(
		$id_test,			// id_test
		$message_text		// message_text
	)
	{
		// проверка id_test
		if( $id_test != '' &&  $message_text != ''  )
		{ 
			// echo 'id_test: ' . $id_test . '<br>';
			// echo 'message_text: ' . $message_text . '<br>';
			// обновляем 
			$query = "
					UPDATE 
						{$this->tablesTest}  
					SET 
						message_text = :message_text 
					WHERE  
						id_test  = :id_test  
					AND	
						type_text  = :type_text 
					";
			// массив с переменными
			$params = 	[  
								'id_test' => $id_test, 
								'message_text' => $message_text, 
								'type_text' => 'Results'
							];
					 
			// получаем данные о Tests
			$this -> objDatabase -> Query($query, $params, 0, 0);

		}
	}



// В классе Test
public function getCountRight(
    $id_test,	// id_test
    $chat_id,	// chat_id
    $num_try	// num_try
)
{
    if( !empty($id_test) && !empty($chat_id) && !empty($num_try) )
    {
        $query = "
                SELECT 
                    COUNT(*)
                FROM 
                    {$this->test_history_answers}  
                WHERE 
                    module_id = :module_id  
                AND
                    chat_id = :chat_id  
                AND
                    num_try = :num_try  
                AND
                    score = :score
                AND
                    type_text = :type_text -- <<< ВОТ ГЛАВНОЕ ДОБАВЛЕНИЕ
                ";
        
        $params = [ 
            'module_id' => $id_test,
            'chat_id'   => $chat_id,
            'num_try'   => $num_try,
            'score'     => 1,
            'type_text' => 'QuestionVar' // <<< Указываем, что считать нужно только вопросы
        ];
                 
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        if (!empty($res)) { 
            return (int)$res[0]['COUNT(*)'];
        }
    }
    return 0; // Возвращаем 0, если данных нет или произошла ошибка
}

// В классе Test
public function getCountErrors(
    $id_test,	// id_test
    $chat_id,	// chat_id
    $num_try	// num_try
)
{
    if( !empty($id_test) && !empty($chat_id) && !empty($num_try) )
    {
        $query = "
                SELECT 
                    COUNT(*)
                FROM 
                    {$this->test_history_answers}  
                WHERE 
                    module_id = :module_id  
                AND
                    chat_id = :chat_id  
                AND
                    num_try = :num_try  
                AND
                    score = :score  
                AND
                    type_text = :type_text -- <<< ВОТ ГЛАВНОЕ ДОБАВЛЕНИЕ
                ";
        
        $params = [ 
            'module_id' => $id_test,
            'chat_id'   => $chat_id,
            'num_try'   => $num_try,
            'score'     => 0,
            'type_text' => 'QuestionVar' // <<< Указываем, что считать нужно только вопросы
        ];
                 
        $res = $this->objDatabase->Query($query, $params, 1, 1);

        if (!empty($res)) {
            return (int)$res[0]['COUNT(*)'];
        }
    }
    return 0; // Возвращаем 0, если данных нет или произошла ошибка
}


	// делаем запрос в Test чтобы получить 
// В классе Test
public function getCountQuestion(
    $id_test,	// id_test
    $type_text	// type_text, например 'QuestionVar' 
)
{
    if (!empty($id_test)) { 
        $query = "
                SELECT 
                    COUNT(*)
                FROM 
                    {$this->tablesTest}  -- Считаем в таблице структуры теста
                WHERE 
                    id_test = :id_test   
                AND 
                    type_text = :type_text
                ";
        $params = [ 
            'id_test'   => $id_test,
            'type_text' => $type_text
        ];
                 
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        if (!empty($res)) { 
            return (int)$res[0]['COUNT(*)'];
        }	
    }
    return 0;
}



	// делаем запрос в history чтобы получить дату ответа на последний вопрос 
	public function getDateNumTry(
		$id_test,	// id_test
		$chat_id,	// chat_id
		$num_try	// num_try
	)
	{
		// проверка id_test
		if( $id_test != '' &&  $chat_id != ''   &&  $num_try != ''  )
		{ 
			//echo 'id_test: ' . $module_id . '<br>';
			//echo 'chat_id: ' . $chat_id . '<br>';
			//echo 'num_try: ' . $num_try . '<br>';
			
			// запрос в бд
			$query = "
					SELECT 
						Max(date_time_created)
					FROM 
						{$this->test_history_answers}  
					WHERE 
						module_id = :module_id  
					AND
						chat_id = :chat_id  
					AND
						num_try = :num_try  
						
					";
			// массив с переменными
			$params = 	[ 
								'module_id' => $id_test,
								'chat_id' => $chat_id,
								'num_try' => $num_try
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);
			
			//echo '<pre>';
			//print_r($res);
			//echo '<pre>';
			
			// если массив не пустой 
			if( !empty($res) )
			{ 
				// DateNumTry последней попытки 
				$DateNumTry = $res[0]['Max(date_time_created)'];

				return($DateNumTry);			
			}	
			else
			{
				return false;
			}
		}
	}



	// делаем запрос в tests чтобы получить имя теста id_test
	public function getNameTestByIdTest(
		$id_test	// id Test 
	)
	{
		// проверка id_test
		if( $id_test != '')
		{ 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablestests}  
					WHERE 
						id_test = :id_test 
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test
							];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			$Name = $res[0]['name'];	
			// echo 'Name '.$Name.'<br>'; 	
				
			return $Name;	
		}
	}


	// получить данные Test по его id_test и choice_status Active 
	public function getDataTestByChoiceStatus(
		$id_test,	// id Test 
		$choice_status	// choice_status статус  'Active' 'DeActive'
	)
	{
		// проверка id_test
		if( $id_test != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesTest}  
					WHERE 
						id_test = :id_test 
					AND 
						choice_status  = :choice_status 
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test,
								'choice_status' => $choice_status
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return($res);	
		}
	}
	
	// получить данные Test по его id_test
	public function getDataTest(
		$id_test	// id_test
	)
	{
		// проверка id_test
		if( $id_test != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesTest}  
					WHERE 
						id_test = :id_test 
					ORDER BY 
						{$this->tablesTest}.state_key 
					ASC	
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return($res);	
		}
	}
	
// удалить строку state_key LIKE '0*%' id_test
public function deleteStateKeyTest(
    $id_test    // id_test
)
{
    // проверка id_test
    if ($id_test != '') 
	{ 
		echo 'id_test: ' . $id_test . '<br>';
        // удалим строки с некорректным state_key (начинается с "0*")
        $query = "
            DELETE FROM 
                {$this->tablesTest}
            WHERE 
                id_test = :id_test 
                AND state_key  = :state_key 
        ";
        $params = [
            'id_test' => $id_test,
            'state_key' => '0'
        ];
        $this->objDatabase->Query($query, $params, 0, 0);
 
    }
}
	
	

	// получить данные сценария по его id
	public function getInfoTest(
		$id_test	// id сценария 
	)
	{
		// проверка id_test
		if( $id_test != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablestests}  
					WHERE 
						id_test = :id_test 
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return($res);	
		}
	} 


	// обновить choice_status Active 'Active' 'DeActive'
	public function setChoiceStatusToIdOrder(
		$id_user,		// id_user
		$id_test,		// id_test
		$state_key		// state_key 
	)
	{
		// проверка id_user id_test state_key
		if( $id_user != '' && $id_test != '' && $state_key != '')
		{ 
	
			//echo 'id_user: ' . $id_user . '<br>';
			//echo 'id_test: ' . $id_test . '<br>';
			//echo 'state_key: ' . $state_key . '<br>';
	

			// обновляем ВСЕ ЭЛЕМЕНТЫ НА DeActive
			$query = "
					UPDATE 
						{$this->tablesTest}  
					SET 
						choice_status = :choice_status 
					WHERE 
						id_user  = :id_user 
					AND	
						id_test  = :id_test  
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'id_test' => $id_test, 
								'choice_status' => 'DeActive'
							];
					 
			// получаем данные о Tests
			$this -> objDatabase -> Query($query, $params, 0, 0);

			
			// запрос в бд
			$query = "
					UPDATE 
						{$this->tablesTest}  
					SET 
						choice_status = :choice_status 
					WHERE 
						id_user  = :id_user 
					AND	
						id_test  = :id_test 
					AND	
						state_key  = :state_key 
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'id_test' => $id_test,
								'state_key' => $state_key,
								'choice_status' => 'Active'
							];
					 
			// получаем данные о Tests
			$this -> objDatabase -> Query($query, $params, 0, 0);	
 
		}
	}

	// удалим выбранный инфоблок по его id 
	public function deleteTestInfoBlock(
		$id_user,		// id_user
		$id_test		// id_test
	)
	{
		// проверка id_user id_test state_key
		if( $id_user != '' && $id_test != '')
		{ 
	
			//echo 'id_user: ' . $id_user . '<br>';
			//echo 'id_test: ' . $id_test . '<br>';
	
			// получим 
			$AllByActiveChoiceStatus = $this -> getAllByActiveChoiceStatus(
				$id_user,		// id_user
				$id_test		// id_test 
			);
			
			print_r($AllByActiveChoiceStatus);
			
			// state_key
			$state_key = $AllByActiveChoiceStatus[0]['state_key'];
			echo 'state_key: ' . $state_key . '<br>';
			
			// обновить порядок state_key (при удалении например) 
			$this -> refreshIdOrder(
					$id_user, // id_user  
					$id_test, // id_test  
					$state_key // state_key удаленного инфоблока
				);
			
			// запрос в бд
			$query = "
						DELETE FROM
							{$this->tablesTest}   
						WHERE 
							id_user  = :id_user 
						AND	
							id_test  = :id_test  
						AND	
							choice_status  = :choice_status 
						";
			// массив с переменными
			$params = 	[ 
									'id_user' => $id_user,
									'id_test' => $id_test,
									'choice_status' => 'Active'
								];
						 
			// получаем данные о Tests
			$this -> objDatabase -> Query($query, $params, 0, 0);
		}
	}

	// получить массив из теста в котором choice_status Active id_user id_test
	public function getAllByActiveChoiceStatus(
		$id_user,		// id_user
		$id_test		// id_test 
	)
	{
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesTest}  
					WHERE 
						id_user = :id_user 
					AND 
						id_test = :id_test 					
					AND
						choice_status = :choice_status 		
					";
			// массив с переменными
			$params = 	[ 
							'id_user' => $id_user,
							'id_test' => $id_test,
							'choice_status' => 'Active'
						];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return($res);		
	}
	
/**
 * Обновляет порядок после УДАЛЕНИЯ шага.
 * Сдвигает state_key и вызывает полную пересборку связей.
 */
public function refreshIdOrder($id_user, $id_test, $state_key_deleted)
{
    // Этап 1: Сдвигаем state_key у всех шагов, которые шли после удаленного
    $query_shift = "
        UPDATE 
            {$this->tablesTest} 
        SET 
            state_key = state_key - 1 
        WHERE 
            state_key > :state_key_deleted AND id_test = :id_test
    ";
    // Примечание: id_user здесь не обязателен, т.к. id_test уже уникален
    $params_shift = ['state_key_deleted' => $state_key_deleted, 'id_test' => $id_test];
    $this->objDatabase->Query($query_shift, $params_shift, 0, 0);

    // Этап 2: Вызываем универсальный метод для пересборки всех связей
    $this->rebuildAllLinksInTest($id_test);
}
	
/**
 * УНИВЕРСАЛЬНЫЙ МЕТОД: Полностью пересобирает все связи (next_state и callback_data) в тесте.
 * Вызывается после любого изменения порядка шагов (удаление, пересортировка).
 *
 * @param int $id_test ID теста, который нужно "починить".
 */
public function rebuildAllLinksInTest($id_test)
{
    if (empty($id_test)) {
        return;
    }

    // --- ЭТАП 1: Обновляем next_state для всех шагов ---
    // Это гарантирует правильные автоматические переходы (например, от Story к следующему шагу).
    // Блок 'Results' исключаем, так как у него своя логика и нет 'next_state'.
    $query_next = "
        UPDATE 
            {$this->tablesTest}  
        SET 
            next_state = state_key + 1 
        WHERE  
            id_test = :id_test   
            AND type_text != 'Results'
    ";
    $params_next = ['id_test' => $id_test];
    $this->objDatabase->Query($query_next, $params_next, 0, 0);

    // --- ЭТАП 2: Полная пересборка callback_data для всех кнопок ---
    // Получаем ВСЕ шаги теста уже с правильными state_key в правильном порядке.
    $all_steps = $this->getDataTest($id_test); // Используем ваш существующий метод getDataTest

    if (empty($all_steps)) {
        return; // Если тест пуст, делать нечего
    }

    // Проходим циклом по каждому шагу и генерируем для него правильную клавиатуру
    foreach ($all_steps as $step) {
        // Пропускаем шаги, у которых нет кнопок или у них своя логика (например, открытый вопрос)
        if (in_array($step['type_text'], ['QuestionNotVar'])) {
            continue;
        }

        $new_keyboard = [];
        // Декодируем текущую клавиатуру, чтобы сохранить тексты кнопок
        $current_keyboard = json_decode($step['keyboard_json'], true);

        // --- Логика для ВОПРОСА С ВАРИАНТАМИ ---
        if ($step['type_text'] === 'QuestionVar') {
            $buttonRow = [];
            for ($i = 1; $i <= 10; $i++) {
                $var_key = 'var' . $i;
                if (!empty($step[$var_key])) {
                    $var_data = json_decode($step[$var_key], true);
                    if (isset($var_data['text']) && $var_data['text'] !== '') {
                        // Собираем callback с АКТУАЛЬНЫМИ данными
                        $source_part = "Te:{$step['id_test']}:{$step['state_key']}:{$i}";
                        $payload_part = "b={$step['id']}&s=" . (isset($var_data['score']) ? $var_data['score'] : '0');
                        $target_part = "Te:{$step['id_test']}:{$step['next_state']}";
                        
                        // Сохраняем кастомный текст кнопки, если он был
                        $button_text = isset($current_keyboard['inline_keyboard'][0][$i-1]['text']) 
                                     ? $current_keyboard['inline_keyboard'][0][$i-1]['text'] 
                                     : (string)$i;
                                     
                        $buttonRow[] = ['text' => $button_text, 'callback_data' => "{$source_part}|{$payload_part}|{$target_part}"];
                    }
                }
            }
            if (!empty($buttonRow)) {
                $new_keyboard = ['inline_keyboard' => [$buttonRow]];
            }
        
        // --- Логика для ИСТОРИИ ---
        } elseif ($step['type_text'] === 'Story') {
            $source_part = "Te:{$step['id_test']}:{$step['state_key']}:1";
            $target_part = "Te:{$step['id_test']}:{$step['next_state']}";
            $button_text = isset($current_keyboard['inline_keyboard'][0][0]['text']) ? $current_keyboard['inline_keyboard'][0][0]['text'] : 'Далее ➡️';
            $new_keyboard = ['inline_keyboard' => [[['text' => $button_text, 'callback_data' => "{$source_part}||{$target_part}"]]]];
        
        // --- Логика для РЕЗУЛЬТАТОВ (важно не трогать его callback, он ведет наружу) ---
        } elseif ($step['type_text'] === 'Results') {
            continue; // Пропускаем, чтобы не сломать кнопки "Пройти еще раз" и "Назад"
        }
        
        // Обновляем клавиатуру в БД, если она была сгенерирована
        if (!empty($new_keyboard)) {
            $this->updateKeyboardOnly($step['id'], json_encode($new_keyboard, JSON_UNESCAPED_UNICODE));
        }
    }
}

/**
 * Обновляет порядок после ПЕРЕСОРТИРОВКИ шагов (drag-and-drop).
 *
 * @param array $new_order_ids Массив с ID шагов в новом порядке.
 * @param int $id_test ID теста.
 */
public function updateOrderAfterSort($new_order_ids, $id_test)
{
    if (empty($new_order_ids) || empty($id_test)) {
        return;
    }

    // Этап 1: Проходим циклом по новому порядку и обновляем state_key для каждого шага
    foreach ($new_order_ids as $index => $block_id) {
        $new_state_key = $index + 1; // Порядок в массиве с 0, state_key с 1
        $query = "UPDATE {$this->tablesTest} SET state_key = :state WHERE id = :id AND id_test = :id_test";
        $params = [
            'state' => $new_state_key, 
            'id' => (int)$block_id,
            'id_test' => $id_test
        ];
        $this->objDatabase->Query($query, $params, 0, 0);
    }
    
    // Этап 2: Вызываем тот же самый универсальный метод для пересборки всех связей
    $this->rebuildAllLinksInTest($id_test);
}



	// обновляем include_status статус инфоблока 
	public function refreshIncludeStatusInfoBlock(
		$id_user,		// id_user
		$id_test,		// id_test
		$id			// id инфоблока теста  
	)
	{
		// проверка id_user id_test id 
		if( $id_user != '' && $id_test != '' && $id != '')
		{ 
	
			//echo 'id_user: ' . $id_user . '<br>';
			//echo 'id_test: ' . $id_test . '<br>';
			//echo 'id: ' . $id . '<br>';
			

			// получим текущий статус удаления у инфоблока по id			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesTest}  
					WHERE 
						id_user = :id_user 
					AND	
						id_test = :id_test 
					AND	
						id = :id 
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'id_test' => $id_test,
								'id' => $id
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
			
			// получаем текущий статус 
			$include_status = $res[0]['include_status'];
	

			// если он = 1, то 
			if( $include_status == 1)
			{
				// мы меняем его на 0 и выходим 
				$query = "
						UPDATE 
							{$this->tablesTest}  
						SET 
							include_status = :include_status 
						WHERE 
							id_user  = :id_user 
						AND	
							id_test  = :id_test 
						AND	
							id  = :id 
						";
				// массив с переменными
				$params = 	[ 
									'id_user' => $id_user,
									'id_test' => $id_test,
									'id' => $id,
									'include_status' => 0
								];
						 
				// получаем данные о Tests
				$this -> objDatabase -> Query($query, $params, 0, 0); 
				exit;
			}
			
			// если он = 0, то мы меняем его на 1 и выходим 	
			if( $include_status == 0 || $include_status == '' )
			{
				// мы меняем его на 1 и выходим 
				$query = "
						UPDATE 
							{$this->tablesTest}  
						SET 
							include_status = :include_status 
						WHERE 
							id_user  = :id_user 
						AND	
							id_test  = :id_test 
						AND	
							id  = :id 
						";
				// массив с переменными
				$params = 	[ 
									'id_user' => $id_user,
									'id_test' => $id_test,
									'id' => $id,
									'include_status' => 1
								];
						 
				// получаем данные о Tests
				$this -> objDatabase -> Query($query, $params, 0, 0); 
				exit;
			}
 
		}
	}

	// получить максимальное значение порядкового номера инфоблока теста  
	private function getMaxStateKeyFromTest(
			$id_user,	// id_user 
			$id_test	// id_test 
	)
	{
				// получим максимальный state_key 
				$query = "
						SELECT 
							MAX(state_key)  
						FROM 
							{$this->tablesTest}  
						WHERE 
							id_test = :id_test 
						AND 
							id_user = :id_user 								
							
						";
				// массив с переменными
				$params = 	[ 
									'id_test' => $id_test,
									'id_user' => $id_user
								];
						 
				// получаем данные о Tests
				$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
				// print_r($res);
				$Max_state_key = $res[0]['MAX(state_key)'];	
				// echo 'Max_state_key '.$Max_state_key.'<br>'; 	
				
				return $Max_state_key;
	}

	// обновляем ВСЕ ЭЛЕМЕНТЫ НА DeActive
	private function setAllOnDeActiveInTest(
			$id_user,	// id_user 
			$id_test	// id_test 
	)
	{
				// обновляем ВСЕ ЭЛЕМЕНТЫ НА DeActive
				$query = "
						UPDATE 
							{$this->tablesTest}  
						SET 
							choice_status = :choice_status 
						WHERE 
							id_user  = :id_user 
						AND	
							id_test  = :id_test  
						";
				// массив с переменными
				$params = 	[ 
									'id_user' => $id_user,
									'id_test' => $id_test, 
									'choice_status' => 'DeActive'
								];
						 
				// получаем данные о Tests
				$this -> objDatabase -> Query($query, $params, 0, 0);
	}


	// получить значение id инфоблока теста choice_status Active
	private function getIdFromTestByActive(
			$id_user,	// id_user 
			$id_test	// id_test 
	)
	{
				// получим максимальный id 
				$query = "
						SELECT 
							id  
						FROM 
							{$this->tablesTest}  
						WHERE 
							id_user = :id_user 		 
						WHERE 
							id_user  = :id_user 
						AND	
							choice_status = :choice_status						
							
						";
				// массив с переменными
				$params = 	[ 
									'id_user' => $id_user,
									'id_test' => $id_test, 
									'choice_status' => 'Active'
								];
						 
				// получаем данные о Tests
				$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
				// print_r($res);
				$id = $res[0]['id'];	
				// echo 'id '.$id.'<br>'; 	
				
				return $id;
	}







    // Вспомогательный метод для обновления всех next_state в тесте
    private function updateAllNextStates($id_test, $id_user) {
        // ИСПРАВЛЕНО: Добавлено "AND type_text != 'Results'"
        // Теперь этот запрос не будет трогать блок результатов.
        $query = "
            UPDATE {$this->tablesTest} 
            SET next_state = state_key + 1 
            WHERE id_test = :id_test 
              AND id_user = :id_user 
              AND type_text != 'Results'";
              
        $params = array('id_test' => $id_test, 'id_user' => $id_user);
        $this->objDatabase->Query($query, $params, 0, 0);
    }


/* // обновить callback_data инфоблока с учетом id текущего созданного нового инфоблока 
public function refreshCallbackdata(
    $id_test,    // id_test
    $id_user     // id_user 
)
{
    // Получаем строку с активным вопросом пользователя
    $MassAllByActiveChoiceStatus = $this->getAllByActiveChoiceStatus($id_user, $id_test);
    
    if (empty($MassAllByActiveChoiceStatus)) {
        return;
    }

    // Получаем ID текущего инфоблока и keyboard_json
    $row = $MassAllByActiveChoiceStatus[0];
    $id = $row['id'];
    $keyboard_json = $row['keyboard_json'];

    // echo 'id ' . $id . '<br>';
    // echo 'keyboard_json ' . $keyboard_json . '<br>';

    // Декодируем клавиатуру
    $keyboard = json_decode($keyboard_json, true);

    if (!isset($keyboard['inline_keyboard'][0])) {
        return; // неверный формат
    }

    // Пересобираем клавиши
    foreach ($keyboard['inline_keyboard'][0] as &$button) {
        // Найдём номер варианта из старого callback_data
		if (preg_match('/^test_' . $id_test . '_id_QuestionVar_score_(\d+)$/', $button['callback_data'], $matches)) {
			$varNumber = $matches[1];

			// Заменяем на новый формат callback_data
			$button['callback_data'] = "test_" . $id_test . "_" . $id . "_QuestionVar_score_" . $varNumber;
		}
    }

    // Кодируем обратно в JSON
    $newKeyboardJson = json_encode($keyboard);

    // Обновляем запись в базе
    $query = "
        UPDATE {$this->tablesTest}
        SET keyboard_json = :keyboardJson
        WHERE id_user = :id_user
          AND id_test = :id_test
          AND choice_status = 'Active'
    ";

    $params = [
        'keyboardJson' => $newKeyboardJson,
        'id_user' => $id_user,
        'id_test' => $id_test
    ];

    $this->objDatabase->Query($query, $params, 0, 0);
} */




 
	/**
     * УДАЛЕНИЕ ВАРИАНТА ОТВЕТА и сдвиг остальных вверх
     */
    public function cleanVar($keyVar, $id_test, $id_user)
    {
        if (empty($keyVar) || empty($id_test) || empty($id_user)) return;

        $res = $this->getAllByActiveChoiceStatus($id_user, $id_test);
        if (empty($res)) return;
        $row = $res[0];

        $varsToUpdate = array();
        $varIndexToRemove = (int)substr($keyVar, 3);

        // Сдвигаем все варианты ответов вверх
        for ($i = $varIndexToRemove; $i < 10; $i++) {
            $varsToUpdate['var' . $i] = $row['var' . ($i + 1)];
        }
        $varsToUpdate['var10'] = json_encode(['text' => '', 'score' => '0']);

        // Собираем SQL-запрос для обновления всех var одним махом
        $query = "UPDATE {$this->tablesTest} SET ";
        $update_parts = [];
        foreach ($varsToUpdate as $key => $value) {
            $update_parts[] = "$key = :$key";
        }
        $query .= implode(', ', $update_parts) . " WHERE id = :id";
        $params = array_merge($varsToUpdate, ['id' => $row['id']]);
        $this->objDatabase->Query($query, $params, 0, 0);

        // Пересобираем клавиатуру
        $this->rebuildKeyboardForQuestion($id_user, $id_test);
    }


	
 
 /**
     * ДОБАВЛЕНИЕ НОВОГО ВАРИАНТА ОТВЕТА к вопросу
     */
    public function AddVar($id_user, $id_test)
    {
        if ($id_user == '' || $id_test == '') return;
        
        $res = $this->getAllByActiveChoiceStatus($id_user, $id_test);
        if (empty($res)) return;
        $row = $res[0];

        $emptyIndex = 0;
        for ($i = 1; $i <= 10; $i++) {
            $varData = json_decode($row["var$i"], true);
            if (empty($varData['text'])) {
                $emptyIndex = $i;
                break;
            }
        }
        if ($emptyIndex === 0) return; // Все 10 вариантов заняты

        $newVar = json_encode(["text" => "Вариант " . $emptyIndex, "score" => "0"]);
        $this->objDatabase->Query("UPDATE {$this->tablesTest} SET var{$emptyIndex} = :newVar WHERE id = :id", ['newVar' => $newVar, 'id' => $row['id']]);

        // Просто пересобираем всю клавиатуру
        $this->rebuildKeyboardForQuestion($id_user, $id_test);
    }







//ОБНОВИТЬ ВАРИАНТ ОТВЕТА ВОПРОСА
/* 
	
	текст вопроса  			typeInput=text					&valueInput=
	текст варианта ответа 	typeInput=var2					&valueInput=2.  
	баллы варианта ответа	typeInput=Score.var2			&valueInput=2
	текст кнопки 			typeInput=textBtn.var2			&valueInput=1 
	Callback 				typeInput=textCallback.var2		&valueInput=1 
	

	// в каком виде должна собираться клавиатура в адаптированном варианте 
	// к примеру получили text текст кнопки, получили колбек дата и получили как собрать клавиатуру 
	// это значит, что текст кнопки колбекдата и кнопки - эти элементы совмещены и они определяют кейбоард 


$keyboard = [
    'inline_keyboard' => [
        [
            ['text' => '1', 'callback_data' => '1'],
            ['text' => '2', 'callback_data' => '2'],
            ['text' => '3', 'callback_data' => '3'],
            ['text' => '4', 'callback_data' => '4'],
            ['text' => '5', 'callback_data' => '5'],
        ]
    ]
];
*/

 /**
 * ГЛАВНЫЙ МЕТОД ОБНОВЛЕНИЯ СУЩЕСТВУЮЩЕГО ШАГА
 */
public function updateTestsInputs($id_test, $id_user, $typeInput, $valueInput)
{
    if(empty($id_test) || empty($id_user) || !isset($typeInput)) {
        return;
    }

    // Получаем данные АКТИВНОГО для редактирования шага
    $res = $this->getAllByActiveChoiceStatus($id_user, $id_test);
    if (empty($res)) return;
    $row = $res[0];
    $block_id = $row['id'];

    // 1. Обновление текста вопроса
    if ($typeInput === 'text') {
        $this->objDatabase->Query("UPDATE {$this->tablesTest} SET text = :val WHERE id = :id", ['val' => $valueInput, 'id' => $block_id]);
    }
    // 2. Обновление текста варианта ответа
    elseif (preg_match('/^var([1-9]|10)$/', $typeInput, $matches)) {
        $varName = $matches[0];
       $varData = json_decode($row[$varName], true);
if (!$varData) { // Если JSON пустой или некорректный
    $varData = ['text' => '', 'score' => 0];
}
        $varData['text'] = $valueInput;
        $this->objDatabase->Query("UPDATE {$this->tablesTest} SET {$varName} = :val WHERE id = :id", ['val' => json_encode($varData), 'id' => $block_id]);
    }
    // 3. Обновление БАЛЛОВ за вариант ответа
    elseif (preg_match('/^Score\.(var([1-9]|10))$/', $typeInput, $matches)) {
        $varName = $matches[1];
$varData = json_decode($row[$varName], true);
if (!$varData) { // Если JSON пустой или некорректный
    $varData = ['text' => '', 'score' => 0];
}
        $varData['score'] = $valueInput;
        $this->objDatabase->Query("UPDATE {$this->tablesTest} SET {$varName} = :jsonVar WHERE id = :id", ['jsonVar' => json_encode($varData), 'id' => $block_id]);
        $this->rebuildKeyboardForQuestion($id_user, $id_test); // Пересобираем клавиатуру
    }
    // 4. Обновление ТЕКСТА КНОПКИ
    elseif (preg_match('/^textBtn\.(var([1-9]|10))$/', $typeInput, $matches)) {
        $varName = $matches[1];
        $buttonIndex = (int)substr($varName, 3) - 1;

        $keyboard = json_decode($row['keyboard_json'], true);
        if (isset($keyboard['inline_keyboard'][0][$buttonIndex])) {
            $keyboard['inline_keyboard'][0][$buttonIndex]['text'] = $valueInput;
            $this->updateKeyboardOnly($block_id, json_encode($keyboard, JSON_UNESCAPED_UNICODE));
        }
    }
    
    // В конце всегда пересобираем message_text, чтобы отобразить все изменения
    $this->formMessageText($id_user, $id_test);
}


	// сформируем и обновим текст сообщения message_text 
	public function formMessageText(
				$id_user,		// id_user
				$id_test		// id_test 
	)
	{
		//echo 'id_user: ' . $id_user . '<br>';
		//echo 'id_test: ' . $id_test . '<br>';
		
		
		// получим массив активно выбранного вопроса 
		$res = $this -> getAllByActiveChoiceStatus(
				$id_user,		// id_user
				$id_test		// id_test 
		);
		
	/* 	echo '<pre>';
		print_r($row);
		echo '<pre>'; */
		
		$row = $res[0];
		
		
		// Исходные данные из строки таблицы (например, $row из mysqli_fetch_assoc)
		$text = $row['text']; // основной текст вопроса
		$message_text = $text . "\n\n"; // начало message_text

		// Перебираем варианты от var1 до var10
		for ($i = 1; $i <= 10; $i++) {
			$varKey = 'var' . $i;

			if (!empty($row[$varKey])) {
				$decoded = json_decode($row[$varKey], true); // преобразуем JSON в массив

				// Если есть ключ 'text' и он не пустой — добавляем в message_text
				if (!empty($decoded['text'])) {
					$message_text .= $decoded['text'] . "\n";
				}
			}
		}

		// Удаляем лишние пробелы в конце (если надо)
		$message_text = trim($message_text);
		
		// echo 'message_text: ' . $message_text . '<br>';
				// Обновляем 
				$query = "
					UPDATE {$this->tablesTest}
					SET message_text = :message_text 
					WHERE id_user = :id_user
					  AND id_test = :id_test
					  AND choice_status = 'Active'
				";

				$params = [
					'message_text' => $message_text, 
					'id_user' => $id_user,
					'id_test' => $id_test
				];

				// Выполняем SQL-запрос
				$this->objDatabase->Query($query, $params, 0, 0);			

	}

// Добавьте этот метод в ваш класс Test

/**
 * Проверяет, существует ли уже ответ на данный вопрос в данной попытке.
 * Это нужно для защиты от дублирования записей при двойном клике на кнопку.
 *
 * @param int $module_id ID теста
 * @param int $chat_id ID чата пользователя
 * @param int|string $state_key Порядковый номер шага (вопроса)
 * @param int $num_try Номер текущей попытки
 *
 * @return bool True, если ответ уже есть, иначе false.
 */
 public function isAnswerExists($module_id, $chat_id, $state_key, $num_try)
    {
        if (empty($module_id) || empty($chat_id) || !isset($state_key) || empty($num_try)) {
            return true;
        }
        $query = "SELECT COUNT(*) as count FROM {$this->test_history_answers} WHERE module_id = :module_id AND chat_id = :chat_id AND state_key = :state_key AND num_try = :num_try";
        $params = ['module_id' => $module_id, 'chat_id' => $chat_id, 'state_key' => $state_key, 'num_try' => $num_try];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        return (!empty($res) && $res[0]['count'] > 0);
    }


// ДОБАВЬТЕ ЭТИ ТРИ НОВЫХ МЕТОДА В КЛАСС Test

/**
 * 1. Считает общее количество завершенных попыток для данного теста у пользователя.
 */
public function getTotalTriesCount($module_id, $chat_id)
    {
        if (empty($module_id) || empty($chat_id)) return 0;
        $query = "SELECT COUNT(DISTINCT num_try) as total_tries FROM {$this->historyHistoryTry} WHERE module_id = :module_id AND chat_id = :chat_id";
        $params = ['module_id' => $module_id, 'chat_id' => $chat_id];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        return !empty($res[0]['total_tries']) ? (int)$res[0]['total_tries'] : 0;
    }

/**
 * 2. Считает средний процент прохождения по всем завершенным попыткам.
 */
 public function getAverageScorePercent($module_id, $chat_id)
    {
        if (empty($module_id) || empty($chat_id)) return 0;
        $query = "SELECT AVG(score_try) as avg_score FROM {$this->historyHistoryTry} WHERE module_id = :module_id AND chat_id = :chat_id AND type_system_score = 'percent'";
        $params = ['module_id' => $module_id, 'chat_id' => $chat_id];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        return !empty($res[0]['avg_score']) ? round((float)$res[0]['avg_score']) : 0;
    }

/**
 * Собирает статистику ошибок, сортирует по убыванию процента
 * и извлекает только вопрос из полного текста.
 * @return string - Готовая строка для вывода в сообщении.
 */
public function getErrorStatsByQuestion($module_id, $chat_id)
{
    if (empty($module_id) || empty($chat_id)) {
        return '';
    }
    
    // 1. Получаем сырые данные из БД, как и раньше
    $query = "SELECT text_info_block, COUNT(*) as total_answers, SUM(CASE WHEN score = 0 THEN 1 ELSE 0 END) as error_count FROM {$this->test_history_answers} WHERE module_id = :module_id AND chat_id = :chat_id AND type_text = 'QuestionVar' GROUP BY id_info_block, text_info_block HAVING error_count > 0 ORDER BY error_count DESC";
    $params = array('module_id' => $module_id, 'chat_id' => $chat_id);
    $res = $this->objDatabase->Query($query, $params, 1);

    if (empty($res)) {
        return "🎉 Вы не допустили ни одной ошибки за все время!";
    }
    
    // 2. Создаем промежуточный массив для сортировки
    $error_data = array();
    foreach ($res as $row) {
        // Извлекаем чистый вопрос (первую строку)
        $clean_text = strip_tags($row['text_info_block']);
        $lines = explode("\n", $clean_text);
        $question_only = isset($lines[0]) ? trim($lines[0]) : '';
        
        // Считаем процент ошибок
        $error_percent = 0;
        if ($row['total_answers'] > 0) {
            $error_percent = round(($row['error_count'] / $row['total_answers']) * 100);
        }

        // Добавляем данные в массив
        if (!empty($question_only)) {
             $error_data[] = array(
                'question_text' => $question_only,
                'percent' => $error_percent
            );
        }
    }

    // 3. Сортируем массив по полю 'percent' в порядке убывания
    // Используем для этого анонимную функцию (совместимо с PHP 5.3+)
    usort($error_data, function($a, $b) {
        if ($a['percent'] == $b['percent']) {
            return 0;
        }
        return ($a['percent'] < $b['percent']) ? 1 : -1;
    });

    // 4. Формируем финальный отчет из отсортированного массива
    $error_report = "<b>Статистика ошибок по вопросам:</b>\n";
    foreach ($error_data as $error_item) {
        // Экранируем текст вопроса перед выводом
        $question_escaped = htmlspecialchars($error_item['question_text'], ENT_QUOTES, 'UTF-8');
        
        // Формируем строку с эмодзи-индикатором
        $indicator = '🔹';
        if ($error_item['percent'] >= 75) {
            $indicator = '🟥'; // Очень частая ошибка
        } elseif ($error_item['percent'] >= 40) {
            $indicator = '🟧'; // Частая ошибка
        } elseif ($error_item['percent'] >= 20) {
            $indicator = '🟨'; // Средняя
        }

        $error_report .= "{$indicator} <code>{$error_item['percent']}%</code> — \"{$question_escaped}\"\n";
    }

    return trim($error_report);
}


	 
// Замените этот метод в Test.php
public function getMaxNumTry($module_id, $chat_id)
{
    if (!empty($module_id) && !empty($chat_id)) {
        // ИЩЕМ В ТАБЛИЦЕ ЗАВЕРШЕННЫХ ПОПЫТОК!
        $query = "SELECT MAX(num_try) as max_try FROM {$this->historyHistoryTry} WHERE module_id = :module_id AND chat_id = :chat_id";
        $params = array('module_id' => $module_id, 'chat_id' => $chat_id);
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        if (!empty($res) && isset($res[0]['max_try'])) {
            return (int)$res[0]['max_try'];
        }
    }
    return 0; // Если завершенных попыток еще нет, вернем 0.
}

	 /**
     * Сохраняет ответ на вопрос с вариантами.
     * Содержит логику перезаписи ответа, если пользователь меняет мнение.
     */
    public function saveVarAnswerTestInHistoryTest($id_bot, $id_user, $id_scenario, $module_key, $module_id, $type_text, $id_info_block, $chat_id, $state_key, $answer, $score, $num_try)
    {
        if ($type_text !== 'QuestionVar' || empty($id_bot) || empty($id_user) || empty($module_id) || empty($chat_id) || !isset($state_key) || empty($num_try)) {
            return;
        }
            
        // Получаем текст вопроса и текст ответа для сохранения в историю
        $res = $this->objDatabase->Query("SELECT * FROM {$this->tablesTest} WHERE id = :id", ['id' => $id_info_block], 1, 1);
        if(empty($res)) return; // Защита, если шаг был удален

        $text_info_block = $res[0]['message_text'];
        $answerMass = json_decode($res[0]['var' . $answer]);
        $text_answer = (is_object($answerMass) && isset($answerMass->text)) ? $answerMass->text : '';

        $query = "INSERT INTO {$this->test_history_answers} (id_bot, id_user, id_scenario, module_key, module_id, type_text, id_info_block, chat_id, state_key, text_info_block, text_answer, answer, score, date_time_created, num_try)
                  VALUES (:id_bot, :id_user, :id_scenario, :module_key, :module_id, :type_text, :id_info_block, :chat_id, :state_key, :text_info_block, :text_answer, :answer, :score, :date_time_created, :num_try)";
        
        $params = [
            'id_bot' => $id_bot, 'id_user' => $id_user, 'id_scenario' => $id_scenario, 'module_key' => $module_key, 
            'module_id' => $module_id, 'type_text' => $type_text, 'id_info_block' => $id_info_block, 'chat_id' => $chat_id, 
            'state_key' => $state_key, 'text_info_block' => $text_info_block, 'text_answer' => $text_answer, 
            'answer' => $answer, 'score' => $score, 'date_time_created' => date('Y-m-d H:i:s'), 'num_try' => $num_try
        ];
            
        $this->objDatabase->Query($query, $params, 0, 0);
    }


public function countNumTry($module_id, $chat_id)
    {
        $max_try = $this->getMaxNumTry($module_id, $chat_id);
        return $max_try + 1;
    }
	
	
// ДОБАВЬТЕ ЭТОТ НОВЫЙ МЕТОД В КЛАСС Test

/**
 * Проверяет, завершена ли указанная попытка.
 * Попытка считается завершенной, если в истории есть запись с типом 'Results'
 * (которая создается методом calculateTestResults в таблице test_history_try).
 *
 * @param int $module_id ID теста
 * @param int $chat_id ID чата
 * @param int $num_try Номер проверяемой попытки
 * @return bool True, если попытка завершена, иначе false.
 */
public function isTryFinished($module_id, $chat_id, $num_try)
{
    if (empty($module_id) || empty($chat_id) || empty($num_try)) {
        return false;
    }
    
    $query = "SELECT COUNT(*) as count FROM {$this->historyHistoryTry} WHERE module_id = :module_id AND chat_id = :chat_id AND num_try = :num_try";
    $params = array('module_id' => $module_id, 'chat_id' => $chat_id, 'num_try' => $num_try);
    $res = $this->objDatabase->Query($query, $params, 1, 1);
    
    // Возвращаем true, если найдена хотя бы одна запись (count > 0)
    return (!empty($res) && $res[0]['count'] > 0);
}
    /**
     * Удаляет ответы пользователя для указанной попытки.
     * Может удалить либо всю историю попытки, либо ответ на конкретный вопрос.
     *
     * @param int $module_id    ID теста
     * @param int $chat_id      ID чата
     * @param int $num_try      Номер очищаемой попытки
     * @param int|null $state_key  (Опционально) ID шага, если нужно удалить только один ответ
     */
    public function clearTryHistory($module_id, $chat_id, $num_try, $state_key = null)
    {
        if (empty($module_id) || empty($chat_id) || empty($num_try)) {
            return;
        }

        $query = "DELETE FROM {$this->test_history_answers} WHERE module_id = :module_id AND chat_id = :chat_id AND num_try = :num_try";
        
        $params = array(
            'module_id' => $module_id, 
            'chat_id'   => $chat_id, 
            'num_try'   => $num_try
        );
        
        // Если указан state_key, добавляем условие для удаления только одного ответа
        if ($state_key !== null) {
            $query .= " AND state_key = :state_key";
            $params['state_key'] = $state_key;
        }
        
        $this->objDatabase->Query($query, $params, 0, 0);
    }	

	// создаем пустую строку и в нее кладем num_try по module_id chat_id
	public function insertEmptyOneRecordForNumTry(
			$current_state,// current_state
			$module_id,	// module_id
			$chat_id,	// id_test
			$num_try	// num_try
	)
	{
		// проверяем все данные 
		if(  
				$current_state != '' &&
				$module_id != '' && 
				$chat_id != '' && 
				$num_try != ''   
		)
		{	
							// добавляем строку в бд с типом type_text QuestionVar
					$query = "
								INSERT INTO 
										{$this->test_history_answers} 
										(     
											state_key,   
											module_id,
											chat_id,
											num_try,
											date_time_created
										)		
								VALUES 
										(  
											:state_key,
											:module_id,   
											:chat_id,
											:num_try,
											:date_time_created
										)					 
								";
					// массив с переменными
					$params = 	[        
											'module_id' => $module_id, 
											'state_key' => $state_key,      
											'chat_id' => $chat_id, 
											'num_try' => $num_try,
											'date_time_created' => date('Y-m-d H:i:s')
										];
								 
					// получаем данные о Tests
					$this -> objDatabase -> Query($query, $params, 0, 0);				
		}		
	}	
	

/**
     * Сохраняет текстовый ответ. Score всегда NULL.
     */
    public function saveNotVarAnswerTestInHistoryTest($id_bot, $id_user, $id_scenario, $module_key, $module_id, $chat_id, $current_state_key, $type_text, $id_info_block, $text_info_block, $user_answer, $num_try)
    {
        if ($this->isAnswerExists($module_id, $chat_id, $current_state_key, $num_try)) {
            return;
        }
        if (empty($module_id) || empty($chat_id) || empty($user_answer)) {
            return;
        }
        $query = "INSERT INTO {$this->test_history_answers} (id_bot, id_user, id_scenario, module_key, module_id, chat_id, type_text, id_info_block, state_key, text_info_block, text_answer, score, answer, num_try, date_time_created)
                  VALUES (:id_bot, :id_user, :id_scenario, :module_key, :module_id, :chat_id, :type_text, :id_info_block, :state_key, :text_info_block, :text_answer, :score, :answer, :num_try, :date_time_created)";
        $params = ['id_bot' => $id_bot, 'id_user' => $id_user, 'id_scenario' => $id_scenario, 'module_key' => $module_key, 'module_id' => $module_id, 'chat_id' => $chat_id, 'type_text' => $type_text, 'id_info_block' => $id_info_block, 'state_key' => $current_state_key, 'text_info_block' => $text_info_block, 'text_answer' => $user_answer, 'score' => null, 'answer' => null, 'num_try' => $num_try, 'date_time_created' => date('Y-m-d H:i:s')];
        $this->objDatabase->Query($query, $params, 0, 0);
    }
		

	// получить количество элементов в тесте 
	public function getCountInfoBlockInTest(
		$id_test //
	)
	{
		// проверяем  
		if( $id_test != '')
		{	
			// получаем id (idinfoblock)
			// запрос в бд
			$query = "
						SELECT 
							COUNT(*)
						FROM 
							{$this->tablesTest}  
						WHERE 
							id_test = :id_test   
						";
			// массив с переменными
			$params = 	[ 'id_test' => $id_test ];
						 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			$count = $res[0]['COUNT(*)'];		
			
			return $count;
		}		
	}


	
// Генерация прогресс-бара в процентах, максимум 10 квадратов
	public function generateProgressBar(
			$current_step, // Номер шага, на котором СЕЙЧАС находится пользователь
			$id_test
	) 
	{
		// Общее количество шагов в тесте
		$total = $this->getCountInfoBlockInTest($id_test);

		// Защита от деления на 0
		if ($total == 0) {
			return ''; // Просто возвращаем пустую строку, если в тесте нет шагов
		}
        
        // --- ГЛАВНОЕ ИЗМЕНЕНИЕ ---
        // Прогресс - это количество ПРОЙДЕННЫХ шагов.
        // Если мы на шаге 1, пройдено 0. Если на шаге 2, пройден 1.
        // Поэтому отнимаем 1 от текущего шага.
        $steps_completed = $current_step - 1;

        // Гарантируем, что количество пройденных шагов не может быть отрицательным
        if ($steps_completed < 0) {
            $steps_completed = 0;
        }

		// Гарантируем, что текущий прогресс не больше общего
		$steps_completed = min($steps_completed, $total);

		// Вычисляем процент выполнения (0-100)
		$percent = round(($steps_completed / $total) * 100);

		// Преобразуем процент в количество заполненных блоков (0-10)
		$filledBlocks = round($percent / 10); // Просто делим на 10, это то же самое

		// Гарантируем максимум 10 блоков
		$filledBlocks = min($filledBlocks, 10);

		// Строим строку прогресс-бара
		$filled = str_repeat('🟩', $filledBlocks);
		$empty = str_repeat('⬜️', 10 - $filledBlocks);

		return "$filled$empty ({$percent}%)";
	}



     /**
     * ДИНАМИЧЕСКИЙ ВЫХОД ИЗ ТЕСТА
     * Устанавливает, на какой шаг сценария вернется пользователь после теста.
     */
    public function setResultsReturnPath($id_test, $return_target_state_key)
    {
        $query = "SELECT * FROM {$this->tablesTest} WHERE id_test = :id_test AND type_text = 'Results' LIMIT 1";
        $params = ['id_test' => (int)$id_test];
        $resultsBlock = $this->objDatabase->Query($query, $params, 1, 1);

        if (empty($resultsBlock) || !isset($resultsBlock[0]['keyboard_json'])) {
            return false;
        }

        $block = $resultsBlock[0];
        $id_scenario = $block['id_scenario'];
        $keyboard = json_decode($block['keyboard_json'], true);

        if (!isset($keyboard['inline_keyboard'])) {
            return false;
        }

        $newTargetState = !empty($return_target_state_key) ? $return_target_state_key : 'start';
        $keyboardUpdated = false;
        
        foreach ($keyboard['inline_keyboard'] as &$row) {
            foreach ($row as &$button) {
                if (isset($button['callback_data']) && strpos($button['callback_data'], '||Sc:') !== false) {
                    $parts = explode('||', $button['callback_data']);
                    $sourceAndPayload = $parts[0] . '||';
                    $newTarget = "Sc:{$id_scenario}:{$newTargetState}";
                    $button['callback_data'] = $sourceAndPayload . $newTarget;
                    $keyboardUpdated = true;
                    break 2;
                }
            }
        }

        if ($keyboardUpdated) {
            $this->updateKeyboardOnly($block['id'], json_encode($keyboard, JSON_UNESCAPED_UNICODE));
        }

        return $keyboardUpdated;
    }






}
	
	
	
	






















	