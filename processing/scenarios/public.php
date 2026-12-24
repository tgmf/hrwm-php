<?php
header('Content-Type: application/json');
// /processing/scenarios/public.php

ob_start();

try {
    // Load config and classes
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');

    // Session validation
    $objSession->startSession();

    // Check session manually instead of letting checkUserInSession redirect
    if (empty($_SESSION['login']) || empty($_SESSION['id_user'])) {
        ob_end_clean();
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Залогиньтесь!']);
        exit();
    }

    // $objSession->checkUserInSession($_SESSION['login']);
    ob_end_clean();
    $id_user = $objAccess->accountId();

    // Initialize database connections
    $objScenarios->getObjDatabase($objData);
    $objScenario->getObjDatabase($objData);

    // Publish the scenario open in this editor: another person may have a different one open in the same account
    $payload = json_decode(file_get_contents('php://input'), true);
    $objAccess->requireCan('scenarios');
    $objAccess->requireScenario((int)($payload['id_scenario'] ?? 0));
    $DataScenario = $objScenarios->getScenarioById((int)($payload['id_scenario'] ?? 0), $id_user);

    if (empty($DataScenario)) {
        throw new Exception('Сценарий не найден. Обновите страницу.');
    }

    // Only the person who is editing publishes: the draft may be somebody's half-finished work
    if (!$objScenarioEditor->hasControl((int)$DataScenario[0]['id_scenario'], (string)($payload['editingToken'] ?? ''))) {
        http_response_code(409);
        echo json_encode([
            'status' => 'error',
            'message' => 'Сценарий редактируется в другом месте. Обновите страницу.',
            'editor' => $objScenarioEditor->current((int)$DataScenario[0]['id_scenario'], $id_user, $objAccess->userId())
        ]);
        exit();
    }

    // Publish to fsm_states
    $objScenario->refreshScenarioInDB($DataScenario);

    // Rebuild analytics index for the scenario
    $objAnalyticsModule->getObjDatabase($objData);
    $objGamificationModule->getObjDatabase($objData);
    $id_scenario = $DataScenario[0]['id_scenario'];
    $objAnalyticsModule->rebuildIndexForScenario((int)$id_scenario);
    $objGamificationModule->rebuildIndexForScenario((int)$id_scenario);

    // Absolute triggers: rows for every subscriber and trigger block, dirty so the cron recalculates them;
    // rows of deleted trigger blocks go away
    $objTriggerQueue->syncScenarioTriggers((int)$id_scenario);

    // Extract block count for metrics
    $json_data = json_decode($DataScenario[0]['json_scenario'], true);
    $block_count = isset($json_data['blocks']) ? count($json_data['blocks']) : 0;

    echo json_encode([
        'status' => 'success',
        'message' => 'Сценарий опубликован!',
        'block_count' => $block_count
    ]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}