<?php
//	subscribersContentView.php
//	вид списка подписчиков 

// Контейнер всей формы
echo '<div class="container mt-4 mb-5">'; 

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
<form method="POST" action="../../siteRouter.php" id="subscriberFilterForm" class="mb-3">
	<div class="card">
		<div class="card-body">
			<h5 class="card-title mb-3">Фильтры</h5>
			<div class="row g-3 align-items-end">
				<div class="col-md-3">
					<label class="form-label">Бот</label>
					<select class="form-select" name="filter_id_bot" id="filterBotSelect">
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
				</div>
                <div class="col-md-3">
                    <label class="form-label">На шаге</label>
                    <input type="text" class="form-control" name="filter_current_state" value="' . htmlspecialchars($current_state) . '">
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
                    <input type="text" class="form-control" name="filter_tag" value="' . htmlspecialchars($filter_tag) . '">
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

echo "</div>
<script>
// Enable/disable scenario dropdown based on bot selection
document.getElementById('filterBotSelect').addEventListener('change', function() {
	var scenarioSelect = document.getElementById('filterScenarioSelect');
	
	if (this.value === '') {
		// No bot selected - enable scenario
		scenarioSelect.disabled = false;
	} else {
		// Bot selected - disable scenario and clear selection
		scenarioSelect.disabled = true;
		scenarioSelect.value = '';
	}
});

