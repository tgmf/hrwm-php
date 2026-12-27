<?php
// views/modules/analytics/analyticsTemplatesView.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Шаблоны аналитики</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="container mt-5">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fa-solid fa-chart-bar me-2"></i>Шаблоны аналитики</h4>
            <button class="btn btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#templateModal"
                    data-template-id="0"
                    data-template-name=""
                    data-template-description=""
                    data-template-text="">
                <i class="fa-solid fa-plus me-2"></i>Создать шаблон
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($templates)): ?>
                <div class="alert alert-info text-center">
                    У вас еще нет ни одного шаблона. Нажмите кнопку выше, чтобы создать первый.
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
                            <?php foreach ($templates as $tpl): ?>
                            <?php $can_change = $tpl['id_user'] !== null && $objAccess->canChangeShared('analytics', $tpl); ?>
                            <tr id="template-row-<?= $tpl['id'] ?>">
                                <td>
                                    <strong class="template-name"><?= htmlspecialchars($tpl['name']) ?></strong>
                                </td>
                                <td>
                                    <?php if ($tpl['id_user'] === null): ?>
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
                                                data-bs-target="#templateModal"
                                                data-template-id="<?= $tpl['id'] ?>"
                                                data-template-name="<?= htmlspecialchars($tpl['name']) ?>"
                                                data-template-description="<?= htmlspecialchars($tpl['description'] ?? '') ?>"
                                                data-template-text="<?= htmlspecialchars($tpl['template_text']) ?>"
                                                title="Редактировать">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm clone-template-btn"
                                            data-template-id="<?= $tpl['id'] ?>"
                                            title="Клонировать">
                                        <i class="fa-solid fa-clone"></i>
                                    </button>
                                    <?php if ($can_change): ?>
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm delete-template-btn"
                                                data-template-id="<?= $tpl['id'] ?>"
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
<div class="modal fade" id="templateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="templateModalTitle">Шаблон</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal_template_id">
                <div class="mb-3">
                    <label for="modal_template_name" class="form-label">Название <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="modal_template_name"
                           placeholder="Например: Воронка кандидатов">
                </div>
                <div class="mb-3">
                    <label for="modal_template_description" class="form-label">Описание <span class="text-muted fw-normal">(необязательно)</span></label>
                    <textarea class="form-control" id="modal_template_description" rows="2"
                            placeholder="Комментарий для администратора..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Вставить переменную</label>
                    <div class="input-group input-group-sm">
                        <select class="form-select" id="templateVarSelect">
                            <option value="">Выбрать переменную...</option>
                        </select>
                        <button class="btn btn-outline-secondary" type="button" id="templateInsertVarBtn">Вставить</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="modal_template_text" class="form-label">Текст шаблона <span class="text-danger">*</span></label>
                    <small class="form-text text-muted d-block mb-1">
                        Используйте <code>{tag:agg.avg.total_score}</code> для агрегированных метрик
                        и <code>{tag:var_name}</code> для обычных переменных сценария.
                    </small>
                    <textarea class="form-control font-monospace" id="modal_template_text" rows="15"
                              placeholder="📊 Воронка&#10;&#10;Старт: {agg.count.subscribers}&#10;Анкета: {agg.count.attempt_count}"></textarea>

                    <!-- Variable reference accordion -->
                    <div class="accordion accordion-flush mt-2" id="templateHelpAccordion">
                        <div class="accordion-item border rounded">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-2 small" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#templateHelpBody">
                                    📖 Справка по переменным
                                </button>
                            </h2>
                            <div id="templateHelpBody" class="accordion-collapse collapse">
                                <div class="accordion-body pt-2 pb-3 small">

                                    <p class="text-muted mb-2">Синтаксис: <code>{tag:agg.func.var_name}</code> — агрегация по всем пользователям бота в рамках тега.</p>
                                    <p class="text-muted mb-3">Так же доступны переменные из настроек сценария.</p>

                                    <strong class="d-block mb-1">Встроенные переменные</strong>
                                    <table class="table table-sm table-bordered mb-3">
                                        <tbody>
                                            <tr><td><code>{default:agg.funnel.started}</code></td><td>Всего запустили бота</td></tr>
                                            <tr><td><code>{default:agg.funnel.applied}</code></td><td>Начали анкету</td></tr>
                                            <tr><td><code>{default:agg.funnel.dropped}</code></td><td>Отсеяны</td></tr>
                                            <tr><td><code>{default:agg.funnel.booked}</code></td><td>Записались</td></tr>
                                            <tr><td><code>{default:agg.funnel.cancelled}</code></td><td>Отменили</td></tr>
                                            <tr><td><code>{default:agg.funnel.stuck}</code></td><td>Прошли анкету, нет записи</td></tr>
                                            <tr><td><code>{default:agg.funnel.blocked}</code></td><td>Отписались от бота (входят в число запустивших)</td></tr>
                                            <tr><td><code>{default:agg.avg.subscribed_days}</code></td><td>Сколько дней в среднем были подписаны отписавшиеся</td></tr>
                                        </tbody>
                                    </table>

                                    <strong class="d-block mb-1">Динамические функции</strong>
                                    <table class="table table-sm table-bordered mb-2">
                                        <thead class="table-light">
                                            <tr><th>Функция</th><th>Пример</th><th>Описание</th></tr>
                                        </thead>
                                        <tbody class="small">
                                            <tr><td><code>agg.count</code></td><td><code>{agg.count.application_passed}</code></td><td>Кол-во пользователей, у которых переменная задана и не false/0</td></tr>
                                            <tr><td><code>agg.avg</code></td><td><code>{agg.avg.total_score}</code></td><td>Среднее значение (1 знак после запятой)</td></tr>
                                            <tr><td><code>agg.sum</code></td><td><code>{promo:agg.sum.bonus_points}</code></td><td>Сумма значений</td></tr>
                                            <tr><td><code>agg.min</code></td><td><code>{quiz2:agg.min.total_score}</code></td><td>Минимальное значение</td></tr>
                                            <tr><td><code>agg.max</code></td><td><code>{quiz2:agg.max.total_score}</code></td><td>Максимальное значение</td></tr>
                                            <tr><td><code>agg.median</code></td><td><code>{agg.median.total_score}</code></td><td>Медиана (1 знак после запятой)</td></tr>
                                        </tbody>
                                    </table>
                                    <p class="text-muted mb-0">Тег скоупит на конкретный сценарий. Пример: <code>{interview:agg.avg.total_score}</code></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-primary" id="saveTemplateBtn">Сохранить</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {

    // Populate modal on open (handles both create and edit)
    const templateModalEl = document.getElementById("templateModal");
    templateModalEl.addEventListener("show.bs.modal", function(event) {
        const button = event.relatedTarget;
        const id   = button.dataset.templateId;
        const name = button.dataset.templateName;
        const description = button.dataset.templateDescription || "";
        const text = button.dataset.templateText;

        document.getElementById("templateModalTitle").textContent = id === "0" ? "Новый шаблон" : "Редактировать шаблон";
        document.getElementById("modal_template_id").value  = id;
        document.getElementById("modal_template_name").value = name;
        document.getElementById("modal_template_description").value = description;
        document.getElementById("modal_template_text").value = text;
    });

    // Save (create or edit)
    document.getElementById("saveTemplateBtn").addEventListener("click", function() {
        const thisButton = this;
        const id   = parseInt(document.getElementById("modal_template_id").value);
        const name = document.getElementById("modal_template_name").value.trim();
        const description = document.getElementById("modal_template_description").value.trim();
        const text = document.getElementById("modal_template_text").value.trim();

        if (!name || !text) {
            alert("Заполните название и текст шаблона.");
            return;
        }

        thisButton.disabled = true;
        thisButton.textContent = "Сохранение...";

        fetch("/../../../processing/analytics/templates/save.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id, name, description, template_text: text })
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
    document.querySelectorAll(".clone-template-btn").forEach(button => {
        button.addEventListener("click", function() {
            const templateRow = document.getElementById("template-row-" + this.dataset.templateId);
            const templateName = templateRow.querySelector(".template-name").textContent.trim();

            if (!confirm(`Клонировать шаблон "${templateName}"?`)) return;

            this.disabled = true;

            fetch("/../../../processing/analytics/templates/clone.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: parseInt(this.dataset.templateId) })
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
    document.querySelectorAll(".delete-template-btn").forEach(button => {
        button.addEventListener("click", function() {
            const templateRow = document.getElementById("template-row-" + this.dataset.templateId);
            const templateName = templateRow.querySelector(".template-name").textContent.trim();

            if (!confirm(`Вы уверены, что хотите удалить шаблон "${templateName}"?\n\nЭто действие необратимо.`)) return;

            templateRow.style.opacity = "0.5";

            fetch("/../../../processing/analytics/templates/delete.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: parseInt(this.dataset.templateId) })
            })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.success) {
                    templateRow.remove();
                } else {
                    alert("Ошибка удаления.");
                    templateRow.style.opacity = "1";
                }
            })
            .catch(() => {
                alert("Произошла сетевая ошибка.");
                templateRow.style.opacity = "1";
            });
        });
    });

    // Populate agg var select
    const aggVariables = <?php echo $agg_variables_json; ?>;
    const varSelect = document.getElementById("templateVarSelect");
    for (const [key, data] of Object.entries(aggVariables)) {
        const opt = document.createElement("option");
        opt.value = key;
        opt.textContent = key + " — " + data.label;
        varSelect.appendChild(opt);
    }

    document.getElementById("templateInsertVarBtn").addEventListener("click", function() {
        const textarea = document.getElementById("modal_template_text");
        const val = varSelect.value;
        if (!val) return;
        const start = textarea.selectionStart;
        const end   = textarea.selectionEnd;
        textarea.value = textarea.value.substring(0, start) + val + textarea.value.substring(end);
        textarea.focus();
        textarea.selectionEnd = start + val.length;
        varSelect.selectedIndex = 0;
    });
});
</script>
</body>
</html>