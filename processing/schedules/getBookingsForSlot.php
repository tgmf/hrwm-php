<?php
// getBookingsForSlot.php - Статистика, Баллы, Даты, Попытки

header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';

// Inject database dependencies
$objHistory->getObjDatabase($objData);

$objSession->startSession();
if (!isset($_SESSION['login'])) {
    http_response_code(403);
    echo '<div class="p-3 text-danger">Доступ запрещен.</div>';
    exit;
}
$id_user_admin = $_SESSION['id_user'];

$slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;
if (empty($slot_id)) {
    http_response_code(400);
    echo '<div class="p-3 text-warning">Не передан ID слота.</div>';
    exit;
}

$pdo = $objData->getPDO();

try {
    $query_bookings = "
        SELECT 
            b.id AS booking_id, b.booking_time, b.chat_id,
            s.first_name, s.last_name, s.user_name, s.phone,
            sch.id_scenario,
            sch.id AS id_schedule,
            sc.id_bot
        FROM 
            schedule_bookings b
        JOIN 
            subscribers s ON b.chat_id = s.chat_id
        JOIN 
            schedule_slots sl ON b.id_slot = sl.id
        JOIN 
            schedules sch ON sl.id_schedule = sch.id
        JOIN
            scenarios sc ON sch.id_scenario = sc.id_scenario
        WHERE 
            b.id_slot = :slot_id
            AND b.status = 'active'
            AND sch.id_user = :id_user_admin
        GROUP BY b.id
        ORDER BY b.booking_time ASC
    ";

    $stmt_bookings = $pdo->prepare($query_bookings);
    $stmt_bookings->execute(array(
        ':slot_id' => $slot_id,
        ':id_user_admin' => $id_user_admin
    ));
    $bookings = $stmt_bookings->fetchAll(PDO::FETCH_ASSOC);

    if (empty($bookings)) {
        echo '<div class="d-flex flex-column justify-content-center align-items-center h-100 text-center text-muted p-5">
                <i class="fa-solid fa-check-circle fa-2x mb-3 text-success"></i>
                <p>На этот слот еще никто не записался.</p>
              </div>';
        exit;
    }
    
    foreach ($bookings as $booking) {
        
        $first_name = isset($booking['first_name']) ? $booking['first_name'] : '';
        $last_name = isset($booking['last_name']) ? $booking['last_name'] : '';
        $user_name = isset($booking['user_name']) ? $booking['user_name'] : '';
        $phone = isset($booking['phone']) ? $booking['phone'] : '';

        $full_name = trim($first_name . ' ' . $last_name);
        if (empty($full_name)) {
            $full_name = !empty($user_name) ? $user_name : 'Пользователь ' . $booking['chat_id'];
        }
        $username_link = !empty($user_name) ? '<a href="https://t.me/' . htmlspecialchars($user_name) . '" target="_blank">@' . htmlspecialchars($user_name) . '</a>' : 'не указан';
        
        // ИЗМЕНЕНИЕ: Получаем статистику по отменами и переносам
        $stats = null;
        if (!empty($booking['id_schedule'])) {
            $query_stats = "
                SELECT cancellation_count, reschedule_count, last_updated
                FROM user_schedule_stats
                WHERE chat_id = :chat_id AND id_schedule = :id_schedule
                LIMIT 1
            ";
            $stmt_stats = $pdo->prepare($query_stats);
            $stmt_stats->execute([
                ':chat_id' => $booking['chat_id'],
                ':id_schedule' => $booking['id_schedule']
            ]);
            $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
        }

        echo '
        <div class="card mb-3 shadow-sm">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-dark">
                    <i class="fa-solid fa-user-check me-2 text-primary"></i> ' . htmlspecialchars($full_name) . '
                </h6>
                <small class="text-muted">ID: ' . $booking['chat_id'] . '</small>
            </div>
            <div class="card-body small">
                <div class="user-info-block mb-3 border-bottom pb-3">
                    <div class="row">
                        <div class="col-sm-6 mb-2"><strong>Никнейм:</strong><br>' . $username_link . '</div>
                        <div class="col-sm-6 mb-2"><strong>Телефон:</strong><br>' . (!empty($phone) ? htmlspecialchars($phone) : 'не указан') . '</div>
                    </div>
                </div>';

        // ИЗМЕНЕНИЕ: Блок вывода статистики, если она есть
        if ($stats) {
            echo '
            <div class="stats-info-block mb-3 border-bottom pb-3">
                <div class="row">
                    <div class="col-md-4 mb-2"><strong>Отмен:</strong> ' . htmlspecialchars($stats['cancellation_count']) . '</div>
                    <div class="col-md-4 mb-2"><strong>Переносов:</strong> ' . htmlspecialchars($stats['reschedule_count']) . '</div>
                    <div class="col-md-4 mb-2"><strong>Посл. действие:</strong> ' . date('d.m.Y H:i', strtotime($stats['last_updated'])) . '</div>
                </div>
            </div>';
        }

        echo '<div class="booking-info-block mb-3"><strong><i class="fa-regular fa-calendar-check me-2"></i>Время записи:</strong> ' . date('d.m.Y в H:i', strtotime($booking['booking_time'])) . '</div>
              <h6 class="mt-4"><i class="fa-solid fa-clipboard-question me-2"></i>Анкета</h6>';
        
        // Get all unique tags with their latest attempts for this user in this scenario
        if (!empty($booking['id_scenario'])) {
            $tags_data = $objHistory->getTagsWithLatestAttempts(
                $booking['chat_id'],
                $booking['id_scenario']
            );

            if (empty($tags_data)) {
                echo '<p class="text-muted"><em>Нет данных об ответах для этого сценария.</em></p>';
            } else {
                // Display each questionnaire (tag) separately
                foreach ($tags_data as $tag_info) {
                    $tag = $tag_info['primary_tag'];
                    $latest_num_try = (int)$tag_info['latest_try'];
 
                    // Get score for this tag's latest attempt
                    $total_score = $objHistory->getTotalScoreForTry(
                        $booking['chat_id'],
                        $booking['id_scenario'],
                        null,            // no stepData
                        $tag,            // explicit tag
                        $latest_num_try  // explicit attempt
                    );

                    // Get history for this tag's latest attempt
                     $history_answers = $objHistory->getHistoryForTry(
                        $booking['chat_id'],
                        $booking['id_scenario'],
                        null,            // stepData (not used when explicit params provided)
                        $tag,            // explicit_tag
                        $latest_num_try, // explicit_attempt
                        true,            // include_date
                        true             // only_answers (filter non-empty answers)
                    );
                    // Display tag header with score
                    echo '<div class="tag-section mb-4 border rounded p-3 bg-light">';
                    echo '<div class="d-flex justify-content-between text-muted border-bottom mb-3 pb-2">';
                    echo '<span>Опросник: <strong>' . htmlspecialchars($tag) . '</strong> (попытка #' . $latest_num_try . ')</span>';
                    echo '<span>Балл: <strong class="text-success">' . htmlspecialchars($total_score) . '</strong></span>';
                    echo '</div>';
 
                    // Display answers
                    if (!empty($history_answers)) {
                        echo '<dl class="dl-horizontal mb-0">';
                        foreach ($history_answers as $answer) {
                            $question_only = preg_replace('/(\s*\d+\.\s*.*)/s', '', strip_tags($answer['text_info_block']));
                            echo '<dt class="text-muted">' . htmlspecialchars(trim($question_only)) . '</dt>';
                            echo '<dd class="mb-2 ps-3 d-flex justify-content-between align-items-start">
                                    <strong class="me-3">' . nl2br(htmlspecialchars($answer['text_answer'])) . '</strong>
                                    <small class="text-muted text-nowrap">' . date('d.m.Y H:i', strtotime($answer['date_time_created'])) . '</small>
                                  </dd>';
                        }
                        echo '</dl>';
                    } else {
                        echo '<p class="text-muted mb-0"><em>Нет ответов для этого опросника.</em></p>';
                    }
                    echo '</div>'; // tag-section
                }
            }
        } else {
            echo '<p class="text-muted"><em>Сценарий не найден.</em></p>';
        }        
        echo '</div></div>';
    }

} catch (Exception $e) {
    http_response_code(500);
    echo '<div class="p-3 text-danger">Ошибка сервера: ' . htmlspecialchars($e->getMessage()) . '</div>';
}