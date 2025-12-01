<?php
//	subscribersContentView.php
//	вид списка подписчиков 

// Контейнер всей формы
echo '<div class="container mt-4">'; 

// ========================================
// ДОБАВЛЯЕМ ФИЛЬТРЫ ВЫШЕ ТАБЛИЦЫ
// ========================================

// Current filter from session
$current_filter = isset($_SESSION['subscribers_filter']) ? $_SESSION['subscribers_filter'] : [];
$selected_bot = isset($current_filter['id_bot']) ? $current_filter['id_bot'] : '';
$selected_scenario = isset($current_filter['id_scenario']) ? $current_filter['id_scenario'] : '';
$selected_banned = isset($current_filter['is_banned']) ? $current_filter['is_banned'] : '';
$date_from = isset($current_filter['date_from']) ? $current_filter['date_from'] : '';
$date_to = isset($current_filter['date_to']) ? $current_filter['date_to'] : '';

// Если есть days_since_created, конвертируем в date_from для отображения
if (isset($current_filter['days_since_created']) && $current_filter['days_since_created'] > 0) {
	$days = (int)$current_filter['days_since_created'];
	$date_from = date('Y-m-d', strtotime("-$days days"));
}

// Active group name (if loaded from group)
$active_group_name = '';
$active_filter_summary = [];

if (!empty($saved_groups)) {
	foreach ($saved_groups as $group) {
		$group_criteria = json_decode($group['filter_criteria'], true);
		if ($group_criteria == $current_filter) {
			$active_group_name = $group['group_name'];
			break;
		}
	}
}

// Собираем описание активного фильтра
if (!empty($current_filter)) {
	if (isset($current_filter['id_bot']) && $current_filter['id_bot'] !== '') {
		$bot_name = '';
		foreach ($AllGetBots as $bot) {
			if ($bot['id_bot'] == $current_filter['id_bot']) {
				$bot_name = $bot['bot_name_user'];
				break;
			}
		}
		if ($bot_name) {
			$active_filter_summary[] = 'Бот: ' . htmlspecialchars($bot_name);
		}
	}
	
	if (isset($current_filter['is_banned']) && $current_filter['is_banned'] !== '') {
		$active_filter_summary[] = 'Статус: ' . ($current_filter['is_banned'] === '0' ? 'Активные' : 'Заблокированные');
	}
	
	if (isset($current_filter['days_since_created']) && $current_filter['days_since_created'] > 0) {
		$active_filter_summary[] = 'За последние ' . $current_filter['days_since_created'] . ' дней';
	} else {
		if (isset($current_filter['date_from']) && $current_filter['date_from'] !== '') {
			$active_filter_summary[] = 'С: ' . $current_filter['date_from'];
		}
		if (isset($current_filter['date_to']) && $current_filter['date_to'] !== '') {
			$active_filter_summary[] = 'По: ' . $current_filter['date_to'];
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
	$selected = ($selected_bot == $bot['id_bot']) ? ' selected' : '';
	echo '<option value="' . $bot['id_bot'] . '"' . $selected . '>' . htmlspecialchars($bot['bot_name_user']) . '</option>';
}

echo '
					</select>
				</div>
				<div class="col-md-3">
					<label>Сценарий</label>
					<select name="filter_id_scenario">
						<option value="">Все сценарии</option>';
foreach ($AllScenarios as $scen) {
	$selected = ($selected_scenario == $scen['id']) ? ' selected' : '';
	echo '<option value="'.$scen['id'].'"' . $selected . '>'.$scen['name'].'</option>';
}
echo '</select>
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
					<label>Застрявшие</label>
					<select name="filter_stuck_on_step">
						<option value="">Все</option>
						<option value="1">Только застрявшие</option>
						<option value="0">Не застрявшие</option>
					</select>
				</div>
			</div>
			<div class="row g-3 align-items-end mt-2">
				<div class="col-md-2">
					<label class="form-label">Дата с</label>
					<input type="date" class="form-control" name="filter_date_from" value="' . htmlspecialchars($date_from) . '">
				</div>
				<div class="col-md-2">
					<label class="form-label">Дата по</label>
					<input type="date" class="form-control" name="filter_date_to" value="' . htmlspecialchars($date_to) . '">
				</div>
				<div class="col-md-3">
					<label>Не заходили (дней)</label>
					<input type="number" name="filter_days_since_last_visit" min="0" placeholder="30">
					<small class="text-muted">Пусто = игнорировать</small>
				</div>
			</div>
			<div class="row g-3 align-items-end mt-3">
    			<div class="col-md-2">
					<label>Есть бронь</label>
					<select name="filter_has_active_booking">
						<option value="">Все</option>
						<option value="1">Есть активная</option>
						<option value="0">Нет брони</option>
					</select>
				</div>
				<div class="col-md-3">
					<label>Тег бронирования</label>
					<input type="text" name="filter_booking_tag" placeholder="tech_round_1">
					<small class="text-muted">Ищет в block_tags</small>
				</div>
				<div class="col-md-2">
					<label>Отмен >=</label>
					<input type="number" name="filter_cancellation_count_min" min="0">
				</div>
				<div class="col-md-2">
					<label>Переносов >=</label>
					<input type="number" name="filter_reschedule_count_min" min="0">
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
echo '<div class="mb-3 d-flex align-items-center flex-wrap gap-2">';

if (!empty($active_group_name)) {
	echo '<span class="badge bg-info fs-6 px-3 py-2">📂 Группа: ' . htmlspecialchars($active_group_name) . '</span>';
}

if (!empty($active_filter_summary)) {
	echo '<span class="badge bg-primary fs-6 px-3 py-2">🔍 ' . implode(' | ', $active_filter_summary) . '</span>';
}

echo '<span class="badge bg-secondary fs-6 px-3 py-2">📊 Найдено: ' . $CountAllSubscribersByFiltStatus . '</span>';

if (!empty($current_filter)) {
	echo '<form method="POST" action="../../siteRouter.php" style="display:inline;">
		<button type="submit" name="clear_filter" class="btn btn-warning">✖ Очистить фильтр</button>
	</form>';
}

echo '</div>';

// ========================================
// СУЩЕСТВУЮЩАЯ ТАБЛИЦА (НЕ МЕНЯЕМ)
// ========================================
$objView->viewSubscribersTable(
	$AllIdUserIdFilterSubscribers, 		// массив с подписчиками
	$AllGetBots, 				// массив с ботами
	'Подписчики',				// заголовок (убрал счетчик, он уже выше)
	'table-success sticky-top',	// класс шапки таблицы table-success sticky-top
	''							// basket or work
);

echo '</div>'; // Закрытие контейнера	
?>