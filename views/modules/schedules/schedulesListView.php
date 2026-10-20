<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои расписания</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<!-- schedulesListView.php -->
<div class="container mt-5">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fa-solid fa-list-check me-2"></i>Мои расписания</h4>
            <a href="../../../processing/schedules/create.php" class="btn btn-primary">
                <i class="fa-solid fa-plus me-2"></i>Создать новое расписание
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($schedulesList)): ?>
                <div class="alert alert-info text-center">
                    У вас еще нет ни одного расписания. <a href="../../../processing/schedules/create.php">Создайте первое!</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Название расписания</th>
                                <th>Привязан к сценарию</th>
                                <th class="text-end">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedulesList as $schedule): ?>
                                <tr id="schedule-row-<?php echo $schedule['id']; ?>">
                                    <td>
                                        <strong class="schedule-name"><?php echo htmlspecialchars($schedule['name']); ?></strong><br>
                                        <small class="text-muted">Создан: <?php echo date('d.m.Y', strtotime($schedule['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm link-scenario-select" data-schedule-id="<?php echo $schedule['id']; ?>">
                                            <option value="">-- Не привязан --</option>
                                            <?php if (isset($allScenarios) && !empty($allScenarios)): ?>
                                                <?php foreach ($allScenarios as $scenario): ?>
                                                    <?php $isSelected = (isset($schedule['id_scenario']) && $scenario['id'] == $schedule['id_scenario']); ?>
                                                    <option value="<?php echo $scenario['id']; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($scenario['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </td>
                                    <td class="text-end">
                                        <a href="schedulesController.php?id=<?php echo $schedule['id']; ?>" class="btn btn-outline-primary btn-sm" title="Редактировать слоты">
                                            <i class="fa-solid fa-pen-to-square"></i> Настроить слоты
                                        </a>
                                        <button type="button" class="btn btn-outline-secondary btn-sm edit-schedule-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#settingsModal"
                                                data-schedule-id="<?php echo $schedule['id']; ?>"
                                                data-schedule-name="<?php echo htmlspecialchars($schedule['name']); ?>"
                                                data-lead-time="<?php echo htmlspecialchars($schedule['booking_lead_time_minutes']); ?>"
                                                data-window-days="<?php echo htmlspecialchars($schedule['booking_window_days']); ?>"
                                                data-report-window-days="<?php echo htmlspecialchars($schedule['report_window_days']); ?>"
                                                data-destinations="<?php echo htmlspecialchars($schedule['destinations']); ?>"
                                                title="Настройки расписания">
                                            <i class="fa-solid fa-gear"></i>
                                        </button>
                                        <a href="#" class="btn btn-outline-danger btn-sm delete-schedule-btn" data-schedule-id="<?php echo $schedule['id']; ?>" title="Удалить расписание">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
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

<!-- МОДАЛЬНОЕ ОКНО -->
<div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Настройки расписания</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="settingsForm">
            <input type="hidden" id="modal_schedule_id" name="schedule_id">
            <div class="mb-3">
                <label for="modal_schedule_name" class="form-label">Название расписания</label>
                <input type="text" class="form-control" id="modal_schedule_name" name="schedule_name" required>
            </div>
            <hr>
            <div class="mb-3">
                <label for="modal_lead_time" class="form-label">Запретить бронь менее чем за (минут)</label>
                <input type="number" class="form-control" id="modal_lead_time" name="booking_lead_time_minutes" min="0">
            </div>
            <div class="mb-3">
                <label for="modal_window_days" class="form-label">Показывать слоты на (дней) вперед</label>
                <input type="number" class="form-control" id="modal_window_days" name="booking_window_days" min="1">
            </div>
            <div class="mb-3">
                <label for="modal_report_window_days" class="form-label">Горизонт авто-отчёта (дней)</label>
                <input type="number" class="form-control" id="modal_report_window_days" 
                    name="report_window_days" min="1" 
                    placeholder="По умолчанию: значение окна бронирования">
            </div>
            <hr>
            <div class="mb-3">
                <label for="modal_destinations" class="form-label">ID групп для авто-отчетов</label>
                <input type="text" class="form-control" id="modal_destinations" name="destinations"
                    placeholder="Например: -100123456789 или -100123456789:42,-100987654321">
                <div class="form-text">Для блоков расписания в редакторе сценария, у которых не указано своё назначение. Если пусто — настройки сценария.</div>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
        <button type="button" class="btn btn-primary" id="saveSettingsBtn">Сохранить</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // БЛОК 1: ЛОГИКА ПРИВЯЗКИ СЦЕНАРИЕВ
    document.querySelectorAll('.link-scenario-select').forEach(select => {
        select.addEventListener('change', function() {
            this.disabled = true;
            fetch('/../../../processing/schedules/linkScenario.php', { 
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    schedule_id: this.dataset.scheduleId,
                    scenario_id: this.value
                })
            })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.status !== 'success') alert('Ошибка привязки: ' + (data.message || 'Неизвестная ошибка'));
            })
            .catch(err => alert('Произошла сетевая ошибка привязки.'))
            .finally(() => { this.disabled = false; });
        });
    });

    // БЛОК 2: ЛОГИКА МОДАЛЬНОГО ОКНА НАСТРОЕК
    const settingsModalEl = document.getElementById('settingsModal');
    if (settingsModalEl) {
        const settingsModal = new bootstrap.Modal(settingsModalEl);
        const modalForm = document.getElementById('settingsForm');
        
        settingsModalEl.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            modalForm.querySelector('#modal_schedule_id').value = button.dataset.scheduleId;
            modalForm.querySelector('#modal_schedule_name').value = button.dataset.scheduleName;
            modalForm.querySelector('#modal_lead_time').value = button.dataset.leadTime;
            modalForm.querySelector('#modal_window_days').value = button.dataset.windowDays;
            modalForm.querySelector('#modal_report_window_days').value = button.dataset.reportWindowDays || '';
            modalForm.querySelector('#modal_destinations').value = button.dataset.destinations;
        });

        document.getElementById('saveSettingsBtn').addEventListener('click', function() {
            const thisButton = this;
            thisButton.disabled = true;
            thisButton.innerHTML = 'Сохранение...';

            const payload = Object.fromEntries(new FormData(modalForm).entries());

            fetch('/../../../processing/schedules/saveScheduleSettings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(response => {
                if (!response.ok) return response.json().then(err => Promise.reject(err));
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    const row = document.getElementById('schedule-row-' + payload.schedule_id);
                    if (row) {
                        row.querySelector('.schedule-name').textContent = payload.schedule_name;
                        const settingsBtn = row.querySelector('.edit-schedule-btn'); 
                        if (settingsBtn) {
                            settingsBtn.dataset.scheduleName = payload.schedule_name;
                            settingsBtn.dataset.leadTime = payload.booking_lead_time_minutes;
                            settingsBtn.dataset.windowDays = payload.booking_window_days;
                            settingsBtn.dataset.reportWindowDays = payload.report_window_days;
                            settingsBtn.dataset.destinations = payload.destinations;
                        }
                    }
                    settingsModal.hide();
                } else {
                    alert('Ошибка: ' + (data.message || 'Не удалось сохранить'));
                }
            })
            .catch(error => {
                alert('Произошла ошибка: ' + (error.message || 'Сетевая ошибка.'));
            })
            .finally(() => {
                thisButton.disabled = false;
                thisButton.innerHTML = 'Сохранить';
            });
        });
    }

    // БЛОК 3: ЛОГИКА УДАЛЕНИЯ РАСПИСАНИЯ
    document.querySelectorAll('.delete-schedule-btn').forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            const scheduleId = this.dataset.scheduleId;
            const scheduleRow = document.getElementById('schedule-row-' + scheduleId);
            const scheduleName = scheduleRow.querySelector('.schedule-name').textContent.trim();

            if (confirm(`Вы уверены, что хотите удалить расписание "${scheduleName}"? \n\nЭто действие необратимо и удалит все связанные слоты и бронирования.`)) {
                scheduleRow.style.opacity = '0.5';
                fetch('/../../../processing/schedules/deleteSchedule.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ schedule_id: scheduleId })
                })
                .then(res => res.ok ? res.json() : Promise.reject(res))
                .then(data => {
                    if (data.status === 'success') {
                        scheduleRow.remove();
                    } else {
                        alert('Ошибка удаления: ' + data.message);
                        scheduleRow.style.opacity = '1';
                    }
                })
                .catch(err => {
                    alert('Произошла сетевая ошибка удаления.');
                    scheduleRow.style.opacity = '1';
                });
            }
        });
    });
});
</script>
</body>
</html>