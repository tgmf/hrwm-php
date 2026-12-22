<?php
// bulkMessagesListView.php
?>
<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Массовые рассылки</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css'>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'>
</head>
<body>
<div class="container mt-5">
    <div class='row'>
        <div class='col-12'>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2><i class='bi bi-megaphone'></i> Массовые рассылки</h2>
                    <button class='btn btn-primary' data-bs-toggle='modal' data-bs-target='#createCampaignModal'>
                        <i class='bi bi-plus-circle'></i> Создать рассылку
                    </button>
                </div>

                <?php if (empty($campaignsList)): ?>
                    <div class='alert alert-info m-3'>
                        <i class='bi bi-info-circle'></i> У вас пока нет созданных рассылок. Нажмите кнопку выше, чтобы создать первую.
                    </div>
                <?php else: ?>
                    <div class='table-responsive'>
                        <table class='table table-hover'>
                            <thead class='table-light'>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Группа</th>
                                    <th>Тип отправки</th>
                                    <th>Дата/Время</th>
                                    <th>Выполнений</th>
                                    <th>Создана</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($campaignsList as $campaign): ?>
                                    <?php
                                    // Get execution status from pre-loaded array
                                    $exec_status = $execution_statuses[$campaign['id']] ?? [
                                        'ready_count' => 0,
                                        'processing_count' => 0,
                                        'completed_count' => 0,
                                        'failed_count' => 0
                                    ];
                                    
                                    $has_processing = ($exec_status['processing_count'] > 0);
                                    $has_ready = ($exec_status['ready_count'] > 0);
                                    $is_activated = $campaign['execution_count'] > 0;
                                    
                                    $row_class = ($has_ready || $has_processing) ? 'table-warning' : '';
                                    $send_type_badge = $campaign['send_type'] === 'immediate' ? 'bg-success' : 'bg-info';
                                    $send_type_text = $campaign['send_type'] === 'immediate' ? 'Немедленно' : 'По расписанию';
                                    ?>
                                    <tr class='<?php echo $row_class; ?>' id='campaign-row-<?php echo $campaign['id']; ?>'>
                                        <td><?php echo $campaign['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($campaign['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($campaign['group_name'] ?? 'Не указана'); ?></td>
                                        <td><span class='badge <?php echo $send_type_badge; ?>'><?php echo $send_type_text; ?></span></td>
                                        <td>
                                            <?php if ($campaign['send_type'] === 'scheduled'): ?>
                                                <?php echo date('d.m.Y', strtotime($campaign['scheduled_date'])); ?> 
                                                <?php echo date('H:i', strtotime($campaign['scheduled_time'])); ?>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($is_activated): ?>
                                                <span class='badge bg-secondary'><?php echo $campaign['execution_count']; ?></span>
                                                
                                                <?php if ($exec_status['ready_count'] > 0): ?>
                                                    <span class='badge bg-warning' title='Ожидают отправки'><?php echo $exec_status['ready_count']; ?> ⏳</span>
                                                <?php endif; ?>
                                                
                                                <?php if ($exec_status['processing_count'] > 0): ?>
                                                    <span class='badge bg-info' title='Отправляются'><?php echo $exec_status['processing_count']; ?> 📤</span>
                                                <?php endif; ?>
                                                
                                                <?php if ($exec_status['completed_count'] > 0): ?>
                                                    <span class='badge bg-success' title='Завершено'><?php echo $exec_status['completed_count']; ?> ✅</span>
                                                <?php endif; ?>
                                                
                                                <?php if ($exec_status['failed_count'] > 0): ?>
                                                    <span class='badge bg-danger' title='Ошибки'><?php echo $exec_status['failed_count']; ?> ❌</span>
                                                <?php endif; ?>
                                                
                                                <button class='btn btn-sm btn-link refresh-executions-btn' 
                                                        data-campaign-id='<?php echo $campaign['id']; ?>'
                                                        title='Обновить статус'
                                                        style='padding: 0; margin-left: 5px;'>
                                                    <i class='fa-solid fa-refresh'></i>
                                                </button>
                                            <?php else: ?>
                                                <span class='badge bg-secondary'>Не активирована</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($campaign['created_at'])); ?></td>
                                        <td>
                                            <?php if ($objAccess->canChangeShared('bulkMessages', $campaign)): ?>
                                            <!-- Edit button - disabled ONLY if actively processing -->
                                            <button class='btn btn-outline-primary btn-sm edit-campaign-btn' 
                                                    data-campaign-id='<?php echo $campaign['id']; ?>'
                                                    title='<?php echo $has_processing ? "Нельзя редактировать во время отправки" : "Редактировать"; ?>'
                                                    <?php echo $has_processing ? 'disabled' : ''; ?>>
                                                <i class='fa-solid fa-edit'></i>
                                            </button>
                                            
                                            <!-- Activate/Deactivate button -->
                                            <?php if ($has_ready || $has_processing): ?>
                                                <!-- Campaign is active - show Deactivate button -->
                                                <button class='btn btn-warning btn-sm deactivate-campaign-btn' 
                                                        data-campaign-id='<?php echo $campaign['id']; ?>'
                                                        title='<?php echo $has_processing ? "Нельзя отменить отправку" : "Отменить запланированную отправку"; ?>'
                                                        <?php echo $has_processing ? 'disabled' : ''; ?>>
                                                    <i class='fa-solid fa-ban'></i>
                                                </button>
                                            <?php else: ?>
                                                <!-- Campaign is inactive - show Activate/Reactivate button -->
                                                <?php 
                                                $has_history = $is_activated; // has any executions
                                                $button_text = $has_history ? 'Повторить' : 'Активировать';
                                                $button_title = $has_history ? 'Повторить рассылку с новыми выполнениями' : 'Активировать рассылку';
                                                ?>
                                                <button class='btn btn-success btn-sm activate-campaign-btn' 
                                                        data-campaign-id='<?php echo $campaign['id']; ?>'
                                                        title='<?php echo $button_title; ?>'>
                                                    <i class='fa-solid fa-rocket'></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <!-- Delete button - disabled ONLY if actively processing -->
                                            <button class='btn btn-outline-danger btn-sm delete-campaign-btn' 
                                                    data-campaign-id='<?php echo $campaign['id']; ?>'
                                                    title='<?php echo $has_processing ? "Нельзя удалить во время отправки" : "Удалить"; ?>'
                                                    <?php echo $has_processing ? 'disabled' : ''; ?>>
                                                <i class='fa-solid fa-trash'></i>
                                            </button>
                                            <?php else: ?>
                                            <span class='text-muted small' title='Рассылка подключена к сценариям, к которым у вас нет доступа, или создана другим пользователем'>Только просмотр</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- CREATE CAMPAIGN MODAL -->
