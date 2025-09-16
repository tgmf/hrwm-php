<?php
// processing/tests/testProc.php

header('Content-Type: text/html; charset=utf-8'); 

// --- Подключение и безопасность ---
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
if (!isset($_SESSION['id_user'])) {
    http_response_code(403);
    die("Ошибка: Сессия не найдена. Пожалуйста, авторизуйтесь.");
}
$id_user = $_SESSION['id_user'];

// --- Инициализация объектов ---
$objTest->getObjDatabase($objData);
$objTests->getObjDatabase($objData);


// --- НАЧАЛО БЛОКА ОБРАБОТКИ AJAX-ЗАПРОСОВ ---

// 1. Обработка AJAX: ОБНОВЛЕНИЕ ПОРЯДКА (drag-and-drop)
if (isset($_POST['action']) && $_POST['action'] === 'update_order') {
    $id_test = $objTests->getActivTestByIdUser($id_user);
    if (!$id_test) {
        http_response_code(404);
        die("Ошибка: Активный тест не найден.");
    }
    
    if (isset($_POST['order']) && is_array($_POST['order'])) {
        $new_order_ids = $_POST['order'];
        $objTest->updateOrderAfterSort($new_order_ids, $id_test);
        
        http_response_code(200);
        echo "OK: Порядок обновлен.";
    } else {
        http_response_code(400);
        echo "Ошибка: Не передан массив с новым порядком.";
    }
    exit(); // Важно завершить скрипт после AJAX-ответа
}

// 2. Обработка AJAX: ОБНОВЛЕНИЕ ПОЛЯ (из инпутов)
// ЭТОТ БЛОК НУЖНО ВЕРНУТЬ!
if (isset($_POST['action']) && $_POST['action'] === 'update_input') {
    
    $id_test = $objTests->getActivTestByIdUser($id_user);
    if (!$id_test) {
        http_response_code(404);
        die("Ошибка: Активный тест для редактирования не найден.");
    }

    if (isset($_POST['typeInput'])) {
        $typeInput = $_POST['typeInput'];
        $valueInput = isset($_POST['valueInput']) ? $_POST['valueInput'] : '';
        $objTest->updateTestsInputs($id_test, $id_user, $typeInput, $valueInput);
        
        http_response_code(200);
        echo "OK: `{$typeInput}` updated.";
    } else {
        http_response_code(400);
        echo "Ошибка: Недостаточно данных в AJAX-запросе (typeInput).";
    }
    exit(); // Важно завершить скрипт после AJAX-ответа
}

// --- КОНЕЦ БЛОКА ОБРАБОТКИ AJAX-ЗАПРОСОВ ---


// --- НАЧАЛО БЛОКА ОБРАБОТКИ ОБЫЧНЫХ POST-ФОРМ (с перезагрузкой страницы) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $id_test = $objTests->getActivTestByIdUser($id_user);
    if (!$id_test) {
        die("Ошибка: Активный тест не найден для обработки формы.");
    }
    
    // --- Обработка стандартных форм ---

	// удалить блок
	if( isset( $_POST['delete_test_info_block'] )) {
        $objTest->deleteTestInfoBlock($id_user, $id_test); 
	}
    // УДАЛИТЬ ВАРИАНТ
    elseif (isset($_POST['btnDelVar']) && isset($_POST['keyVar'])) {
        $objTest->cleanVar($_POST['keyVar'], $id_test, $id_user);
    }
    // ДОБАВИТЬ ВАРИАНТ
    elseif (isset($_POST['btnAddVar'])) {
        $objTest->AddVar($id_user, $id_test);
    }
    // СОЗДАТЬ НОВЫЙ ШАГ
    elseif (isset($_POST['create_test_info_block']) && isset($_POST['type_block'])) {
        $InfoAboutTest = $objTests->getInfoAboutTestByIdTest($id_test);
        if (!empty($InfoAboutTest)) {
            $id_bot = $InfoAboutTest[0]['id_bot'];
            $id_scenario = $InfoAboutTest[0]['id_scenario'];
            $objTest->createTestInfoBlock($_POST['type_block'], $id_test, $id_user, $id_bot, $id_scenario);
        }
    }
    // Клик по пагинации
    elseif (isset($_POST['state_key'])) {
         $objTest->setChoiceStatusToIdOrder($id_user, $id_test, $_POST['state_key']);
    }

    // В конце всех действий делаем редирект обратно на страницу редактора
    $redirect_url = $objTest->URLtest;
    if (strpos($redirect_url, '?') === false) {
        $redirect_url .= '?id_test=' . $id_test;
    } else {
        $redirect_url .= '&id_test=' . $id_test;
    }
    $objTest->redirect($redirect_url);
    exit();
}

// Если ни одно из условий не сработало (например, прямой GET-запрос)
echo "Неизвестное действие или прямой доступ запрещен.";