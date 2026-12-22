<?php
// views/modules/gamification/gamificationConfigsView.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Конфигурации геймификации</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="container mt-5">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fa-solid fa-trophy me-2"></i>Конфигурации геймификации</h4>
            <button class="btn btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#configModal"
                    data-config-id="0"
                    data-config-name=""
                    data-config-description=""
                    data-config-order-direction="desc"
                    data-config-period-type="full"
                    data-config-period-start=""
                    data-config-period-end=""
                    data-config-result-limit="10">
                <i class="fa-solid fa-plus me-2"></i>Создать конфигурацию
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($configs)): ?>
                <div class="alert alert-info text-center">
                    У вас еще нет ни одной конфигурации. Нажмите кнопку выше, чтобы создать первую.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Название</th>
                                <th>Тип</th>
                                <th class="text-end">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($configs as $cfg): ?>
                            <?php $can_change = $cfg['id_user'] !== null && $objAccess->canChangeShared('gamification', $cfg); ?>
                            <tr id="config-row-<?= $cfg['id'] ?>">
                                <td>
                                    <strong class="config-name"><?= htmlspecialchars($cfg['name']) ?></strong>
                                </td>
                                <td>
                                    <?php if ($cfg['id_user'] === null): ?>
                                        <span class="badge bg-secondary">Системный</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Аккаунта</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($can_change): ?>
                                        <button type="button"
                                                class="btn btn-outline-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#configModal"
                                                data-config-id="<?= $cfg['id'] ?>"
                                                data-config-name="<?= htmlspecialchars($cfg['name']) ?>"
                                                data-config-description="<?= htmlspecialchars($cfg['description'] ?? '') ?>"
                                                data-config-order-direction="<?= htmlspecialchars($cfg['order_direction']) ?>"
                                                data-config-period-type="<?= htmlspecialchars($cfg['period_type']) ?>"
                                                data-config-period-start="<?= htmlspecialchars($cfg['period_start'] ?? '') ?>"
                                                data-config-period-end="<?= htmlspecialchars($cfg['period_end'] ?? '') ?>"
                                                data-config-result-limit="<?= (int)$cfg['result_limit'] ?>"
                                                title="Редактировать">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm clone-config-btn"
                                            data-config-id="<?= $cfg['id'] ?>"
                                            title="Клонировать">
                                        <i class="fa-solid fa-clone"></i>
                                    </button>
                                    <?php if ($can_change): ?>
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm delete-config-btn"
                                                data-config-id="<?= $cfg['id'] ?>"
                                                title="Удалить">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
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

