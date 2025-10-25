<?php
// Устанавливаем заголовок для ответа в браузер, чтобы указать правильную кодировку для текста
header('Content-Type: text/html; charset=utf-8');

// Подключаем необходимые файлы конфигурации и классов для работы с ботом и базой данных
require_once(__DIR__ . '/../config.php');  // подключаем конфигурационный файл
require_once(__DIR__ . '/../classes/bot.php');  // подключаем класс для работы с Telegram API
require_once(__DIR__ . '/../classes/db.php');   // подключаем класс для работы с базой данных

// Функция для обработки ответа пользователя
function handle_answer($update, $fsm)
{
    // Создаем объекты для работы с ботом и базой данных
    $bot = new objtgbot(BOT_TOKEN);  // объект бота, токен берется из конфигурации
    $data = new objData(DB_HOST, DB_NAME, DB_USER, DB_PASS);  // объект для работы с базой данных, параметры подключения берутся из конфигурации
    $pdo = $data->pdo;  // получаем объект PDO для работы с базой данных

    // Получаем ID пользователя и чат ID из состояния конечного автомата
    $user_id =$fsm->getUserId();
    $chat_id =$fsm->getChatId();
    $first_name =$fsm->getFirstName();
    $last_name =$fsm->getLastName();
    $username =$fsm->getUsername();

    // Проверяем, есть ли данные в callback_query
    if (!isset($update['callback_query']['data'])) {
        // Если данных нет, отправляем ошибку
        $bot->sendMessage($chat_id, "❗ Ошибка: не получен callback_data");
        return;  // выходим из функции
    }

    // Извлекаем данные из callback_query
    $callback_data = $update['callback_query']['data'];  
    // Отправляем ответ на callback_query (позволяет убрать индикатор загрузки у кнопки)
    $bot->answerCallbackQuery($update['callback_query']['id']);
    // Получаем ID сообщения, с которым работаем
    $message_id = $update['callback_query']['message']['message_id'];

    // Используем регулярное выражение, чтобы извлечь данные вопроса и варианта ответа
    if (preg_match('/^answer_(\d+)_(\d+)$/', $callback_data, $matches)) {
        // Преобразуем данные в целые числа
        $question_serial = intval($matches[1]);  // номер вопроса
        $variant_number = intval($matches[2]);  // номер варианта ответа

        // Запрос к базе данных для получения текста вопроса по SerialNumber
        $stmt = $pdo->prepare("SELECT * FROM db_qualification_candidate WHERE SerialNumber = :SerialNumber");
        $stmt->execute(['SerialNumber' => $question_serial]);  // выполняем запрос с параметром SerialNumber
        $question = $stmt->fetch(PDO::FETCH_ASSOC);  // получаем ответ из базы данных

        // Проверяем, есть ли вопрос и нужный вариант ответа
        if (!$question || empty($question['Var' . $variant_number])) {
            // Если нет вопроса или ответа, выводим ошибку
            $bot->sendMessage($chat_id, "❗ Ошибка: не удалось найти текст ответа.");
            return;  // выходим из функции
        }

        // Извлекаем текст ответа
        $answer_text = $question['Var' . $variant_number];

        // Проверяем, отвечал ли уже пользователь на этот вопрос
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM db_qualification_candidate_answers 
            WHERE UserId = :user_id AND IdQuestion = :question_id
        ");
        $stmt->execute([
            'user_id' => $user_id,
            'question_id' => $question_serial
        ]);
        // Если ответа нет, вставляем его в базу данных
        if ($stmt->fetchColumn() == 0) {
            $stmt = $pdo->prepare("
                INSERT INTO db_qualification_candidate_answers (UserId, IdQuestion, Answer, IdAnswer, Question, CreatedDateTime)
                VALUES (:user_id, :question_id, :answer, :IdAnswer, :Question, :CreatedDateTime)
            ");
            $stmt->execute([
                'user_id' => $user_id,
                'question_id' => $question_serial,
                'answer' => $answer_text,
                'IdAnswer' => $variant_number,
                'Question' => $question['Question'],
                'CreatedDateTime' => date('Y-m-d H:i:s')
            ]);
        }

        // Запрос для получения следующего вопроса, на который пользователь еще не ответил
        $stmt = $pdo->prepare("
            SELECT * FROM db_qualification_candidate
            WHERE SerialNumber NOT IN (
                SELECT IdQuestion FROM db_qualification_candidate_answers WHERE UserId = :user_id
            )
            ORDER BY SerialNumber ASC
            LIMIT 1
        ");
        $stmt->execute(['user_id' => $user_id]);
        // Извлекаем следующий вопрос
        $next_question = $stmt->fetch(PDO::FETCH_ASSOC);

// Если следующий вопрос есть
if ($next_question) {
    // Обновляем состояние конечного автомата
    $fsm->setNextQuestionState($next_question['SerialNumber']);

    // Получаем общее количество вопросов в базе
    $total_questions = $pdo->query("SELECT COUNT(*) FROM db_qualification_candidate")->fetchColumn();

    // Получаем количество ответов пользователя
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM db_qualification_candidate_answers WHERE UserId = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $answered_count = $stmt->fetchColumn();

    // Генерируем прогресс-бар
    $bar_length = 10;
    $filled_length = ($total_questions > 0) ? round(($answered_count / $total_questions) * $bar_length) : 0;

    // Строим строку прогресс-бара
    $progress_bar = str_repeat('🟩', $filled_length) . str_repeat('⬜', $bar_length - $filled_length);
    $progress_text = "$progress_bar ($answered_count из $total_questions)";

    // Формируем текст следующего вопроса
    $text = "$progress_text\n\n";

    // Добавляем Story перед вопросом, если оно есть
    if (!empty($next_question['Story'])) {
        $text .= "{$next_question['Story']}\n\n";  // добавляем сторителлинг перед вопросом
    }

    // Добавляем сам вопрос
    $text .= "*{$next_question['Question']}*\n\n";

    // Добавляем варианты ответов
    for ($i = 1; $i <= 10; $i++) {
        if (!empty($next_question['Var' . $i])) {
            $text .= "$i. {$next_question['Var' . $i]}\n\n";
        }
    }

    // Формируем клавиатуру с кнопками для ответов
    $keyboard = ['inline_keyboard' => [[]]];
    for ($i = 1; $i <= 10; $i++) {
        if (!empty($next_question['Var' . $i])) {
            $keyboard['inline_keyboard'][0][] = [
                'text' => (string)$i,
                'callback_data' => 'answer_' . $next_question['SerialNumber'] . '_' . $i
            ];
        }
    }

    // Логируем отправляемое сообщение (опционально)
    file_put_contents('log.txt', "chat_id: $chat_id, message_id: $message_id, text:\n$text\n", FILE_APPEND);

    // Пытаемся отредактировать сообщение с новым вопросом
    try {
        $bot->editMessageText($chat_id, $message_id, $text, $keyboard);
    } catch (Exception $e) {
        // Если произошла ошибка при редактировании сообщения, записываем ошибку в лог
        file_put_contents('log.txt', "❗ Ошибка при редактировании сообщения: " . $e->getMessage() . "\n", FILE_APPEND);
    }
	
} else {
            // Если вопросов больше нет, меняем состояние конечного автомата
            $fsm->setState('done');
            // Отправляем сообщение с благодарностью и кнопкой для повторного прохождения анкеты 
            $keyboard = 
			[
                'inline_keyboard' => [
					[
						['text' => '📅 Выбрать дату и время собеседования', 'callback_data' => 'schedule']
					],
					[
						['text' => '🔁 Пройти анкету заново', 'callback_data' => 'restart']
					]
				]
            ];
			
			$TextMessage = "🟩🟩🟩🟩🟩🟩🟩🟩🟩🟩\n\n" .
						   "✅ *$first_name, анкета успешно пройдена!*\n" .
						   "Выберите, пожалуйста, одно из следующих действий:\n\n" .
						   "*Выбрать дату и время собеседования* — чтобы перейти к следующему шагу.\n\n" .
						   "*Пройти анкету заново* — если вы хотите изменить ответы.";			
			
            $bot->editMessageText($chat_id, $message_id, $TextMessage, $keyboard);
        }

    } else {
        // Если формат данных неверный, выводим ошибку
        $bot->sendMessage($chat_id, "❗ Ошибка: неверный формат данных.");
    }
}
