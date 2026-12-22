<?php
// bulkMessagesProc.php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->accountId();
$objAccess->requireCan('bulk');

$objToasts->getObjDatabase($objData);
$objBulkMessagesModule->getObjDatabase($objData);

// Группа из формы: своя или системная
if (!empty($_POST['group_id'])) {
    $objSubscribers->getObjDatabase($objData);
    if (empty($objSubscribers->getGroup($id_user, $_POST['group_id']))) $objAccess->deny(404, 'Группа не найдена.');
}

// CREATE CAMPAIGN
if (isset($_POST['create_campaign'])) {
    $campaign_name = isset($_POST['campaign_name']) ? trim($_POST['campaign_name']) : '';
    $group_id = isset($_POST['group_id']) ? $_POST['group_id'] : null;
    $send_type = isset($_POST['send_type']) ? $_POST['send_type'] : 'immediate';
    $scheduled_date = isset($_POST['scheduled_date']) ? $_POST['scheduled_date'] : null;
    $scheduled_time = isset($_POST['scheduled_time']) ? $_POST['scheduled_time'] : null;
    
    if (empty($campaign_name) || empty($group_id)) {
        $objToasts->insertToast($id_user, 'Заполните все обязательные поля', 'danger');
    } else {
        $result = $objBulkMessagesModule->createCampaign(
            $id_user,
            $campaign_name,
            $group_id,
            $send_type,
            $scheduled_date,
            $scheduled_time,
            $objAccess->userId()
        );
        
        if ($result) {
            $objToasts->insertToast($id_user, 'Рассылка успешно создана', 'success');
        } else {
            $objToasts->insertToast($id_user, 'Ошибка создания рассылки', 'danger');
        }
    }
}

// UPDATE CAMPAIGN
if (isset($_POST['update_campaign'])) {
    $campaign_id = isset($_POST['campaign_id']) ? $_POST['campaign_id'] : null;
    $campaign_name = isset($_POST['campaign_name']) ? trim($_POST['campaign_name']) : '';
    $group_id = isset($_POST['group_id']) ? $_POST['group_id'] : null;
    $send_type = isset($_POST['send_type']) ? $_POST['send_type'] : 'immediate';
    $scheduled_date = isset($_POST['scheduled_date']) ? $_POST['scheduled_date'] : null;
    $scheduled_time = isset($_POST['scheduled_time']) ? $_POST['scheduled_time'] : null;
    
    if (empty($campaign_id) || empty($campaign_name) || empty($group_id)) {
        $objToasts->insertToast($id_user, 'Заполните все обязательные поля', 'danger');
    } else {
        $objAccess->requireShared('bulkMessages', 'bulk_messages', $campaign_id);
        $result = $objBulkMessagesModule->updateCampaign(
            $campaign_id,
            $id_user,
            $campaign_name,
            $group_id,
            $send_type,
            $scheduled_date,
            $scheduled_time
        );
        
        if ($result === false) {
            $objToasts->insertToast($id_user, 'Невозможно редактировать рассылку во время отправки', 'danger');
        } else {
            $objToasts->insertToast($id_user, 'Рассылка обновлена. Активируйте заново для применения изменений.', 'success');
        }
    }
}

// Redirect back to list
header('Location: ../../controllers/modules/bulk_messages/bulkMessagesListController.php');
exit;
?>