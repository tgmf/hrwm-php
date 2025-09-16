<?php
file_put_contents('log_update.txt', print_r($update, true));

function handle_start($update, $fsm, $message_id = null)
{
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    // Подключаем объекты для работы с ботом и базой данных
    $bot = new objtgbot(BOT_TOKEN);
    $data = new objData(DB_HOST, DB_NAME, DB_USER, DB_PASS);
    $pdo  = $data->pdo;

    // Получаем информацию о пользователе
    $user_id = $fsm->getUserId();
    $chat_id = $fsm->getChatId();
    $first_name = $fsm->getFirstName();
    $last_name = $fsm->getLastName();
    $username = $fsm->getUsername();

    // Проверяем, есть ли пользователь в таблице users
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);

    // Если нет — добавляем пользователя
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $stmt = $pdo->prepare("
            INSERT INTO users (user_id, chat_id, first_name, last_name, username) 
            VALUES (:user_id, :chat_id, :first_name, :last_name, :username)
        ");
        $stmt->execute([
            'user_id' => $user_id,
            'chat_id' => $chat_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'username' => $username
        ]);
    }

    // Получаем первый вопрос
    $stmt = $pdo->query("SELECT * FROM db_qualification_candidate ORDER BY SerialNumber ASC LIMIT 1");
    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$question) {
        $bot->sendMessage($chat_id, "❗ Вопросы не найдены.");
        return;
    }

    // Сохраняем состояние как номер вопроса
    $fsm->setState('question_' . $question['SerialNumber']);

    // Считаем общее количество вопросов
    $stmt = $pdo->query("SELECT COUNT(*) FROM db_qualification_candidate");
    $total_questions = $stmt->fetchColumn();

    // Считаем, сколько пользователь уже ответил
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM db_qualification_candidate_answers WHERE UserId = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $answered_count = $stmt->fetchColumn();

    // Генерируем прогресс-бар
    $progress_bar = '';
    $bar_length = 10;
    $filled_length = round(($answered_count / $total_questions) * $bar_length);

    for ($i = 0; $i < $bar_length; $i++) {
        $progress_bar .= $i < $filled_length ? '🟩' : '⬜';
    }

    $progress_text = "$progress_bar ($answered_count из $total_questions)";

    // Начинаем собирать текст сообщения
    $text = "$progress_text\n\n";

    // Добавляем стори, если оно есть
    if (!empty($question['Story'])) {
        $text .= "{$question['Story']}\n\n";
    }

    // Добавляем сам вопрос
    $text .= "*{$question['Question']}*\n\n";

    // Добавляем варианты ответов
    for ($i = 1; $i <= 10; $i++) {
        if (!empty($question['Var' . $i])) {
            $text .= "{$i}. {$question['Var' . $i]}\n\n";
        }
    }

    // Создаём inline-кнопки с номерами ответов
    $keyboard = ['inline_keyboard' => [[]]];
    for ($i = 1; $i <= 10; $i++) {
        if (!empty($question['Var' . $i])) {
            $keyboard['inline_keyboard'][0][] = [
                'text' => (string)$i,
                'callback_data' => 'answer_' . $question['SerialNumber'] . '_' . $i
            ];
        }
    }

    // Отправляем или редактируем сообщение
    if ($message_id) {
        $bot->editMessageText($chat_id, $message_id, $text, $keyboard);
    } else {
        $bot->sendMessage($chat_id, $text, $keyboard);
    }
}
