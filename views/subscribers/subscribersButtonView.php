<?php
// subscribersButtonView.php
// Кнопки управления группами подписчиков

// === SAVE GROUP MODAL CONTENT ===
$saveGroupContent = '
<div class="mb-3">
	<label class="form-label">Название группы</label>
	<input type="text" class="form-control" name="group_name" required placeholder="Например: Активные пользователи за месяц">
</div>
<div class="mb-3">
	<label class="form-label">Описание (необязательно)</label>
	<textarea class="form-control" name="group_description" rows="2" placeholder="Краткое описание группы"></textarea>
</div>
';

// === LOAD GROUP MODAL CONTENT ===
$loadGroupContent = '<div class="list-group">';

if (!empty($saved_groups)) {
	foreach ($saved_groups as $group) {
		$is_system = ($group['id_user'] === null || $group['id_user'] === NULL);
		$delete_btn = '';
		
		// Only user's own groups can be deleted
		if (!$is_system) {
			$delete_btn = '
				<form method="POST" action="../../siteRouter.php" style="display:inline;" onsubmit="return confirm(\'Удалить группу?\');">
					<input type="hidden" name="group_id" value="' . $group['id'] . '">
					<button type="submit" name="delete_group" class="btn btn-sm btn-danger ms-2">
						<i class="bi bi-trash"></i>
					</button>
				</form>
			';
		}
		
		$badge = $is_system ? '<span class="badge bg-info">Системная</span>' : '<span class="badge bg-success">Моя</span>';
		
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
		</div>
		';
	}
} else {
	$loadGroupContent .= '<p class="text-muted p-3">Нет сохраненных групп</p>';
}

$loadGroupContent .= '</div>';

// === EXPORT CSV MODAL CONTENT ===
$exportContent = '
<p>Вы уверены, что хотите экспортировать список подписчиков в CSV?</p>
<p class="text-muted">Будет экспортировано записей: <strong>' . $CountAllSubscribersByFiltStatus . '</strong></p>
';

// === SEND MESSAGE MODAL CONTENT ===
$sendMessageContent = '
<div class="mb-3">
	<label class="form-label">Сообщение</label>
	<textarea class="form-control" name="message_template" rows="5" required placeholder="Используйте переменные: {first_name}, {last_name}, {username}"></textarea>
	<small class="form-text text-muted">Доступные переменные: {first_name}, {last_name}, {username}, {chat_id}</small>
</div>
<div class="alert alert-warning">
	<strong>Внимание!</strong> Сообщение будет отправлено всем подписчикам из текущего фильтра (' . $CountAllSubscribersByFiltStatus . ' чел.)
</div>
';

// === MODAL BUTTONS ===
$objView->view_modal_buttons(
	['💾 Сохранить группу', '📂 Загрузить группу', '📤 Экспорт CSV', '✉️ Отправить сообщение'],
	['success', 'primary', 'primary', 'primary'],
	['modalSaveGroup', 'modalLoadGroup', 'modalExportCSV', 'modalSendMessage']
);

// === MODAL WINDOWS ===
$ids = ['modalSaveGroup', 'modalLoadGroup', 'modalExportCSV', 'modalSendMessage'];
$titles = ['Сохранить текущий фильтр', 'Загрузить сохраненную группу', 'Экспорт в CSV', 'Отправить сообщение'];
$contents = [
	$saveGroupContent,
	$loadGroupContent,
	$exportContent,
	$sendMessageContent
];

$buttons = [
	$objView->btn_into_modal('Сохранить', 'submit', 'success', 'save_filter_as_group', 'save_filter_as_group', '../../siteRouter.php', 'save_filter_as_group'),
	'', // No button needed for load (buttons are inline)
	$objView->btn_into_modal('Экспорт', 'submit', 'secondary', 'export_csv', 'export_csv', '../../siteRouter.php', 'export_csv'),
	$objView->btn_into_modal('Отправить', 'submit', 'primary', 'send_bulk_message', 'send_bulk_message', '../../siteRouter.php', 'send_bulk_message')
];

$objView->view_modal_windows($ids, $titles, $contents, $buttons);
?>