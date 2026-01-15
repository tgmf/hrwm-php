<?php
header('Content-Type: application/json');
// /processing/scenarios/public.php

$start_time = microtime(true);

try {
    // Load config and classes
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');

    // Session validation
    $objSession->startSession();
    $objSession->checkUserInSession($_SESSION['login']);
    $id_user = $_SESSION['id_user'];

    // Initialize database connections
    $objScenarios->getObjDatabase($objData);
    $objScenario->getObjDatabase($objData);

    // Fetch active scenario
    $fetch_start = microtime(true);
    $DataScenario = $objScenarios->getAllScenarioByIdUserByActiveScenario($id_user);
    $timing['fetch_scenario'] = microtime(true) - $fetch_start;

    if (empty($DataScenario)) {
        throw new Exception('No active scenario found');
    }

    // Publish to fsm_states
    $refresh_start = microtime(true);
    $objScenario->refreshScenarioInDB($DataScenario, $id_user);
    $timing['refresh_db'] = microtime(true) - $refresh_start;
    $timing['total'] = microtime(true) - $start_time;

    // Extract block count for metrics
    $json_data = json_decode($DataScenario[0]['json_scenario'], true);
    $block_count = isset($json_data['blocks']) ? count($json_data['blocks']) : 0;

    echo json_encode([
        'status' => 'success',
        'message' => 'Сценарий Опубликован!',
        'timing' => $timing,
        'block_count' => $block_count
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}