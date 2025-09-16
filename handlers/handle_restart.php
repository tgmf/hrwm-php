<?php
function handle_restart($update, $fsm)
{
    $bot = new objtgbot(BOT_TOKEN);
    $pdo = $fsm->getPdo();
    $chat_id = $fsm->getChatId();
    $user_id = $fsm->user_id;

    // 1. Удаляем предыдущие ответы пользователя
    $stmt = $pdo->prepare("DELETE FROM db_qualification_candidate_answers WHERE UserId = :user_id");
    $stmt->execute(['user_id' => $user_id]);

    // 2. Обнуляем состояние
    $fsm->setState('start');

    // 3. Ответ на callback — убирает "часики"
    if (isset($update['callback_query']['id'])) {
        $bot->answerCallbackQuery($update['callback_query']['id']);
    }

    // 4. Получаем message_id, в который вставим первый вопрос
    $message_id = $update['callback_query']['message']['message_id'];

    // 5. Создаём фейковое сообщение (требуется для handle_start)
    $fake_update = [
        'message' => [
            'chat' => ['id' => $chat_id],
            'from' => ['id' => $user_id]
        ]
    ];

    // 6. Запускаем анкету, сразу редактируя предыдущее сообщение
    require_once(__DIR__ . '/handle_start.php');
    handle_start($fake_update, $fsm, $message_id);
}

