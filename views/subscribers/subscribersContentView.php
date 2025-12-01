<?php
//	subscribersContentView.php
//	вид списка подписчиков 

// Контейнер всей формы
echo '<div class="container mt-4">'; 

// ========================================
// ДОБАВЛЯЕМ ФИЛЬТРЫ ВЫШЕ ТАБЛИЦЫ
// ========================================

// Current filter from session
$current_filter = $_SESSION['subscribers_filter'] ?? [];
$selected_bot = $current_filter['id_bot'] ?? '';
$selected_scenario = $current_filter['id_scenario'] ?? '';
$selected_banned = $current_filter['is_banned'] ?? '';
$selected_stuck = $current_filter['stuck_on_step'] ?? '';
$selected_has_booking = $current_filter['has_active_booking'] ?? '';
$date_from = $current_filter['date_from'] ?? '';
$date_to = $current_filter['date_to'] ?? '';
$filter_tag = $current_filter['filter_tag'] ?? '';
$current_state = $current_filter['current_state'] ?? '';
$days_since_visit = $current_filter['days_since_last_visit'] ?? '';
$cancel_min = $current_filter['cancellation_count_min'] ?? '';
$reschedule_min = $current_filter['reschedule_count_min'] ?? '';
$scenario_var = $current_filter['scenario_variable'] ?? '';
$scenario_var_val = $current_filter['scenario_variable_value'] ?? '';

// Если есть days_since_created, конвертируем в date_from для отображения
if (isset($current_filter['days_since_created']) && $current_filter['days_since_created'] > 0) {
	$days = (int)$current_filter['days_since_created'];
	$date_from = date('Y-m-d', strtotime("-$days days"));
}

// Active group name (if loaded from group)
$active_group_name = '';
$active_filter_summary = [];

$scenario_disabled = !empty($selected_bot);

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
					<select class="form-select" name="filter_id_scenario" id="filterScenarioSelect"' . ($scenario_disabled ? ' disabled' : '') . '>
						<option value="">Все сценарии</option>';
if (!empty($AllScenarios)) {
    foreach ($AllScenarios as $scenario) {
        $selected = ($selected_scenario == $scenario['id']) ? ' selected' : '';
        echo '<option value="' . $scenario['id'] . '"' . $selected . '>' . htmlspecialchars($scenario['name']) . '</option>';
    }
}
echo '				</select>
					<small class="text-muted">' . ($scenario_disabled ? 'Недоступно при выборе бота' : '') . '</small>
				</div>
                <div class="col-md-3">
                    <label class="form-label">На шаге</label>
                    <input type="text" class="form-control" name="filter_current_state" value="' . htmlspecialchars($current_state) . '" placeholder="waiting_booking">
                </div>
				<div class="col-md-3">
					<label>Застрявшие</label>
					<select class="form-select" name="filter_stuck_on_step">
                        <option value="">Все</option>
                        <option value="1"' . ($selected_stuck === '1' ? ' selected' : '') . '>Только застрявшие</option>
                        <option value="0"' . ($selected_stuck === '0' ? ' selected' : '') . '>Не застрявшие</option>
                    </select>
				</div>
			</div>
            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-3">
                    <label class="form-label">Зарегистрирован с</label>
                    <input type="date" class="form-control" name="filter_date_from" value="' . htmlspecialchars($date_from) . '">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Зарегистрирован до</label>
                    <input type="date" class="form-control" name="filter_date_to" value="' . htmlspecialchars($date_to) . '">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Не заходили (дней)</label>
                    <input type="number" class="form-control" name="filter_days_since_last_visit" min="0" value="' . htmlspecialchars($days_since_visit) . '" placeholder="30">
                </div>
				<div class="col-md-3">
					<label class="form-label">Статус</label>
					<select class="form-select" name="filter_is_banned">
						<option value="">Все</option>
						<option value="0"' . ($selected_banned === '0' ? ' selected' : '') . '>Активные</option>
						<option value="1"' . ($selected_banned === '1' ? ' selected' : '') . '>Заблокированные</option>
					</select>
				</div>
            </div>
			<div class="row g-3 align-items-end mb-3">
                <div class="col-md-3">
                    <label class="form-label">Активная бронь</label>
                    <select class="form-select" name="filter_has_active_booking">
                        <option value="">Все</option>
                        <option value="1"' . ($selected_has_booking === '1' ? ' selected' : '') . '>Есть активная</option>
                        <option value="0"' . ($selected_has_booking === '0' ? ' selected' : '') . '>Нет брони</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Отмен >=</label>
                    <input type="number" class="form-control" name="filter_cancellation_count_min" min="0" value="' . htmlspecialchars($cancel_min) . '">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Переносов >=</label>
                    <input type="number" class="form-control" name="filter_reschedule_count_min" min="0" value="' . htmlspecialchars($reschedule_min) . '">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Тег брони</label>
                    <input type="text" class="form-control" name="filter_tag" value="' . htmlspecialchars($filter_tag) . '" placeholder="tech_round">
                    <small class="text-muted">Ищет в бронях, истории, переменных</small>
                </div>
			</div>';
			// TODO: tag-var pair filtering UI
			// <div class="row g-3 align-items-end">
			// 	<div class="col-md-3">
			// 		<label class="form-label">Тег</label>
			// 		<input type="text" class="form-control" name="filter_tag" value="' . htmlspecialchars($filter_tag) . '" placeholder="vip">
			// 	</div>
			// 	<div class="col-md-3">
			// 		<label class="form-label">Переменная сценария</label>
			// 		<input type="text" class="form-control" name="filter_scenario_variable" value="' . htmlspecialchars($scenario_var) . '" placeholder="user_level">
			// 	</div>
			// 	<div class="col-md-3">
			// 		<label class="form-label">Значение переменной</label>
			// 		<input type="text" class="form-control" name="filter_scenario_variable_value" value="' . htmlspecialchars($scenario_var_val) . '" placeholder="gold">
			// 	</div>
			// </div>
