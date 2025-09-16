<?php
// processing/tests/updateReturnPath.php

header('Content-Type: application/json');


// Убедитесь, что пути правильные
$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

/* $objTest->getObjDatabase($objData);
    $objTest->getObjDatabase($objData);
var_dump($objTest); */

$data = json_decode(file_get_contents("php://input"), true);

$id_test = isset($data['id_test']) ? (int)$data['id_test'] : null;
// Важно: return_target_state_key может быть null, если связь удаляют. Это нормально.
$return_target_state_key = isset($data['return_target_state_key']) ? $data['return_target_state_key'] : null;

if (empty($id_test)) {
    echo json_encode(['status' => 'error', 'message' => 'ID теста не передан.']);
    exit();
}

try {
    // Инициализируем необходимые объекты
    // Убедитесь, что $objData у вас инициализируется корректно, как и в других файлах
    $objTest->getObjDatabase($objData);

    // Вызываем наш новый метод
    $success = $objTest->setResultsReturnPath($id_test, $return_target_state_key);

    if ($success) {
        echo json_encode(['status' => 'success', 'message' => 'Путь возврата успешно обновлен.']);
    } else {
        // Это не ошибка, а штатная ситуация, если, например, у теста нет блока Results
        echo json_encode(['status' => 'warning', 'message' => 'Блок результатов не найден или не требует обновления.']);
    }

} catch (Exception $e) {
    // Логируем реальную ошибку для себя
    error_log('Ошибка в updateReturnPath.php: ' . $e->getMessage());
    // Отдаем общее сообщение пользователю
    echo json_encode(['status' => 'error', 'message' => 'Произошла ошибка на сервере.']);
}
?>