<!-- MODAL — used for both create and edit -->
<div class="modal fade" id="configModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="configModalTitle">Конфигурация</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal_config_id">
                <div class="mb-3">
                    <label for="modal_config_name" class="form-label">Название <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="modal_config_name"
                           placeholder="Например: Топ по баллам">
                </div>
                <div class="mb-3">
                    <label for="modal_config_description" class="form-label">Описание <span class="text-muted fw-normal">(необязательно)</span></label>
                    <textarea class="form-control" id="modal_config_description" rows="2"
                            placeholder="Комментарий для администратора..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="modal_config_order_direction" class="form-label">Направление сортировки</label>
                        <select class="form-select" id="modal_config_order_direction">
                            <option value="desc">По убыванию (лучший результат сверху)</option>
                            <option value="asc">По возрастанию</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="modal_config_result_limit" class="form-label">Кол-во позиций в рейтинге</label>
                        <input type="number" class="form-control" id="modal_config_result_limit" min="1" value="10">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="modal_config_period_type" class="form-label">Период (по дате регистрации подписчика)</label>
                    <select class="form-select" id="modal_config_period_type">
                        <option value="full">Все время</option>
                        <option value="static">Заданный период</option>
                        <option value="current_week">Текущая неделя</option>
                        <option value="previous_week">Прошлая неделя</option>
                        <option value="last_week">Последние 7 дней</option>
                        <option value="current_month">Текущий месяц</option>
                        <option value="previous_month">Прошлый месяц</option>
                        <option value="last_month">Последние 30 дней</option>
                        <option value="start_of_year">С начала года</option>
                        <option value="last_year">Последний год</option>
                    </select>
                </div>
                <div class="row" id="modal_period_static_range" style="display:none;">
                    <div class="col-md-6 mb-3">
                        <label for="modal_config_period_start" class="form-label">Начало периода</label>
                        <input type="date" class="form-control" id="modal_config_period_start">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="modal_config_period_end" class="form-label">Конец периода</label>
                        <input type="date" class="form-control" id="modal_config_period_end">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-primary" id="saveConfigBtn">Сохранить</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {

    const periodTypeSelect = document.getElementById("modal_config_period_type");
    const periodStaticRange = document.getElementById("modal_period_static_range");

    function togglePeriodRange() {
        periodStaticRange.style.display = periodTypeSelect.value === "static" ? "flex" : "none";
    }
    periodTypeSelect.addEventListener("change", togglePeriodRange);

    // Populate modal on open (handles both create and edit)
    const configModalEl = document.getElementById("configModal");
    configModalEl.addEventListener("show.bs.modal", function(event) {
        const button = event.relatedTarget;
        const id               = button.dataset.configId;
        const name             = button.dataset.configName;
        const description      = button.dataset.configDescription || "";
        const orderDirection   = button.dataset.configOrderDirection || "desc";
        const periodType       = button.dataset.configPeriodType || "full";
        const periodStart      = button.dataset.configPeriodStart || "";
        const periodEnd        = button.dataset.configPeriodEnd || "";
        const resultLimit      = button.dataset.configResultLimit || "10";

        document.getElementById("configModalTitle").textContent = id === "0" ? "Новая конфигурация" : "Редактировать конфигурацию";
        document.getElementById("modal_config_id").value = id;
        document.getElementById("modal_config_name").value = name;
        document.getElementById("modal_config_description").value = description;
        document.getElementById("modal_config_order_direction").value = orderDirection;
        document.getElementById("modal_config_period_type").value = periodType;
        document.getElementById("modal_config_period_start").value = periodStart;
        document.getElementById("modal_config_period_end").value = periodEnd;
        document.getElementById("modal_config_result_limit").value = resultLimit;

        togglePeriodRange();
    });

    // Save (create or edit)
    document.getElementById("saveConfigBtn").addEventListener("click", function() {
        const thisButton = this;
        const id            = parseInt(document.getElementById("modal_config_id").value);
        const name          = document.getElementById("modal_config_name").value.trim();
        const description   = document.getElementById("modal_config_description").value.trim();
        const orderDirection= document.getElementById("modal_config_order_direction").value;
        const periodType    = document.getElementById("modal_config_period_type").value;
        const periodStart   = document.getElementById("modal_config_period_start").value;
        const periodEnd     = document.getElementById("modal_config_period_end").value;
        const resultLimit   = parseInt(document.getElementById("modal_config_result_limit").value) || 10;

        if (!name) {
            alert("Заполните название.");
            return;
        }

        thisButton.disabled = true;
        thisButton.textContent = "Сохранение...";

        fetch("/../../../processing/gamification/configs/save.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                id, name, description,
                order_direction: orderDirection,
                period_type: periodType,
                period_start: periodStart,
                period_end: periodEnd,
                result_limit: resultLimit
            })
        })
        .then(res => res.ok ? res.json() : Promise.reject(res))
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert("Ошибка: " + data.error);
            }
        })
        .catch(() => alert("Произошла сетевая ошибка."))
        .finally(() => {
            thisButton.disabled = false;
            thisButton.textContent = "Сохранить";
        });
    });

    // Clone
    document.querySelectorAll(".clone-config-btn").forEach(button => {
        button.addEventListener("click", function() {
            const configRow = document.getElementById("config-row-" + this.dataset.configId);
            const configName = configRow.querySelector(".config-name").textContent.trim();

            if (!confirm(`Клонировать конфигурацию "${configName}"?`)) return;

            this.disabled = true;

            fetch("/../../../processing/gamification/configs/clone.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: parseInt(this.dataset.configId) })
            })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert("Ошибка клонирования.");
                }
            })
            .catch(() => alert("Произошла сетевая ошибка."))
            .finally(() => { this.disabled = false; });
        });
    });

    // Delete
    document.querySelectorAll(".delete-config-btn").forEach(button => {
        button.addEventListener("click", function() {
            const configRow = document.getElementById("config-row-" + this.dataset.configId);
            const configName = configRow.querySelector(".config-name").textContent.trim();

            if (!confirm(`Вы уверены, что хотите удалить конфигурацию "${configName}"?\n\nЭто действие необратимо.`)) return;

            configRow.style.opacity = "0.5";

            fetch("/../../../processing/gamification/configs/delete.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: parseInt(this.dataset.configId) })
            })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.success) {
                    configRow.remove();
                } else {
                    alert("Ошибка удаления.");
                    configRow.style.opacity = "1";
                }
            })
            .catch(() => {
                alert("Произошла сетевая ошибка.");
                configRow.style.opacity = "1";
            });
        });
    });
});
</script>
</body>
</html>