<div class='modal fade' id='createCampaignModal' tabindex='-1' aria-hidden='true'>
    <div class='modal-dialog'>
        <div class='modal-content'>
            <div class='modal-header'>
                <h5 class='modal-title'>Создать рассылку</h5>
                <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
            </div>
            <form method='POST' action='../../../siteRouter.php'>
                <div class='modal-body'>
                    <div class='mb-3'>
                        <label for='campaign_name' class='form-label'>Название рассылки <span class='text-danger'>*</span></label>
                        <input type='text' class='form-control' id='campaign_name' name='campaign_name' required 
                               placeholder='Например: Акция на Новый Год'>
                    </div>
                    
                    <div class='mb-3'>
                        <label for='group_id' class='form-label'>Группа подписчиков <span class='text-danger'>*</span></label>
                        <select class='form-select' id='group_id' name='group_id' required>
                            <option value=''>Выберите группу...</option>
                            <?php if (!empty($saved_groups)): ?>
                                <?php foreach ($saved_groups as $group): ?>
                                    <?php 
                                    $is_system = ($group['id_user'] === null || $group['id_user'] === NULL);
                                    $badge = $is_system ? '[Системная]' : '[Аккаунта]';
                                    ?>
                                    <option value='<?php echo $group['id']; ?>'>
                                        <?php echo htmlspecialchars($group['group_name']); ?> <?php echo $badge; ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class='form-text text-muted'>
                            Группы создаются в разделе <a href='../../subscribers/subscribersController.php' target='_blank'>Подписчики</a>
                        </small>
                    </div>
                    
                    <div class='mb-3'>
                        <label class='form-label'>Тип отправки <span class='text-danger'>*</span></label>
                        <div>
                            <div class='form-check'>
                                <input class='form-check-input' type='radio' name='send_type' id='send_immediate' 
                                       value='immediate' checked onchange='toggleScheduleFields()'>
                                <label class='form-check-label' for='send_immediate'>
                                    Отправить немедленно
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='radio' name='send_type' id='send_scheduled' 
                                       value='scheduled' onchange='toggleScheduleFields()'>
                                <label class='form-check-label' for='send_scheduled'>
                                    Запланировать отправку
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div id='schedule-fields' style='display:none;'>
                        <div class='mb-3'>
                            <label for='scheduled_date' class='form-label'>Дата отправки</label>
                            <input type='date' class='form-control' id='scheduled_date' name='scheduled_date' 
                                   min='<?php echo date('Y-m-d'); ?>'>
                        </div>
                        <div class='mb-3'>
                            <label for='scheduled_time' class='form-label'>Время отправки (местное время каждого бота)</label>
                            <input type='time' class='form-control' id='scheduled_time' name='scheduled_time' value='09:00'>
                            <small class='form-text text-muted'>
                                Для каждого бота сообщение будет отправлено в указанное время по его часовому поясу
                            </small>
                        </div>
                    </div>
                </div>
                <div class='modal-footer'>
                    <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Отмена</button>
                    <button type='submit' name='create_campaign' class='btn btn-primary'>Создать</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT CAMPAIGN MODAL -->