// Auto-sync UI filters to JSON textarea
(function() {
	'use strict';
	
	/**
	 * Build JSON filter object from UI form values
	 */
	function buildJsonFromUI() {
		const filter = {};
		
		// Get form element
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return filter;
		
		// Bot filter
		const botSelect = form.querySelector('[name=\"filter_id_bot\"]');
		if (botSelect && botSelect.value !== '') {
			filter.id_bot = parseInt(botSelect.value);
		}
		
		// Banned status
		const bannedSelect = form.querySelector('[name=\"filter_is_banned\"]');
		if (bannedSelect && bannedSelect.value !== '') {
			filter.is_banned = bannedSelect.value;
		}
		
		// Scenario filter
		const scenarioSelect = form.querySelector('[name=\"filter_id_scenario\"]');
		if (scenarioSelect && scenarioSelect.value !== '' && !scenarioSelect.disabled) {
			filter.id_scenario = parseInt(scenarioSelect.value);
			console.log('Update JSON from scenario:', filter.id_scenario);
		}
		
		// Current state
		const stateInput = form.querySelector('[name=\"filter_current_state\"]');
		if (stateInput && stateInput.value.trim() !== '') {
			filter.current_state = stateInput.value.trim();
		}
		
		// Stuck on step
		const stuckSelect = form.querySelector('[name=\"filter_stuck_on_step\"]');
		if (stuckSelect && stuckSelect.value !== '') {
			filter.stuck_on_step = stuckSelect.value;
		}
		
		// Date from
		const dateFrom = form.querySelector('[name=\"filter_date_from\"]');
		if (dateFrom && dateFrom.value !== '') {
			filter.date_time_created_from = dateFrom.value;
		}
		
		// Date to
		const dateTo = form.querySelector('[name=\"filter_date_to\"]');
		if (dateTo && dateTo.value !== '') {
			filter.date_time_created_to = dateTo.value;
		}
		
		// Days since last visit
		const daysSinceVisit = form.querySelector('[name=\"filter_days_since_last_visit\"]');
		if (daysSinceVisit && daysSinceVisit.value !== '' && parseInt(daysSinceVisit.value) > 0) {
			filter.days_since_last_visit = parseInt(daysSinceVisit.value);
		}
		
		// Has active booking
		const hasBooking = form.querySelector('[name=\"filter_has_active_booking\"]');
		if (hasBooking && hasBooking.value !== '') {
			filter.has_active_booking = hasBooking.value;
		}
		
		// Cancellation count min
		const cancelMin = form.querySelector('[name=\"filter_cancellation_count_min\"]');
		if (cancelMin && cancelMin.value !== '' && parseInt(cancelMin.value) > 0) {
			filter.cancellation_count_min = parseInt(cancelMin.value);
		}
		
		// Reschedule count min
		const rescheduleMin = form.querySelector('[name=\"filter_reschedule_count_min\"]');
		if (rescheduleMin && rescheduleMin.value !== '' && parseInt(rescheduleMin.value) > 0) {
			filter.reschedule_count_min = parseInt(rescheduleMin.value);
		}
		
		// Filter tag
		const filterTag = form.querySelector('[name=\"filter_tag\"]');
		if (filterTag && filterTag.value.trim() !== '') {
			filter.filter_tag = filterTag.value.trim();
		}
		
		return filter;
	}
	
	/**
	 * Update UI form fields from JSON object (reverse sync)
	 */
	function updateUIFromJson(jsonObj) {
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return;
		
		// Prevent infinite loop by temporarily disabling listeners
		isUpdatingFromJson = true;
		
		// Bot filter
		const botSelect = form.querySelector('[name=\"filter_id_bot\"]');
		if (botSelect) {
			botSelect.value = jsonObj.id_bot || '';
			// Trigger change event to update scenario dropdown state
			botSelect.dispatchEvent(new Event('change'));
		}
		
		// Banned status
		const bannedSelect = form.querySelector('[name=\"filter_is_banned\"]');
		if (bannedSelect) {
			bannedSelect.value = jsonObj.is_banned || '';
		}
		
		// Scenario filter
		const scenarioSelect = form.querySelector('[name=\"filter_id_scenario\"]');
		if (scenarioSelect) {
			scenarioSelect.value = jsonObj.id_scenario || '';
			console.log('update scenario from JSON:', jsonObj.id_scenario);
		}
		
		// Current state
		const stateInput = form.querySelector('[name=\"filter_current_state\"]');
		if (stateInput) {
			stateInput.value = jsonObj.current_state || '';
		}
		
		// Stuck on step
		const stuckSelect = form.querySelector('[name=\"filter_stuck_on_step\"]');
		if (stuckSelect) {
			stuckSelect.value = jsonObj.stuck_on_step || '';
		}
		
		// Date from
		const dateFrom = form.querySelector('[name=\"filter_date_from\"]');
		if (dateFrom) {
			dateFrom.value = jsonObj.date_time_created_from || '';
		}
		
		// Date to
		const dateTo = form.querySelector('[name=\"filter_date_to\"]');
		if (dateTo) {
			dateTo.value = jsonObj.date_time_created_to || '';
		}
		
		// Days since last visit
		const daysSinceVisit = form.querySelector('[name=\"filter_days_since_last_visit\"]');
		if (daysSinceVisit) {
			daysSinceVisit.value = jsonObj.days_since_last_visit || '';
		}
		
		// Has active booking
		const hasBooking = form.querySelector('[name=\"filter_has_active_booking\"]');
		if (hasBooking) {
			hasBooking.value = jsonObj.has_active_booking || '';
		}
		
		// Cancellation count min
		const cancelMin = form.querySelector('[name=\"filter_cancellation_count_min\"]');
		if (cancelMin) {
			cancelMin.value = jsonObj.cancellation_count_min || '';
		}
		
		// Reschedule count min
		const rescheduleMin = form.querySelector('[name=\"filter_reschedule_count_min\"]');
		if (rescheduleMin) {
			rescheduleMin.value = jsonObj.reschedule_count_min || '';
		}
		
		// Filter tag
		const filterTag = form.querySelector('[name=\"filter_tag\"]');
		if (filterTag) {
			filterTag.value = jsonObj.filter_tag || '';
		}
		
		// Re-enable listeners
		setTimeout(function() {
			isUpdatingFromJson = false;
		}, 100);
	}
	
	/**
	 * Populate hidden JSON field before form submission
	 */
	function syncJsonOnSubmit(event) {
		const form = event.target;
		const hiddenJsonField = form.querySelector('#hiddenJsonQuery');
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		
		if (!hiddenJsonField) return;
		
		// If visible JSON textarea has content, use that (manual JSON entry)
		if (visibleJsonField && visibleJsonField.value.trim() !== '') {
			hiddenJsonField.value = visibleJsonField.value.trim();
		} else {
			// Otherwise, build from UI
			const filter = buildJsonFromUI();
			if (Object.keys(filter).length > 0) {
				hiddenJsonField.value = JSON.stringify(filter);
			} else {
				hiddenJsonField.value = '';
			}
		}
	}
	
	/**
	 * Update visible JSON textarea for preview (UI → JSON)
	 */
	function updateVisibleJsonTextarea() {
		// Skip if we're currently updating from JSON to avoid infinite loop
		if (isUpdatingFromJson) return;
		
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (!visibleJsonField) return;
		
		const filter = buildJsonFromUI();
		
		if (Object.keys(filter).length > 0) {
			const jsonString = JSON.stringify(filter, null, 2);
			visibleJsonField.value = jsonString;
			
			// Visual feedback
			visibleJsonField.classList.add('border-success');
			setTimeout(function() {
				visibleJsonField.classList.remove('border-success');
			}, 300);
		} else {
			visibleJsonField.value = '';
		}
	}
	
	/**
	 * Parse and sync JSON to UI (JSON → UI)
	 */
	function syncJsonToUI() {
		// Skip if we're currently updating from JSON to avoid infinite loop
		if (isUpdatingFromJson) return;
		
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (!visibleJsonField) return;
		
		const jsonText = visibleJsonField.value.trim();
		
		if (jsonText === '') {
			// Empty JSON - clear all UI fields
			updateUIFromJson({});
			return;
		}
		
		try {
			const parsed = JSON.parse(jsonText);
			if (typeof parsed === 'object' && parsed !== null) {
				updateUIFromJson(parsed);
			}
		} catch (e) {
			// Invalid JSON - don't update UI
			console.log('Invalid JSON, skipping UI sync');
		}
	}
	
	/**
	 * Sync UI to JSON on load (if filter exists)
	 */
	function syncOnLoad() {
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (!visibleJsonField) return;
		
		// If textarea has JSON, sync to UI
		if (visibleJsonField.value.trim() !== '') {
			syncJsonToUI();
		} else {
			// Otherwise sync UI to JSON
			updateVisibleJsonTextarea();
		}
	}
	
	// Flag to prevent infinite loops during bidirectional sync
	var isUpdatingFromJson = false;
	
	/**
	 * Add event listeners to all filter inputs
	 */
	function attachListeners() {
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return;
		
		// Intercept form submission to populate hidden field
		form.addEventListener('submit', syncJsonOnSubmit);
		
		// Get all filter inputs
		const inputs = form.querySelectorAll('select[name^=\"filter_\"], input[name^=\"filter_\"]');
		
		// Add change listeners for real-time preview (UI → JSON)
		inputs.forEach(function(input) {
    		console.log('Attaching listener to:', input.name, input.type); // DEBUG
			input.addEventListener('change', updateVisibleJsonTextarea);
			
			// For text inputs, also listen to input event (real-time)
			if (input.type === 'text' || input.type === 'number' || input.type === 'date') {
				input.addEventListener('input', debounce(updateVisibleJsonTextarea, 500));
			}
		});
		
		// Add listener to JSON textarea for reverse sync (JSON → UI)
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (visibleJsonField) {
			visibleJsonField.addEventListener('input', debounce(syncJsonToUI, 800));
		}
	}
	
	/**
	 * Add \"Copy to JSON\" button
	 */
	function addCopyButton() {
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return;
		
		const applyBtn = form.querySelector('button[name=\"apply_json_filter\"]');
		if (!applyBtn || !applyBtn.parentElement) return;
		
		// Create button
		const copyBtn = document.createElement('button');
		copyBtn.type = 'button';
		copyBtn.className = 'btn btn-outline-primary';
		copyBtn.innerHTML = '📋 Скопировать в JSON';
		copyBtn.title = 'Обновить JSON-фильтр из текущих значений формы';
		
		copyBtn.addEventListener('click', function() {
			updateVisibleJsonTextarea();
			
			// Scroll to JSON accordion and expand it
			const jsonAccordion = document.getElementById('jsonQueryCollapse');
			if (jsonAccordion) {
				// Expand accordion if collapsed
				if (!jsonAccordion.classList.contains('show')) {
					const accordionBtn = document.querySelector('[data-bs-target=\"#jsonQueryCollapse\"]');
					if (accordionBtn) {
						accordionBtn.click();
					}
				}
				
				// Scroll into view
				setTimeout(function() {
					jsonAccordion.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}, 300);
			}
			
			// Show toast notification
			showNotification('JSON обновлён из текущих фильтров!');
		});
		
		// Insert button next to Apply
		applyBtn.parentElement.insertBefore(copyBtn, applyBtn.nextSibling);
	}
	
	/**
	 * Show temporary notification
	 */
	function showNotification(message) {
		// Create toast element
		const toast = document.createElement('div');
		toast.className = 'position-fixed bottom-0 end-0 p-3';
		toast.style.zIndex = '9999';
		toast.innerHTML = '<div class=\"toast show\" role=\"alert\">' +
			'<div class=\"toast-header bg-primary text-white\">' +
			'<strong class=\"me-auto\">✓ Успешно</strong>' +
			'<button type=\"button\" class=\"btn-close btn-close-white\" data-bs-dismiss=\"toast\"></button>' +
			'</div>' +
			'<div class=\"toast-body\">' + message + '</div>' +
			'</div>';
		
		document.body.appendChild(toast);
		
		// Auto-remove after 3 seconds
		setTimeout(function() {
			toast.querySelector('.toast').classList.remove('show');
			setTimeout(function() { toast.remove(); }, 300);
		}, 3000);
		
		// Allow manual close
		toast.querySelector('[data-bs-dismiss=\"toast\"]').addEventListener('click', function() {
			toast.querySelector('.toast').classList.remove('show');
			setTimeout(function() { toast.remove(); }, 300);
		});
	}
	
	/**
	 * Debounce helper function
	 */
	function debounce(func, wait) {
		let timeout;
		return function() {
			const context = this;
			const args = arguments;
			clearTimeout(timeout);
			timeout = setTimeout(function() {
				func.apply(context, args);
			}, wait);
		};
	}
	
	// Initialize when DOM is ready
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function() {
			syncOnLoad();
			attachListeners();
			addCopyButton();
		});
	} else {
		syncOnLoad();
		attachListeners();
		addCopyButton();
	}
	
})();
</script>";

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
<!-- JSON Filter Reference Modal -->
<div class="modal fade" id="jsonReferenceModal" tabindex="-1">
	<div class="modal-dialog modal-lg modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header bg-dark text-white">
				<h5 class="modal-title">📖 Справка по JSON-фильтрам</h5>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				
				<!-- Tag Behavior Section -->
				<div class="alert alert-info">
					<h6 class="alert-heading">🎯 Особенность фильтра по тегу (filter_tag)</h6>
					<p class="mb-2"><strong>Два режима работы:</strong></p>
					<ol class="mb-0 small">
						<li><strong>Standalone</strong> (только filter_tag) → ищет тег где угодно (брони, история, переменные)</li>
						<li><strong>Контекст</strong> (filter_tag + другие поля) → применяет контекст тега к связанным полям</li>
					</ol>
				</div>

				<!-- Subscribers Table -->
				<h6 class="text-primary mt-3">👥 Таблица subscribers</h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>id_bot</code></td>
								<td>ID бота</td>
								<td><code>{"id_bot":5}</code></td>
							</tr>
							<tr>
								<td><code>is_banned</code></td>
								<td>"0" активные, "1" заблокированные</td>
								<td><code>{"is_banned":"0"}</code></td>
							</tr>
							<tr>
								<td><code>date_time_created_from</code></td>
								<td>Подписаны после даты</td>
								<td><code>{"date_time_created_from":"2024-01-01"}</code></td>
							</tr>
							<tr>
								<td><code>date_time_created_to</code></td>
								<td>Подписаны до даты</td>
								<td><code>{"date_time_created_to":"2024-12-31"}</code></td>
							</tr>
							<tr>
								<td><code>days_since_created</code></td>
								<td>Подписаны за последние N дней</td>
								<td><code>{"days_since_created":7}</code></td>
							</tr>
							<tr>
								<td><code>cancellation_count_min</code></td>
								<td>Минимум отмен</td>
								<td><code>{"cancellation_count_min":2}</code></td>
							</tr>
							<tr>
								<td><code>reschedule_count_min</code></td>
								<td>Минимум переносов</td>
								<td><code>{"reschedule_count_min":1}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- FSM Subscribers Table -->
				<h6 class="text-primary mt-4">🔄 Таблица fsm_subscribers</h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>id_scenario</code></td>
								<td>ID сценария</td>
								<td><code>{"id_scenario":5}</code></td>
							</tr>
							<tr>
								<td><code>current_state</code></td>
								<td>ID текущего шага</td>
								<td><code>{"current_state":"144"}</code></td>
							</tr>
							<tr>
								<td><code>stuck_on_step</code></td>
								<td>Застряли на шаге</td>
								<td><code>{"stuck_on_step":"1"}</code></td>
							</tr>
							<tr>
								<td><code>days_since_last_visit</code></td>
								<td>Не активны N дней</td>
								<td><code>{"days_since_last_visit":30}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Scenario Variables -->
				<h6 class="text-primary mt-4">💾 Переменные сценария <span class="badge bg-warning text-dark">TAG-AWARE</span></h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>scenario_variable_exists</code></td>
								<td>Переменная существует</td>
								<td><code>{"scenario_variable_exists":"user_level"}</code></td>
							</tr>
							<tr>
								<td><code>scenario_variable_eq</code></td>
								<td>Равно значению</td>
								<td><code>{"scenario_variable_eq":{"score":100}}</code></td>
							</tr>
							<tr>
								<td><code>scenario_variable_gt</code></td>
								<td>Больше значения</td>
								<td><code>{"scenario_variable_gt":{"total_score":85}}</code></td>
							</tr>
							<tr>
								<td><code>scenario_variable_lt</code></td>
								<td>Меньше значения</td>
								<td><code>{"scenario_variable_lt":{"attempts":3}}</code></td>
							</tr>
							<tr>
								<td><code>scenario_variable_contains</code></td>
								<td>Содержит подстроку</td>
								<td><code>{"scenario_variable_contains":{"feedback":"excellent"}}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Bookings -->
				<h6 class="text-primary mt-4">📅 Бронирования <span class="badge bg-warning text-dark">TAG-AWARE</span></h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>has_active_booking</code></td>
								<td>"1" есть активная бронь</td>
								<td><code>{"has_active_booking":"1"}</code></td>
							</tr>
							<tr>
								<td><code>booking_status</code></td>
								<td>active/completed/cancelled</td>
								<td><code>{"booking_status":"active"}</code></td>
							</tr>
							<tr>
								<td><code>booking_tag</code></td>
								<td>Явный поиск тега в брони</td>
								<td><code>{"booking_tag":"tech_round"}</code></td>
							</tr>
							<tr>
								<td><code>booking_date_from</code></td>
								<td>Брони от даты</td>
								<td><code>{"booking_date_from":"2024-12-01"}</code></td>
							</tr>
							<tr>
								<td><code>booking_date_to</code></td>
								<td>Брони до даты</td>
								<td><code>{"booking_date_to":"2024-12-31"}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- History -->
				<h6 class="text-primary mt-4">📜 История</h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Tag-Aware?</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>history_state_key</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td><code>{"history_state_key":"144"}</code></td>
							</tr>
							<tr>
								<td><code>history_tag</code></td>
								<td><span class="badge bg-secondary">НЕТ</span> (явный)</td>
								<td><code>{"history_tag":"screening"}</code></td>
							</tr>
							<tr>
								<td><code>history_answer_contains</code></td>
								<td><span class="badge bg-warning text-dark">ДА</span></td>
								<td><code>{"history_answer_contains":"yes"}</code></td>
							</tr>
							<tr>
								<td><code>history_score_min</code></td>
								<td><span class="badge bg-warning text-dark">ДА</span></td>
								<td><code>{"history_score_min":70}</code></td>
							</tr>
							<tr>
								<td><code>history_date_from</code></td>
								<td><span class="badge bg-warning text-dark">ДА</span></td>
								<td><code>{"history_date_from":"2024-01-01"}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Special Filter -->
				<h6 class="text-primary mt-4">⚡ Специальный фильтр</h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>filter_tag</code></td>
								<td>Контекстный или standalone тег</td>
								<td><code>{"filter_tag":"screening"}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Examples -->
				<h6 class="text-success mt-4">💡 Примеры запросов</h6>
				<div class="accordion" id="examplesAccordion">
					
					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example1">
								Неактивные с отменами
							</button>
						</h2>
						<div id="example1" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"is_banned":"0","days_since_last_visit":30,"cancellation_count_min":2}</code></pre>
								<small class="text-muted">Активные пользователи, не заходили 30+ дней, минимум 2 отмены</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example2">
								Высокие баллы без брони (с контекстом тега)
							</button>
						</h2>
						<div id="example2" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"filter_tag":"screening","scenario_variable_gt":{"total_score":85},"has_active_booking":"0"}</code></pre>
								<small class="text-muted">Тег "screening" как контекст → переменные с этим тегом > 85, без активной брони</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example3">
								Застрявшие в сценарии
							</button>
						</h2>
						<div id="example3" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"id_scenario":5,"stuck_on_step":"144"}</code></pre>
								<small class="text-muted">Сценарий 5, застряли на шаге 144"</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example4">
								Брони tech за декабрь
							</button>
						</h2>
						<div id="example4" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"filter_tag":"tech_round","booking_date_from":"2024-12-01"}</code></pre>
								<small class="text-muted">Тег "tech_round" как контекст → брони с этим тегом от 1 декабря</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example5">
								Любой тег screening (standalone)
							</button>
						</h2>
						<div id="example5" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"filter_tag":"screening"}</code></pre>
								<small class="text-muted">Тег "screening" где угодно: в бронях ИЛИ истории ИЛИ переменных</small>
							</div>
						</div>
					</div>

				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
			</div>
		</div>
	</div>
</div>
';
?>