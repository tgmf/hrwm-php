<?php
// subscribersButtonView.php

$has_filter = !empty($_SESSION['subscribers_filter']);

// === COMPUTE SELECTION COUNT ===
$is_exclude_mode = !empty($_SESSION['select_all_filtered']);
if ($is_exclude_mode) {
    $selection_count = $CountAllSubscribersByFiltStatus - count($_SESSION['deselected_subscribers']);
    $has_selections = true;
} else {
    $selection_count = count($_SESSION['selected_subscribers'] ?? []);
    $has_selections = $selection_count > 0;
}

// === SAVE GROUP MODAL ===
if ($has_filter) {
    $saveGroupContent = '
    <div class="alert alert-info mb-3">
        <strong>Текущий фильтр будет сохранен как группа</strong>
    </div>
    <div class="mb-3">
        <label class="form-label">Название группы <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="group_name" required placeholder="Например: Активные пользователи за месяц" form="save_filter_as_group">
    </div>
    <div class="mb-3">
        <label class="form-label">Описание (необязательно)</label>
        <textarea class="form-control" name="group_description" rows="2" placeholder="Краткое описание группы" form="save_filter_as_group"></textarea>
    </div>';
} else {
    $saveGroupContent = '
    <div class="alert alert-warning">
        <strong>Внимание!</strong> Сначала примените фильтр, затем сохраните его как группу.
    </div>
    <p class="text-muted">Для создания группы:</p>
    <ol>
        <li>Настройте фильтры (бот, статус, даты)</li>
        <li>Нажмите "Применить"</li>
        <li>Откройте это окно снова для сохранения</li>
    </ol>';
}

// === LOAD GROUP MODAL ===
$loadGroupContent = '<div class="list-group mb-3">';
if (!empty($saved_groups)) {
    foreach ($saved_groups as $group) {
        $is_system = ($group['id_user'] === null || $group['id_user'] === NULL);
        $delete_btn = '';
        if ($objAccess->canChangeGroup($group)) {
            $delete_btn = '
            <form method="POST" action="../../siteRouter.php" style="display:inline;" onsubmit="return confirm(\'Удалить группу?\');">
                <input type="hidden" name="group_id" value="' . $group['id'] . '">
                <button type="submit" name="delete_group" class="btn btn-sm btn-danger ms-2">
                    <i class="bi bi-trash"></i>
                </button>
            </form>';
        }
        $badge = $is_system ? '<span class="badge bg-info">Системная</span>' : '<span class="badge bg-success">Аккаунта</span>';
        $loadGroupContent .= '
        <div class="list-group-item d-flex justify-content-between align-items-start">
            <div class="flex-grow-1">
                <div class="d-flex align-items-center mb-1">
                    <strong>' . htmlspecialchars($group['group_name']) . '</strong>
                    <span class="ms-2">' . $badge . '</span>
                </div>
                <small class="text-muted">' . htmlspecialchars($group['description']) . '</small>
            </div>
            <div class="btn-group">
                <form method="POST" action="../../siteRouter.php" style="display:inline;">
                    <input type="hidden" name="group_id" value="' . $group['id'] . '">
                    <button type="submit" name="load_group" class="btn btn-sm btn-primary">Загрузить</button>
                </form>
                ' . $delete_btn . '
            </div>
        </div>';
    }
} else {
    $loadGroupContent .= '<p class="text-muted p-3">Нет сохраненных групп</p>';
}
$loadGroupContent .= '</div>';

// === EXPORT CSV MODAL ===
if ($has_selections) {
    $exportContent = '
    <p>Экспортировать список подписчиков в CSV файл?</p>
    <div class="alert alert-success mb-3">
        <strong>✓ Будет экспортировано ' . $selection_count . ' выбранных подписчиков</strong>
    </div>
    <p class="text-muted">Всего в фильтре: <strong>' . $CountAllSubscribersByFiltStatus . '</strong></p>';
} else {
    $exportContent = '
    <p>Экспортировать список подписчиков в CSV файл?</p>
    <div class="alert alert-warning">
        <strong>Совет:</strong> Используйте чекбоксы для экспорта только выбранных подписчиков.
    </div>
    <p class="text-muted">Будет экспортировано записей: <strong>' . $CountAllSubscribersByFiltStatus . '</strong></p>';
}

// === SEND MESSAGE MODAL ===
$sendMessageContent = '
<div class="mb-3">
    <label class="form-label">Сообщение <span class="text-danger">*</span></label>
    <textarea class="form-control" name="message_template" rows="5" required placeholder="Используйте переменные: {first_name}, {last_name}, {username}" form="send_bulk_messages"></textarea>
    <small class="form-text text-muted">Доступные переменные: {first_name}, {last_name}, {username}, {chat_id}</small>
</div>';

if ($has_selections) {
    $sendMessageContent .= '
    <div class="alert alert-success">
        <strong>✓ Сообщение будет отправлено ' . $selection_count . ' выбранным подписчикам</strong>
    </div>
    <p class="text-muted">Всего в фильтре: <strong>' . $CountAllSubscribersByFiltStatus . '</strong></p>';
} else {
    $sendMessageContent .= '
    <div class="alert alert-warning">
        <strong>Внимание!</strong> Сообщение будет отправлено всем подписчикам из текущего фильтра (' . $CountAllSubscribersByFiltStatus . ' чел.)
    </div>
    <p class="text-muted small">💡 <strong>Совет:</strong> Используйте чекбоксы в таблице для отправки только выбранным подписчикам.</p>';
}

// === MODAL BUTTONS === (экспорт и отправка — только с этими разрешениями)
$shown = [true, true, $objAccess->can('export'), $objAccess->can('bulk')];
$only_shown = function (array $items) use ($shown) {
    return array_values(array_filter($items, function ($i) use ($shown) { return $shown[$i]; }, ARRAY_FILTER_USE_KEY));
};
$objView->view_modal_buttons(
    $only_shown(['💾 Сохранить группу', '📂 Загрузить группу', '📤 Экспорт CSV', '✉️ Отправить сообщение']),
    $only_shown(['success', 'primary', 'primary', 'primary']),
    $only_shown(['modalSaveGroup', 'modalLoadGroup', 'modalExportCSV', 'modalSendMessage'])
);

// === MODAL WINDOWS ===
$ids      = ['modalSaveGroup', 'modalLoadGroup', 'modalExportCSV', 'modalSendMessage'];
$titles   = ['Сохранить текущий фильтр', 'Загрузить сохраненную группу', 'Экспорт в CSV', 'Отправить сообщение'];
$contents = [$saveGroupContent, $loadGroupContent, $exportContent, $sendMessageContent];
$buttons  = [
    $has_filter
        ? $objView->btn_into_modal('Сохранить', 'submit', 'success', 'save_filter_as_group', 'save_filter_as_group', '../../siteRouter.php', 'save_filter_as_group')
        : '<button type="button" class="btn btn-secondary" disabled>Сначала примените фильтр</button>',
    '',
    '<a href="../../controllers/subscribers/subscribersController.php?export_csv=1" id="exportCsvLink" class="btn btn-secondary">Экспорт</a>',
    $objView->btn_into_modal('Отправить', 'submit', 'primary', 'send_bulk_messages', 'send_bulk_messages', '../../siteRouter.php', 'send_bulk_messages')
];

$objView->view_modal_windows($only_shown($ids), $only_shown($titles), $only_shown($contents), $only_shown($buttons));
?>