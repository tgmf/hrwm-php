<?
//	subscribersContentView.php
//	вид списка подписчиков 
// Контейнер всей формы
echo '<div class="container mt-4">'; 

// Current filter from session
$current_filter = isset($_SESSION['subscribers_filter']) ? $_SESSION['subscribers_filter'] : [];
$selected_bot = isset($current_filter['id_bot']) ? $current_filter['id_bot'] : '';
$selected_banned = isset($current_filter['is_banned']) ? $current_filter['is_banned'] : '';
$date_from = isset($current_filter['date_from']) ? $current_filter['date_from'] : '';
$date_to = isset($current_filter['date_to']) ? $current_filter['date_to'] : '';

// Active group name (if loaded from group)
$active_group_name = '';
if (!empty($saved_groups)) {
	foreach ($saved_groups as $group) {
		$group_criteria = json_decode($group['filter_criteria'], true);
		if ($group_criteria == $current_filter) {
			$active_group_name = $group['group_name'];
			break;
		}
	}
}

// === INLINE FILTER FORM ===
echo '
<form method="POST" action="../../siteRouter.php" class="mb-3">
	<div class="card">
		<div class="card-body">
			<h5 class="card-title mb-3">Фильтры</h5>
			<div class="row g-3 align-items-end">
				<div class="col-md-3">
					<label class="form-label">Бот</label>
					<select class="form-select" name="filter_id_bot">
						<option value="">Все боты</option>';

foreach ($AllGetBots as $bot) {
	$selected = ($selected_bot == $bot['id_bot']) ? 'selected' : '';
	echo '<option value="' . $bot['id_bot'] . '" ' . $selected . '>' . htmlspecialchars($bot['bot_name_user']) . '</option>';
}

echo '
					</select>
				</div>
				<div class="col-md-2">
					<label class="form-label">Статус</label>
					<select class="form-select" name="filter_is_banned">
						<option value="">Все</option>
						<option value="0"' . ($selected_banned === '0' ? ' selected' : '') . '>Активные</option>
						<option value="1"' . ($selected_banned === '1' ? ' selected' : '') . '>Заблокированные</option>
					</select>
				</div>
				<div class="col-md-2">
					<label class="form-label">Дата с</label>
					<input type="date" class="form-control" name="filter_date_from" value="' . htmlspecialchars($date_from) . '">
				</div>
				<div class="col-md-2">
					<label class="form-label">Дата по</label>
					<input type="date" class="form-control" name="filter_date_to" value="' . htmlspecialchars($date_to) . '">
				</div>
				<div class="col-md-3">
					<button type="submit" name="apply_filter" class="btn btn-primary w-100">Применить</button>
				</div>
			</div>
		</div>
	</div>
</form>
';

// === CURRENT FILTER STATUS ===
echo '<div class="mb-3">';
if (!empty($active_group_name)) {
	echo '<span class="badge bg-info me-2">Группа: ' . htmlspecialchars($active_group_name) . '</span>';
}
echo '<span class="badge bg-secondary me-2">Найдено: ' . $CountAllSubscribersByFiltStatus . '</span>';
if (!empty($current_filter)) {
	echo '<form method="POST" action="../../siteRouter.php" style="display:inline;">
		<button type="submit" name="clear_filter" class="btn btn-warning">Очистить фильтр</button>
	</form>';
}
echo '</div>';

$objView->viewSubscribersTable(
	$AllIdUserIdFilterSubscribers, 		// массив с подписчиками
	$AllGetBots, 				// массив с ботами
	'Подписчики: '.$CountAllSubscribersByFiltStatus,				// заголовок
	'table-success sticky-top',	// класс шапки таблицы table-success sticky-top
	''							// basket or work
);
echo '</div>'; // Закрытие контейнера	
?>