echo '<div class="row mt-3">
				<div class="accordion mb-3" id="advancedQueryAccordion">
					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jsonQueryCollapse">
								🔧 Расширенный JSON-запрос
							</button>
						</h2>
						<div id="jsonQueryCollapse" class="accordion-collapse collapse">
							<div class="accordion-body">
								<form method="POST" action="../../siteRouter.php">
									<div class="mb-3">
										<label class="form-label">JSON-фильтр</label>
										<textarea class="form-control font-monospace" name="json_query" rows="8" placeholder=\'{"is_banned":"0","days_since_last_visit":30}\'>' . 
										(isset($_SESSION['subscribers_json_query']) ? htmlspecialchars($_SESSION['subscribers_json_query']) : '') . 
										'</textarea>
										<small class="text-muted">
											Введите JSON с любыми полями. 
											<a href="#" data-bs-toggle="modal" data-bs-target="#jsonReferenceModal">Справка по полям</a>
										</small>
									</div>
									<button type="submit" name="apply_json_filter" class="btn btn-primary">Применить JSON</button>
									<button type="submit" name="clear_filter" class="btn btn-warning">Очистить</button>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="d-flex gap-2 align-items-end">
				<button type="submit" name="apply_filter" class="btn btn-success">Применить</button>
				<button type="submit" name="clear_filter" class="btn btn-secondary">Сбросить</button>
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

echo '</div>
<script>
// Enable/disable scenario dropdown based on bot selection
document.getElementById(\'filterBotSelect\').addEventListener(\'change\', function() {
    var scenarioSelect = document.getElementById(\'filterScenarioSelect\');
    var helpText = scenarioSelect.nextElementSibling;
    
    if (this.value === \'\') {
        // No bot selected - enable scenario
        scenarioSelect.disabled = false;
        helpText.textContent = \'\';
    } else {
        // Bot selected - disable scenario and clear selection
        scenarioSelect.disabled = true;
        scenarioSelect.value = \'\';
        helpText.textContent = \'Недоступно при выборе бота\';
    }
});
</script>S';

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
echo '
<!-- JSON Reference Modal -->
<div class="modal fade" id="jsonReferenceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Справка по JSON-фильтрам</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre class="bg-light p-3" style="font-size: 0.85rem; max-height: 500px; overflow-y: auto;">
// SUBSCRIBERS TABLE
"chat_id": "123456789"
"first_name": "John"             // LIKE поиск
"is_banned": "0"                 // 0=активен, 1=забанен
"date_time_created_from": "2024-01-01"
"days_since_created": 7
"cancellation_count_min": 2

// FSM_SUBSCRIBERS TABLE
"id_scenario": 5
"current_state": "waiting_booking"
"stuck_on_step": "1"
"days_since_last_visit": 30

// SCENARIO VARIABLES
"scenario_variable_exists": "screening:total_score"
"scenario_variable_gt": {"screening:total_score": 70}
"scenario_variable_eq": {"screening:status": "passed"}

// BOOKINGS
"has_active_booking": "1"
"booking_tag": "tech_round"
"cancellation_count_min": 2

// HISTORY
"history_tag": "screening"
"total_score_min": 70

// ПРИМЕРЫ:
{"is_banned":"0","days_since_last_visit":30}
{"id_scenario":5,"has_active_booking":"0"}
{"filter_tag":"tech","scenario_variable_gt":{"screening:total_score":85}}
                </pre>
            </div>
        </div>
    </div>
</div>
';
?>