<div class='modal fade' id='editCampaignModal' tabindex='-1' aria-hidden='true'>
    <div class='modal-dialog'>
        <div class='modal-content'>
            <div class='modal-header'>
                <h5 class='modal-title'>Редактировать рассылку</h5>
                <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
            </div>
            <form method='POST' action='../../../siteRouter.php' id='editCampaignForm'>
                <input type='hidden' id='edit_campaign_id' name='campaign_id'>
                <div class='modal-body'>
                    <div class='mb-3'>
                        <label for='edit_campaign_name' class='form-label'>Название рассылки</label>
                        <input type='text' class='form-control' id='edit_campaign_name' name='campaign_name' required>
                    </div>
                    
                    <div class='mb-3'>
                        <label for='edit_group_id' class='form-label'>Группа подписчиков</label>
                        <select class='form-select' id='edit_group_id' name='group_id' required>
                            <?php if (!empty($saved_groups)): ?>
                                <?php foreach ($saved_groups as $group): ?>
                                    <?php 
                                    $is_system = ($group['id_user'] === null || $group['id_user'] === NULL);
                                    $badge = $is_system ? '[Системная]' : '[Аккаунта]';
                                    ?>
                                    <option value='<?php echo $group['id']; ?>'>
                                        <?php echo htmlspecialchars($group['group_name']); ?> <?php echo $badge; ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class='mb-3'>
                        <label class='form-label'>Тип отправки</label>
                        <div>
                            <div class='form-check'>
                                <input class='form-check-input' type='radio' name='send_type' id='edit_send_immediate' 
                                       value='immediate' onchange='toggleEditScheduleFields()'>
                                <label class='form-check-label' for='edit_send_immediate'>
                                    Отправить немедленно
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='radio' name='send_type' id='edit_send_scheduled' 
                                       value='scheduled' onchange='toggleEditScheduleFields()'>
                                <label class='form-check-label' for='edit_send_scheduled'>
                                    Запланировать отправку
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div id='edit-schedule-fields' style='display:none;'>
                        <div class='mb-3'>
                            <label for='edit_scheduled_date' class='form-label'>Дата отправки</label>
                            <input type='date' class='form-control' id='edit_scheduled_date' name='scheduled_date'>
                        </div>
                        <div class='mb-3'>
                            <label for='edit_scheduled_time' class='form-label'>Время отправки</label>
                            <input type='time' class='form-control' id='edit_scheduled_time' name='scheduled_time'>
                        </div>
                    </div>
                </div>
                <div class='modal-footer'>
                    <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Отмена</button>
                    <button type='submit' name='update_campaign' class='btn btn-primary'>Сохранить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle schedule fields in create modal
    window.toggleScheduleFields = function() {
        const scheduleFields = document.getElementById('schedule-fields');
        const isScheduled = document.getElementById('send_scheduled').checked;
        scheduleFields.style.display = isScheduled ? 'block' : 'none';
        
        // Make fields required/optional based on selection
        document.getElementById('scheduled_date').required = isScheduled;
        document.getElementById('scheduled_time').required = isScheduled;
    };
    
    // Toggle schedule fields in edit modal
    window.toggleEditScheduleFields = function() {
        const scheduleFields = document.getElementById('edit-schedule-fields');
        const isScheduled = document.getElementById('edit_send_scheduled').checked;
        scheduleFields.style.display = isScheduled ? 'block' : 'none';
        
        document.getElementById('edit_scheduled_date').required = isScheduled;
        document.getElementById('edit_scheduled_time').required = isScheduled;
    };
    
    // Edit campaign button
    document.querySelectorAll('.edit-campaign-btn').forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.dataset.campaignId;
            
            // Fetch campaign data via AJAX
            fetch('../../../processing/bulk_messages/getCampaign.php?id=' + campaignId)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const campaign = data.campaign;
                        
                        document.getElementById('edit_campaign_id').value = campaign.id;
                        document.getElementById('edit_campaign_name').value = campaign.name;
                        document.getElementById('edit_group_id').value = campaign.group_id;
                        
                        if (campaign.send_type === 'immediate') {
                            document.getElementById('edit_send_immediate').checked = true;
                        } else {
                            document.getElementById('edit_send_scheduled').checked = true;
                            document.getElementById('edit_scheduled_date').value = campaign.scheduled_date;
                            document.getElementById('edit_scheduled_time').value = campaign.scheduled_time;
                        }
                        
                        toggleEditScheduleFields();
                        
                        const editModal = new bootstrap.Modal(document.getElementById('editCampaignModal'));
                        editModal.show();
                    } else {
                        alert('Ошибка загрузки данных: ' + data.message);
                    }
                })
                .catch(err => {
                    alert('Произошла ошибка при загрузке данных');
                    console.error(err);
                });
        });
    });
    
    // Delete campaign button
    document.querySelectorAll('.delete-campaign-btn').forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            const campaignId = this.dataset.campaignId;
            const campaignRow = document.getElementById('campaign-row-' + campaignId);
            const campaignName = campaignRow.querySelector('strong').textContent.trim();
            
            if (confirm(`Вы уверены, что хотите удалить рассылку "${campaignName}"?\n\nЗапланированные отправки будут отменены. Историю завершенных отправок сохраним.`)) {
                campaignRow.style.opacity = '0.5';
                
                fetch('../../../processing/bulk_messages/deleteCampaign.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ campaign_id: campaignId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        campaignRow.remove();
                    } else {
                        alert('Ошибка удаления: ' + data.message);
                        campaignRow.style.opacity = '1';
                    }
                })
                .catch(err => {
                    alert('Произошла сетевая ошибка удаления.');
                    campaignRow.style.opacity = '1';
                });
            }
        });
    });

    document.querySelectorAll('.activate-campaign-btn').forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.dataset.campaignId;
            const campaignRow = document.getElementById('campaign-row-' + campaignId);
            const campaignName = campaignRow.querySelector('strong').textContent.trim();
            
            if (confirm(`Активировать рассылку "${campaignName}"?\n\nПосле активации рассылка будет отправлена согласно расписанию.`)) {
                button.disabled = true;
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                
                fetch('../../../processing/bulk_messages/activateCampaign.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ campaign_id: campaignId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Успешно активировано!\n\n' + data.message);
                        location.reload(); // Refresh to show updated status
                    } else {
                        alert('Ошибка активации: ' + data.error);
                        button.disabled = false;
                        button.innerHTML = '<i class="fa-solid fa-rocket"></i>';
                    }
                })
                .catch(err => {
                    alert('Произошла сетевая ошибка.');
                    button.disabled = false;
                    button.innerHTML = '<i class="fa-solid fa-rocket"></i>';
                });
            }
        });
    });

    // Deactivate campaign button
    document.querySelectorAll('.deactivate-campaign-btn').forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.dataset.campaignId;
            const campaignRow = document.getElementById('campaign-row-' + campaignId);
            const campaignName = campaignRow.querySelector('strong').textContent.trim();
            
            if (confirm(`Отменить рассылку "${campaignName}"?\n\nВсе запланированные отправки будут удалены. Вы сможете снова активировать рассылку позже.`)) {
                button.disabled = true;
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                
                fetch('../../../processing/bulk_messages/deactivateCampaign.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ campaign_id: campaignId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Рассылка отменена');
                        location.reload();
                    } else {
                        alert('Ошибка: ' + data.error);
                        button.disabled = false;
                        button.innerHTML = '<i class="fa-solid fa-ban"></i>';
                    }
                })
                .catch(err => {
                    alert('Произошла сетевая ошибка');
                    button.disabled = false;
                    button.innerHTML = '<i class="fa-solid fa-ban"></i>';
                });
            }
        });
    });

    // Refresh executions button
    document.querySelectorAll('.refresh-executions-btn').forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.dataset.campaignId;
            const icon = this.querySelector('i');
            
            // Show spinning animation
            icon.classList.add('fa-spin');
            
            // Fetch updated execution status
            fetch('../../../processing/bulk_messages/getExecutionStatus.php?campaign_id=' + campaignId)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const statusText = `Выполнений: ${data.execution_count}\n` +
                                          `• Ожидание: ${data.ready_count}\n` +
                                          `• Выполняется: ${data.processing_count}\n` +
                                          `• Завершено: ${data.completed_count}\n` +
                                          `• Ошибки: ${data.failed_count}`;
                        
                        alert(statusText);
                        
                        // Reload page if status changed significantly
                        if (data.status_changed) {
                            location.reload();
                        }
                    } else {
                        alert('Ошибка загрузки статуса: ' + data.error);
                    }
                })
                .catch(err => {
                    alert('Произошла сетевая ошибка');
                    console.error(err);
                })
                .finally(() => {
                    // Stop spinning animation
                    icon.classList.remove('fa-spin');
                });
        });
    });
});
</script>
</body>
</html>