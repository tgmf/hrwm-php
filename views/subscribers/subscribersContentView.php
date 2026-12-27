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
$selected_bot_blocked = $current_filter['bot_blocked'] ?? '';
$selected_stuck = $current_filter['stuck_on_step'] ?? '';
$selected_has_booking = $current_filter['has_active_booking'] ?? '';
$date_from = $current_filter['date_from'] ?? '';
$date_to = $current_filter['date_to'] ?? '';
$tag = $current_filter['tag'] ?? '';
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
		$active_filter_summary[] = $current_filter['is_banned'] === '0' ? 'Не заблокированы вами' : 'Заблокированы вами';
	}

	if (isset($current_filter['bot_blocked']) && $current_filter['bot_blocked'] !== '') {
		$active_filter_summary[] = $current_filter['bot_blocked'] ? 'Отписались от бота' : 'Не отписались от бота';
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
					<label class="form-label">Застрявшие</label>
					<select class="form-select" name="filter_stuck_on_step">
						<option value="">Все</option>
						<option value="any"' . ($selected_stuck === 'any' ? ' selected' : '') . '>Застрявшие</option>
						<option value="none"' . ($selected_stuck === 'none' ? ' selected' : '') . '>Не застрявшие</option>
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
					<label class="form-label">Блокировка вами</label>
					<select class="form-select" name="filter_is_banned">
						<option value="">Все</option>
						<option value="0"' . ($selected_banned === '0' ? ' selected' : '') . '>Не заблокированы</option>
						<option value="1"' . ($selected_banned === '1' ? ' selected' : '') . '>Заблокированы</option>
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
                    <input type="text" class="form-control" name="tag" value="' . htmlspecialchars($tag) . '">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Отписка от бота</label>
                    <select class="form-select" name="filter_bot_blocked">
                        <option value="">Все</option>
                        <option value="1"' . ($selected_bot_blocked === '1' ? ' selected' : '') . '>Отписались</option>
                        <option value="0"' . ($selected_bot_blocked === '0' ? ' selected' : '') . '>Не отписались</option>
                    </select>
                </div>
			</div>';
			// TODO: tag-var pair filtering UI
			// <div class="row g-3 align-items-end">
			// 	<div class="col-md-3">
			// 		<label class="form-label">Тег</label>
			// 		<input type="text" class="form-control" name="tag" value="' . htmlspecialchars($tag) . '" placeholder="vip">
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
echo '<div class="mb-3 d-flex align-items-center flex-wrap gap-2 px-3">';

if (!empty($active_group_name)) {
	echo '<span class="badge bg-info fs-6 px-3 py-2">📂 Группа: ' . htmlspecialchars($active_group_name) . '</span>';
}

if (!empty($active_filter_summary)) {
	echo '<span class="badge bg-primary fs-6 px-3 py-2">🔍 ' . implode(' | ', $active_filter_summary) . '</span>';
}

echo '<span class="badge bg-secondary fs-6 px-3 py-2">📊 Найдено: ' . $CountAllSubscribersByFiltStatus
	. ($CountBotBlocked !== null ? ', из них отписались: ' . $CountBotBlocked : '') . '</span>';

if (!empty($current_filter)) {
	echo '<form method="POST" action="../../siteRouter.php" style="display:inline;">
		<button type="submit" name="clear_filter" class="btn btn-warning">✖ Очистить фильтр</button>
	</form>';
}

echo "</div>";

// === SELECTION CONTROLS ===
echo '<div class="mb-3 d-flex align-items-center flex-wrap gap-2 px-3" id="selectionControls">
    <button type="button" class="btn btn-outline-primary btn-sm" id="btnSelectAllFiltered">
        Выбрать все (' . $CountAllSubscribersByFiltStatus . ')
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnDeselectAll">
        Снять выделение
    </button>
    <span class="text-muted small" id="selectionStatus"></span>
</div>';

// === TOP: PER PAGE + PAGINATION ===
$per_page_options = [25, 50, 100, 250, 500];

echo '<div class="d-flex justify-content-between align-items-center px-3 mb-2">';

// Per page dropdown
if ($CountAllSubscribersByFiltStatus > 25) {
	echo '<form method="POST" action="../../siteRouter.php" class="d-flex align-items-center gap-2">
		<input type="hidden" name="set_per_page" value="1">
		<label class="form-label mb-0 text-muted small">Строк на странице:</label>
		<select name="per_page" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">';
	foreach ($per_page_options as $opt) {
		$selected = ($per_page == $opt) ? ' selected' : '';
		echo '<option value="' . $opt . '"' . $selected . '>' . $opt . '</option>';
	}
	echo '  </select>
	</form>';
}

function renderSubscriberListPagination($page, $total_pages) {
    if ($total_pages <= 1) return '';

    $html = '<nav><ul class="pagination pagination-sm mb-0">';

    // Prev
    if ($page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="?page=' . ($page - 1) . '">‹</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">‹</span></li>';
    }

    // Window around current page
    $window = 2;
    $start  = max(1, $page - $window);
    $end    = min($total_pages, $page + $window);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="?page=1">1</a></li>';
        if ($start > 2) {
			$mid = (int)round($start / 2);
			$html .= '<li class="page-item"><a class="page-link" href="?page=' . $mid . '">…</a></li>';
		}
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i === $page) ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?page=' . $i . '">' . $i . '</a></li>';
    }

    if ($end < $total_pages) {
    	if ($end < $total_pages - 1) {
			$mid = (int)round(($end + $total_pages) / 2);
			$html .= '<li class="page-item"><a class="page-link" href="?page=' . $mid . '">…</a></li>';
		}
        $html .= '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '">' . $total_pages . '</a></li>';
    }

    // Next
    if ($page < $total_pages) {
        $html .= '<li class="page-item"><a class="page-link" href="?page=' . ($page + 1) . '">›</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">›</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

// Top pagination
echo renderSubscriberListPagination($page, $total_pages);

echo '</div>';

echo "<script>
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

// ====================================
// TOAST NOTIFICATIONS (Global Scope)
// ====================================

function showNotification(message, type) {
	type = type || 'success';
	
	var container = document.getElementById('customToastContainer');
	if (!container) {
		container = document.createElement('div');
		container.id = 'customToastContainer';
		container.className = 'custom-toast-container';
		document.body.appendChild(container);
	}
	
	var icons = {
		'success': '✓',
		'warning': '⚠️',
		'error': '✕'
	};
	
	var toast = document.createElement('div');
	toast.className = 'custom-toast custom-toast-' + type;
	toast.innerHTML = 
		'<div class=\"custom-toast-icon\">' + icons[type] + '</div>' +
		'<div class=\"custom-toast-message\">' + message + '</div>' +
		'<button class=\"custom-toast-close\" aria-label=\"Close\">×</button>';
	
	var closeBtn = toast.querySelector('.custom-toast-close');
	closeBtn.addEventListener('click', function() {
		removeToast(toast);
	});
	
	container.appendChild(toast);
	
	setTimeout(function() {
		toast.classList.add('custom-toast-show');
	}, 10);
	
	setTimeout(function() {
		removeToast(toast);
	}, 3000);
}

function removeToast(toast) {
	toast.classList.remove('custom-toast-show');
	setTimeout(function() {
		if (toast.parentElement) {
			toast.remove();
		}
	}, 300);
}

// ====================================
// FILTER SYNC LOGIC (IIFE)
// ====================================

(function() {
	'use strict';
	
	// Flag to prevent infinite loops during bidirectional sync
	var isUpdatingFromJson = false;
	var isAdvancedMode = false;
	
	/**
	 * Check if JSON contains advanced features (\$or operator or arrays)
	 */
	function hasAdvancedFeatures(jsonObj) {
		// Check for \$or operator
		if (jsonObj.hasOwnProperty('\$or')) {
			return true;
		}
    
		// Check for stuck_on_step with specific step IDs (not 'any' or 'none')
		if (jsonObj.stuck_on_step && 
			jsonObj.stuck_on_step !== 'any' && 
			jsonObj.stuck_on_step !== 'none' &&
			!Array.isArray(jsonObj.stuck_on_step)) {
			// Specific step ID like \"1\" or \"144\" - this is advanced
			return true;
		}
		
		// Check for array values (except tag which can be simple array)
		for (const key in jsonObj) {
			if (key === 'tag') continue;
			
			const value = jsonObj[key];
			if (Array.isArray(value)) {
				// Check if it's a complex nested structure
				if (value.length > 0 && typeof value[0] === 'object') {
					return true;
				}
				// Simple arrays like [5, 7, 9] are advanced too
				return true;
			}
		}
		
		return false;
	}
	
	/**
	 * Toggle advanced mode UI state
	 */
	function setAdvancedMode(enabled) {
		const wasAdvanced = isAdvancedMode;
		isAdvancedMode = enabled;
		
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return;
		
		const inputs = form.querySelectorAll('select[name^=\"filter_\"], input[name^=\"filter_\"], input[name=\"tag\"]');
		const warningBanner = document.getElementById('advancedModeWarning');
		
		if (enabled) {
			// Disable all form inputs
			inputs.forEach(function(input) {
				input.disabled = true;
				input.style.opacity = '0.5';
			});
			
			// Show warning banner
			if (warningBanner) {
				warningBanner.style.display = 'block';
			}
			
			// Show notification only when entering advanced mode
			if (!wasAdvanced) {
				showNotification('⚙️ Расширенный режим: GUI отключен', 'warning');
			}
		} else {
			// Enable all form inputs
			inputs.forEach(function(input) {
				// Don't enable scenario if bot is selected
				if (input.name === 'filter_id_scenario') {
					const botSelect = form.querySelector('[name=\"filter_id_bot\"]');
					input.disabled = botSelect && botSelect.value !== '';
				} else {
					input.disabled = false;
				}
				input.style.opacity = '1';
			});
			
			// Hide warning banner
			if (warningBanner) {
				warningBanner.style.display = 'none';
			}
			
			// Show notification only when exiting advanced mode
			if (wasAdvanced) {
				showNotification('✓ Обычный режим восстановлен', 'success');
			}
		}
	}
	
	/**
	 * Validate JSON and show visual feedback (real-time)
	 */
	function validateJsonInput() {
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (!visibleJsonField) return;
		
		const jsonText = visibleJsonField.value.trim();
		
		// Remove previous feedback
		visibleJsonField.classList.remove('is-invalid', 'border-warning');
		
		// Empty is OK (neutral state)
		if (jsonText === '') {
			return;
		}
		
		try {
			const parsed = JSON.parse(jsonText);
			
			if (typeof parsed === 'object' && parsed !== null) {
				// Valid JSON
				if (hasAdvancedFeatures(parsed)) {
					// Advanced mode - yellow border
					visibleJsonField.classList.add('border-warning');
				}
				// Simple mode - no border (neutral)
			}
		} catch (e) {
			// Invalid JSON - red border
			visibleJsonField.classList.add('is-invalid');
		}
	}
	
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

		// Blocked the bot
		const botBlockedSelect = form.querySelector('[name=\"filter_bot_blocked\"]');
		if (botBlockedSelect && botBlockedSelect.value !== '') {
			filter.bot_blocked = botBlockedSelect.value;
		}
		
		// Scenario filter
		const scenarioSelect = form.querySelector('[name=\"filter_id_scenario\"]');
		if (scenarioSelect && scenarioSelect.value !== '' && !scenarioSelect.disabled) {
			filter.id_scenario = parseInt(scenarioSelect.value);
		}
		
		// Current state
		const stateInput = form.querySelector('[name=\"filter_current_state\"]');
		if (stateInput && stateInput.value.trim() !== '') {
			filter.current_state = stateInput.value.trim();
		}
		
		// Stuck on step
		const stuckSelect = form.querySelector('[name=\"filter_stuck_on_step\"]');
		if (stuckSelect && stuckSelect.value !== '') {
			filter.stuck_on_step = stuckSelect.value; // Will be 'any' or 'none'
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
		const tagInput = form.querySelector('[name=\"tag\"]');
		if (tagInput && tagInput.value.trim() !== '') {
			filter.tag = tagInput.value.trim();
		}
		
		return filter;
	}
	
	/**
	 * Update visible JSON textarea for preview (UI → JSON)
	 */
	function updateVisibleJsonTextarea() {
		// Skip if we're currently updating from JSON or in advanced mode
		if (isUpdatingFromJson || isAdvancedMode) return;
		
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
			// Empty JSON - clear all UI fields and disable advanced mode
			setAdvancedMode(false);
			updateUIFromJson({});
			return;
		}
		
		try {
			const parsed = JSON.parse(jsonText);
			if (typeof parsed === 'object' && parsed !== null) {
				// Check for advanced features
				if (hasAdvancedFeatures(parsed)) {
					// Enable advanced mode - disable GUI
					setAdvancedMode(true);
					// Clear UI fields
					updateUIFromJson({});
				} else {
					// Simple filter - enable GUI sync
					setAdvancedMode(false);
					updateUIFromJson(parsed);
				}
			}
		} catch (e) {
			// Invalid JSON - show error toast
			console.log('Invalid JSON:', e.message);
			showNotification('❌ Ошибка JSON: ' + e.message, 'error');
		}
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

		// Blocked the bot
		const botBlockedSelect = form.querySelector('[name=\"filter_bot_blocked\"]');
		if (botBlockedSelect) {
			botBlockedSelect.value = jsonObj.bot_blocked || '';
		}
		
		// Scenario filter
		const scenarioSelect = form.querySelector('[name=\"filter_id_scenario\"]');
		if (scenarioSelect) {
			scenarioSelect.value = jsonObj.id_scenario || '';
		}
		
		// Current state
		const stateInput = form.querySelector('[name=\"filter_current_state\"]');
		if (stateInput) {
			stateInput.value = jsonObj.current_state || '';
		}
		
		// Stuck on step
		const stuckSelect = form.querySelector('[name=\"filter_stuck_on_step\"]');
		if (stuckSelect) {
			if (jsonObj.stuck_on_step === 'any' || jsonObj.stuck_on_step === 'none') {
				// Simple GUI mode
				stuckSelect.value = jsonObj.stuck_on_step;
			} else if (Array.isArray(jsonObj.stuck_on_step)) {
				// Advanced mode - array of step IDs, can't represent in GUI
				stuckSelect.value = '';
			} else if (jsonObj.stuck_on_step) {
				// Specific step ID (like \"1\" or \"144\"), can't represent in GUI
				stuckSelect.value = '';
			} else {
				stuckSelect.value = '';
			}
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
		const tagInput = form.querySelector('[name=\"tag\"]');
		if (tagInput) {
			tagInput.value = jsonObj.tag || '';
		}
		
		// Re-enable listeners
		setTimeout(function() {
			isUpdatingFromJson = false;
		}, 100);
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
	 * Add event listeners to all filter inputs
	 */
	function attachListeners() {
		const form = document.getElementById('subscriberFilterForm');
		if (!form) return;
		
		// Intercept form submission to populate hidden field
		form.addEventListener('submit', syncJsonOnSubmit);
		
		// Get all filter inputs
		const inputs = form.querySelectorAll('select[name^=\"filter_\"], input[name^=\"filter_\"], input[name=\"tag\"]');
		
		// Add change listeners for real-time preview (UI → JSON)
		inputs.forEach(function(input) {
			input.addEventListener('change', updateVisibleJsonTextarea);
			
			// For text inputs, also listen to input event (real-time)
			if (input.type === 'text' || input.type === 'number' || input.type === 'date') {
				input.addEventListener('input', debounce(updateVisibleJsonTextarea, 500));
			}
		});
		
		// Add listener to JSON textarea for reverse sync (JSON → UI)
		const visibleJsonField = document.querySelector('textarea[name=\"json_query\"]:not(#hiddenJsonQuery)');
		if (visibleJsonField) {
			// Real-time visual validation (no debounce)
			visibleJsonField.addEventListener('input', validateJsonInput);
			
			// Debounced sync to UI (600ms delay)
			visibleJsonField.addEventListener('input', debounce(syncJsonToUI, 600));
		}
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
		});
	} else {
		syncOnLoad();
		attachListeners();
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
	'',							// basket or work
	[$objAccess, 'canManageCandidatesOf']
);


// Bottom pagination
if ($CountAllSubscribersByFiltStatus > 25) {
	echo '<div class="d-flex justify-content-center px-3 mt-2 mb-3">';
	echo renderSubscriberListPagination($page, $total_pages);
	echo '</div>';
};
echo '</div>'; // Закрытие контейнера
echo '
<!-- JSON Filter Reference Modal -->
<div class="modal fade" id="jsonReferenceModal" tabindex="-1">
	<div class="modal-dialog modal-xl modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header bg-dark text-white">
				<h5 class="modal-title">📖 Справка по JSON-фильтрам</h5>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<p class="text-end mb-2"><a href="../../controllers/help/helpController.php#subscribers-json" target="_blank">Полная справка →</a></p>
				
				<!-- NEW: OR Operators Section -->
				<div class="alert alert-success">
					<h6 class="alert-heading">✨ Операторы OR (ИЛИ)</h6>
					<p class="mb-2"><strong>Два способа использования:</strong></p>
					<ol class="mb-2 small">
						<li><strong>Массив значений в одном поле</strong> → <code>{"id_bot": [5, 7, 9]}</code> означает "бот 5 ИЛИ 7 ИЛИ 9"</li>
						<li><strong>Оператор $or между условиями</strong> → <code>{"$or": [{...}, {...}]}</code> означает "первое условие ИЛИ второе"</li>
					</ol>
					<p class="mb-0"><span class="badge bg-warning text-dark">⚠️ Важно</span> При использовании <code>$or</code> или массивов простая форма отключается — редактируйте только через JSON.</p>
				</div>
				
				<!-- Tag Behavior Section -->
				<div class="alert alert-info">
					<h6 class="alert-heading">🎯 Теги и контекст</h6>
					<p class="mb-2"><strong>Три тег-ключа:</strong></p>
					<ul class="mb-2 small">
						<li><code>tag</code> — глобальный контекст для всех таблиц. Standalone → ищет везде</li>
						<li><code>booking_tag</code> — переопределяет <code>tag</code> для бронирований. Standalone → ищет только в брони</li>
						<li><code>history_tag</code> — переопределяет <code>tag</code> для истории. Standalone → ищет только в истории</li>
						<li>В <code>$or</code> группах каждая группа строит свой контекст независимо</li>
					</ul>
					<p class="mb-0 small">
						Для переменных сценария (<code>var_*</code>) имя можно указать
						как <code>var_name</code> (тег берётся из общего поля <code>tag</code>, а если
						его нет — тег <code>default</code>) или сразу как <code>tag:var_name</code>,
						чтобы задать тег прямо в имени — удобно, если разные переменные в одном
						запросе используют разные теги. Явный <code>tag:var_name</code> всегда
						имеет приоритет над общим <code>tag</code>.
					</p>
				</div>

				<!-- Subscribers Table -->
				<h6 class="text-primary mt-3">👥 Таблица subscribers</h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>OR?</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>id_bot</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID бота</td>
								<td><code>{"id_bot": [5, 7]}</code></td>
							</tr>
							<tr>
								<td><code>chat_id</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID чата</td>
								<td><code>{"chat_id": [123, 456]}</code></td>
							</tr>
							<tr>
								<td><code>is_banned</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>"0" не заблокированы вами (в том числе отписавшиеся), "1" заблокированы вами</td>
								<td><code>{"is_banned":"0"}</code></td>
							</tr>
							<tr>
								<td><code>bot_blocked</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>"1" отписались: сами заблокировали бота или удалили аккаунт, "0" остальные</td>
								<td><code>{"bot_blocked":"1"}</code></td>
							</tr>
							<tr>
								<td><code>first_name</code><br><code>last_name</code><br><code>user_name</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Поиск по имени (LIKE)</td>
								<td><code>{"first_name": ["Иван", "Петр"]}</code></td>
							</tr>
							<tr>
								<td><code>date_time_created_from</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Подписаны после даты</td>
								<td><code>{"date_time_created_from":"2024-01-01"}</code></td>
							</tr>
							<tr>
								<td><code>date_time_created_to</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Подписаны до даты</td>
								<td><code>{"date_time_created_to":"2024-12-31"}</code></td>
							</tr>
							<tr>
								<td><code>date_time_created</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Подписаны в точную дату</td>
								<td><code>{"date_time_created":"2024-12-15"}</code></td>
							</tr>
							<tr>
								<td><code>days_since_created</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Подписаны за последние N дней</td>
								<td><code>{"days_since_created":7}</code></td>
							</tr>
							<tr>
								<td><code>cancellation_count_min</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Минимум отмен (по тегу фильтра <code>tag</code> / <code>booking_tag</code>, иначе <code>default</code>)</td>
								<td><code>{"cancellation_count_min":2}</code></td>
							</tr>
							<tr>
								<td><code>cancellation_count_max</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Максимум отмен (тот же тег; нет записей = 0)</td>
								<td><code>{"cancellation_count_max":0}</code></td>
							</tr>
							<tr>
								<td><code>reschedule_count_min</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Минимум переносов (тот же тег)</td>
								<td><code>{"reschedule_count_min":1}</code></td>
							</tr>
							<tr>
								<td><code>reschedule_count_max</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Максимум переносов (тот же тег; нет записей = 0)</td>
								<td><code>{"reschedule_count_max":1}</code></td>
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
								<th>OR?</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>id_scenario</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID сценария</td>
								<td><code>{"id_scenario": [5, 7]}</code></td>
							</tr>
							<tr>
								<td><code>current_state</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID текущего шага</td>
								<td><code>{"current_state": ["144", "145"]}</code></td>
							</tr>
							<tr>
								<td><code>module_key</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Ключ модуля</td>
								<td><code>{"module_key": ["schedule", "analytics"]}</code></td>
							</tr>
							<tr>
								<td><code>stuck_on_step</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID шага, на котором застряли</td>
								<td><code>{"stuck_on_step": ["144", "145"]}</code></td>
							</tr>
							<tr>
								<td><code>days_since_last_visit</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Не активны N дней</td>
								<td><code>{"days_since_last_visit":30}</code></td>
							</tr>
							<tr>
								<td><code>days_since_last_visit_max</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Были активны в последние N дней</td>
								<td><code>{"days_since_last_visit_max":7}</code></td>
							</tr>
							<tr>
								<td><code>date_last_visit_from</code><br><code>date_last_visit_to</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Последняя активность в диапазоне дат</td>
								<td><code>{"date_last_visit_from":"2024-12-01","date_last_visit_to":"2024-12-31"}</code></td>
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
								<th>OR?</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>var_exists</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Переменная существует</td>
								<td><code>{"var_exists": ["quiz1:score", "rating"]}</code></td>
							</tr>
							<tr>
								<td><code>var_equal</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Равно значению</td>
								<td><code>{"var_equal": [{"quiz1:score":100}, {"rating":5}]}</code></td>
							</tr>
							<tr>
								<td><code>var_greater</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Больше значения</td>
								<td><code>{"var_greater": [{"quiz1:score":85}, {"rating":4}]}</code></td>
							</tr>
							<tr>
								<td><code>var_less</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Меньше значения</td>
								<td><code>{"var_less": [{"attempts":3}, {"tries":5}]}</code></td>
							</tr>
							<tr>
								<td><code>var_contains</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Содержит подстроку</td>
								<td><code>{"var_contains": [{"feedback":"excellent"}, {"comment":"good"}]}</code></td>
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
								<th>OR?</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>has_active_booking</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>"1" есть активная бронь</td>
								<td><code>{"has_active_booking":"1"}</code></td>
							</tr>
							<tr>
								<td><code>booking_status</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>active/completed/cancelled</td>
								<td><code>{"booking_status": ["active", "completed"]}</code></td>
							</tr>
							<tr>
								<td><code>booking_date</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Точная дата брони</td>
								<td><code>{"booking_date":"2024-12-15"}</code></td>
							</tr>
							<tr>
								<td><code>booking_date_from</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Брони от даты</td>
								<td><code>{"booking_date_from":"2024-12-01"}</code></td>
							</tr>
							<tr>
								<td><code>booking_date_to</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Брони до даты</td>
								<td><code>{"booking_date_to":"2024-12-31"}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- History -->
				<h6 class="text-primary mt-4">📜 История <span class="badge bg-warning text-dark">TAG-AWARE</span></h6>
				<div class="table-responsive">
					<table class="table table-sm table-bordered">
						<thead class="table-light">
							<tr>
								<th>Поле</th>
								<th>OR?</th>
								<th>Описание</th>
								<th>Пример</th>
							</tr>
						</thead>
						<tbody class="small">
							<tr>
								<td><code>history_state_key</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>ID шага в истории</td>
								<td><code>{"history_state_key": ["144", "145"]}</code></td>
							</tr>
							<tr>
								<td><code>history_answer_contains</code></td>
								<td><span class="badge bg-success">ДА</span></td>
								<td>Ответ содержит текст</td>
								<td><code>{"history_answer_contains": ["yes", "approved"]}</code></td>
							</tr>
							<tr>
								<td><code>history_score_min</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Минимальный балл</td>
								<td><code>{"history_score_min":70}</code></td>
							</tr>
							<tr>
								<td><code>history_score_max</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Максимальный балл</td>
								<td><code>{"history_score_max":100}</code></td>
							</tr>
							<tr>
								<td><code>history_date_from</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>История от даты</td>
								<td><code>{"history_date_from":"2024-01-01"}</code></td>
							</tr>
							<tr>
								<td><code>history_date_to</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>История до даты</td>
								<td><code>{"history_date_to":"2024-12-31"}</code></td>
							</tr>
							<tr>
								<td><code>history_try_count_min</code></td>
								<td><span class="badge bg-secondary">НЕТ</span></td>
								<td>Минимум попыток</td>
								<td><code>{"history_try_count_min":2}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Special Filter -->
				<h6 class="text-primary mt-4">⚡ Специальные фильтр</h6>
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
								<td><code>tag</code></td>
								<td>Контекстный (общий тег для переменных/брони/истории сразу) или standalone тег (ищет тег где угодно, если больше ничего не задано). Для одной конкретной переменной проще указать тег прямо в её имени — см. <code>tag:var_name</code> выше</td>
								<td><code>{"tag":"screening"}</code></td>
							</tr>
							<tr>
								<td><code>booking_tag</code></td>
								<td>Контекст тега для бронирований или standalone (ищет только в брони). Переопределяет <code>tag</code> для бронирований</td>
								<td><code>{"booking_tag":"interview", "var_greater": {"quiz1:total_score":85}}</code></td>
							</tr>
							<tr>
								<td><code>history_tag</code></td>
								<td>Контекст тега для истории или standalone (ищет только в истории). Переопределяет <code>tag</code> для истории</td>
								<td><code>{"history_tag":"screening", "history_score_min":70}</code></td>
							</tr>
							<tr>
								<td><code>$or</code></td>
								<td>Оператор ИЛИ между условиями</td>
								<td><code>{"$or": [{...}, {...}]}</code></td>
							</tr>
							<tr>
								<td><code>!поле</code></td>
								<td>Отрицание условия поля (префикс <code>!</code> перед именем поля). Корректно учитывает отсутствие данных: если у подписчика вообще нет соответствующей записи (брони/истории/переменной), это тоже считается "условие не выполнено"</td>
								<td><code>{"!var_exists": "booking_status"}</code></td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Examples -->
				<h6 class="text-success mt-4">💡 Примеры запросов</h6>
				<div class="accordion" id="examplesAccordion">
					
					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#example_or_simple">
								Массив OR: Несколько ботов
							</button>
						</h2>
						<div id="example_or_simple" class="accordion-collapse collapse show" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"id_bot": [5, 7, 9], "is_banned": "0"}</code></pre>
								<small class="text-muted">Активные подписчики ботов 5 ИЛИ 7 ИЛИ 9</small>
							</div>
						</div>
					</div>
					
					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_or_complex">
								Оператор $or: Высокие баллы ИЛИ активная бронь
							</button>
						</h2>
						<div id="example_or_complex" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{
									"id_bot": 5,
									"$or": [
										{
										"tag": "screening",
										"var_greater": {"score": 85}
										},
										{
										"has_active_booking": "1"
										}
									]
								}</code></pre>
								<small class="text-muted">Бот 5 И (высокие баллы screening ИЛИ есть активная бронь)</small>
							</div>
						</div>
					</div>
					
					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_or_nested">
								Вложенный $or: Сложная логика
							</button>
						</h2>
						<div id="example_or_nested" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{
									"id_bot": [5, 7],
									"$or": [
										{
										"tag": "screening",
										"var_greater": [{"score": 85}, {"rating": 90}]
										},
										{
										"$or": [
											{"has_active_booking": "1"},
											{"history_answer_contains": ["yes", "approved"]}
										]
										}
									]
									}</code></pre>
								<small class="text-muted">Боты 5 или 7 И ((высокие баллы screening) ИЛИ (активная бронь ИЛИ положительные ответы))</small>
							</div>
						</div>
					</div>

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
								<pre class="bg-light p-2 rounded"><code>{"tag":"screening","var_greater":{"total_score":85},"has_active_booking":"0"}</code></pre>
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
								<small class="text-muted">Сценарий 5, застряли на шаге 144</small>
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
								<pre class="bg-light p-2 rounded"><code>{"tag":"tech_round","booking_date_from":"2024-12-01"}</code></pre>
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
								<pre class="bg-light p-2 rounded"><code>{"tag":"screening"}</code></pre>
								<small class="text-muted">Тег "screening" где угодно: в бронях ИЛИ истории ИЛИ переменных</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_stuck_multi">
								Застрявшие на нескольких шагах
							</button>
						</h2>
						<div id="example_stuck_multi" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"id_scenario": 5, "stuck_on_step": ["144", "145", "step_final"]}</code></pre>
								<small class="text-muted">Сценарий 5, застряли на шагах 144 ИЛИ 145 ИЛИ step_final</small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_two_tags">
								Разные теги для бронирований и переменных
							</button>
						</h2>
						<div id="example_two_tags" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"booking_tag":"interview","var_greater":{"quiz1:total_score":85},"booking_date_from":"2024-10-10"}</code></pre>
								<small class="text-muted">Переменная с тегом прямо в имени ("quiz1") > 85 И брони с тегом "interview" от 10 октября — проще, чем задавать общий <code>tag</code> и переопределять его через <code>booking_tag</code></small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_var_tag_inline">
								Тег прямо в имени переменной
							</button>
						</h2>
						<div id="example_var_tag_inline" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"var_exists": ["quiz1:total_score", "quiz2:total_score"]}</code></pre>
								<small class="text-muted">Есть результат по quiz1 ИЛИ по quiz2 — у каждой переменной свой тег, без общего поля <code>tag</code></small>
							</div>
						</div>
					</div>

					<div class="accordion-item">
						<h2 class="accordion-header">
							<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#example_never_booked">
								Никогда не бронировали (в отличие от "отменили бронь")
							</button>
						</h2>
						<div id="example_never_booked" class="accordion-collapse collapse" data-bs-parent="#examplesAccordion">
							<div class="accordion-body">
								<pre class="bg-light p-2 rounded"><code>{"!var_exists": "booking_status"}</code></pre>
								<small class="text-muted">
									Переменная <code>booking_status</code> вообще ни разу не была установлена.
									Это НЕ то же самое, что <code>{"var_equal": {"booking_status": "none"}}</code> —
									тот вариант находит только тех, кто отменил бронь (переменная явно выставлена в "none"),
									и не увидит тех, кто никогда не доходил до шага бронирования.
									Чтобы получить "нет активной брони" в широком смысле (отменили ИЛИ никогда не бронировали),
									используйте <code>has_active_booking</code> — он уже учитывает оба случая.
								</small>
							</div>
						</div>
					</div>
</div>
				
				<!-- Logic Explanation -->
				<div class="alert alert-primary mt-4">
					<h6 class="alert-heading">🧮 Логика комбинирования</h6>
					<ul class="mb-0 small">
						<li><strong>Поля на верхнем уровне</strong> объединяются через <code>AND</code> (И)</li>
						<li><strong>Массив значений в одном поле</strong> → <code>OR</code> (ИЛИ) между значениями</li>
						<li><strong>Оператор $or</strong> → <code>OR</code> (ИЛИ) между группами условий</li>
						<li><strong>Вложенность</strong> → до 5 уровней <code>$or</code></li>
					</ul>
				</div>

			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
			</div>
		</div>
	</div>
</div>
';

// Subscriber card: one modal, filled by getSubscriberCard.php on a click on a row or its card button
echo '
<div class="modal fade" id="subscriberCardModal" tabindex="-1" aria-labelledby="subscriberCardModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-xl modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="subscriberCardModalLabel">Карточка подписчика</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
			</div>
			<div class="modal-body"></div>
		</div>
	</div>
</div>
<script>
(function() {
	const modalEl = document.getElementById("subscriberCardModal");
	const body = modalEl.querySelector(".modal-body");
	let openedId = null;

	document.addEventListener("click", function(e) {
		const row = e.target.closest("tr[data-subscriber-id]");
		if (!row) return;

		// A click on the row itself: not on its checkbox cell, buttons or modals (they are rendered inside the row),
		// and not the end of a text selection (copying chat_id)
		if (!e.target.closest(".subscriber-card-btn")) {
			if (e.target.closest("a, button, input, .modal, td:first-child")) return;
			if (window.getSelection().toString() !== "") return;
		}

		const id = openedId = row.dataset.subscriberId;
		body.innerHTML = "<p class=\"text-muted mb-0\">Загрузка…</p>";
		bootstrap.Modal.getOrCreateInstance(modalEl).show();

		fetch("../../processing/subscribers/getSubscriberCard.php?id=" + id)
			.then(r => r.text())
			.then(html => { if (openedId === id) body.innerHTML = html; })
			.catch(() => { if (openedId === id) body.innerHTML = "<p class=\"text-danger mb-0\">Ошибка соединения</p>"; });
	});
})();
</script>';

// Script for selection management
echo "<script>
(function() {

    // ====================================
    // SUBSCRIBERS SELECTION LOGIC
    // ====================================

    // Selection mode: 'include' or 'exclude'
    let selectionMode = '" . (!empty($_SESSION['select_all_filtered']) ? 'exclude' : 'include') . "';

    // Include mode: selected IDs
    const selectedSubscribers = new Set(" . json_encode($_SESSION['selected_subscribers'] ?? []) . ");

    // Exclude mode: deselected IDs
    const deselectedSubscribers = new Set(" . json_encode($_SESSION['deselected_subscribers'] ?? []) . ");

    const totalFilteredCount = " . $CountAllSubscribersByFiltStatus . ";

    let syncTimeout = null;

    // ====================================
    // SELECTION STATUS DISPLAY
    // ====================================

    function updateSelectionStatus() {
        const statusEl = document.getElementById('selectionStatus');
        if (!statusEl) return;

        if (selectionMode === 'exclude') {
            const selectedCount = totalFilteredCount - deselectedSubscribers.size;
            statusEl.textContent = 'Выбрано: ' + selectedCount + ' из ' + totalFilteredCount;
        } else {
            statusEl.textContent = selectedSubscribers.size > 0
                ? 'Выбрано: ' + selectedSubscribers.size
                : '';
        }
    }

    // ====================================
    // CHECKBOX INIT — mark checked rows on load
    // ====================================

    function initCheckboxes() {
        document.querySelectorAll('.subscriber-checkbox').forEach(function(checkbox) {
            const id = parseInt(checkbox.value);
            if (selectionMode === 'exclude') {
                checkbox.checked = !deselectedSubscribers.has(id);
            } else {
                checkbox.checked = selectedSubscribers.has(id);
            }
        });
        updateSelectAllCheckbox();
        updateSelectionStatus();
    }

    // ====================================
    // INDIVIDUAL CHECKBOX CHANGE
    // ====================================

    document.addEventListener('change', function(e) {
        if (!e.target.classList.contains('subscriber-checkbox')) return;

        const id = parseInt(e.target.value);

        if (selectionMode === 'exclude') {
            if (e.target.checked) {
                deselectedSubscribers.delete(id);
            } else {
                deselectedSubscribers.add(id);
            }
        } else {
            if (e.target.checked) {
                selectedSubscribers.add(id);
            } else {
                selectedSubscribers.delete(id);
            }
        }

        updateSelectAllCheckbox();
        updateSelectionStatus();
        debouncedSyncSession();
    });

    // ====================================
    // SELECT ALL ON PAGE
    // ====================================

    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function(e) {
            const isChecked = e.target.checked;
            document.querySelectorAll('.subscriber-checkbox').forEach(function(checkbox) {
                checkbox.checked = isChecked;
                const id = parseInt(checkbox.value);
                if (selectionMode === 'exclude') {
                    if (isChecked) {
                        deselectedSubscribers.delete(id);
                    } else {
                        deselectedSubscribers.add(id);
                    }
                } else {
                    if (isChecked) {
                        selectedSubscribers.add(id);
                    } else {
                        selectedSubscribers.delete(id);
                    }
                }
            });
            updateSelectAllCheckbox();
            updateSelectionStatus();
            debouncedSyncSession();
        });
    }

    function updateSelectAllCheckbox() {
        if (!selectAllCheckbox) return;
        const all = document.querySelectorAll('.subscriber-checkbox');
        const checked = Array.from(all).filter(cb => cb.checked).length;
        if (checked === 0) {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
        } else if (checked === all.length) {
            selectAllCheckbox.checked = true;
            selectAllCheckbox.indeterminate = false;
        } else {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = true;
        }
    }

    // ====================================
    // SELECT ALL FILTERED BUTTON
    // ====================================

    document.getElementById('btnSelectAllFiltered').addEventListener('click', function() {
        selectionMode = 'exclude';
        selectedSubscribers.clear();
        deselectedSubscribers.clear();
        // Check all visible checkboxes
        document.querySelectorAll('.subscriber-checkbox').forEach(cb => cb.checked = true);
        updateSelectAllCheckbox();
        updateSelectionStatus();
        debouncedSyncSession();
    });

    // ====================================
    // DESELECT ALL BUTTON
    // ====================================

    document.getElementById('btnDeselectAll').addEventListener('click', function() {
        selectionMode = 'include';
        selectedSubscribers.clear();
        deselectedSubscribers.clear();
        document.querySelectorAll('.subscriber-checkbox').forEach(cb => cb.checked = false);
        updateSelectAllCheckbox();
        updateSelectionStatus();
        syncSession(); // immediate, no debounce
    });

    // ====================================
    // SESSION SYNC
    // ====================================

    function debouncedSyncSession() {
        if (syncTimeout) clearTimeout(syncTimeout);
        syncTimeout = setTimeout(syncSession, 3000);
    }

    function syncSession() {
        const formData = new URLSearchParams();
        formData.append('update_selections', '1');
        formData.append('selection_mode', selectionMode);

        if (selectionMode === 'exclude') {
            deselectedSubscribers.forEach(id => formData.append('deselected_subscribers[]', id));
        } else {
            selectedSubscribers.forEach(id => formData.append('selected_subscribers[]', id));
        }

        return fetch('../../siteRouter.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: formData
        })
        .then(r => r.json())
        .then(function(data) {
            updateSelectionStatus();
            return data;
        })
        .catch(err => console.error('Selection sync error:', err));
    }

    // Update session when bulk action modals open
	document.addEventListener('show.bs.modal', function(e) {
		const modalId = e.target.id;
		if (modalId === 'modalExportCSV' || modalId === 'modalSendMessage') {
			if (syncTimeout) { clearTimeout(syncTimeout); syncTimeout = null; }
			syncSession().then(function(data) {
				updateModalContent(modalId, data || {count: 0});
			});
		}
	});

    // ====================================
    // MODAL CONTENT UPDATE
    // ====================================

    function updateModalContent(modalId, data) {
		const modal = document.getElementById(modalId);
		if (!modal) return;

		const alertEl = modal.querySelector('.alert');
		if (!alertEl) return;

		let effectiveCount;
		if (selectionMode === 'exclude') {
			effectiveCount = totalFilteredCount - deselectedSubscribers.size;
		} else {
			effectiveCount = data.count > 0 ? data.count : totalFilteredCount;
		}

		const hasSelections = selectionMode === 'exclude' || data.count > 0;

		if (hasSelections) {
			alertEl.className = 'alert alert-success';
			if (modalId === 'modalExportCSV') {
				alertEl.innerHTML = '<strong>✓ Будет экспортировано ' + effectiveCount + ' выбранных подписчиков</strong>';
			} else if (modalId === 'modalSendMessage') {
				alertEl.innerHTML = '<strong>✓ Сообщение будет отправлено ' + effectiveCount + ' выбранным подписчикам</strong>';
			}
		} else {
			alertEl.className = 'alert alert-warning';
			if (modalId === 'modalExportCSV') {
				alertEl.innerHTML = '<strong>Совет:</strong> Используйте чекбоксы для экспорта только выбранных подписчиков.';
			} else if (modalId === 'modalSendMessage') {
				alertEl.innerHTML = '<strong>Внимание!</strong> Сообщение будет отправлено всем подписчикам из текущего фильтра (' + totalFilteredCount + ' чел.)';
			}
		}
	}

    // Initialize
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCheckboxes);
    } else {
        initCheckboxes();
    }

})();
</script>";

// Style for custom toast notifications
echo '<style>
/* Custom Toast Notifications */
.custom-toast-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    pointer-events: none;
}

.custom-toast {
    min-width: 300px;
    max-width: 500px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    padding: 16px;
    gap: 12px;
    margin-top: 10px;
    opacity: 0;
    transform: translateX(400px);
    transition: all 0.3s ease;
    pointer-events: auto;
}

.custom-toast-show {
    opacity: 1;
    transform: translateX(0);
}

.custom-toast-success {
    border-left: 4px solid #0d6efd;
}

.custom-toast-warning {
    border-left: 4px solid #ffc107;
}

.custom-toast-error {
    border-left: 4px solid #dc3545;
}

.custom-toast-icon {
    font-size: 24px;
    font-weight: bold;
    flex-shrink: 0;
}

.custom-toast-success .custom-toast-icon {
    color: #0d6efd;
}

.custom-toast-warning .custom-toast-icon {
    color: #ffc107;
}

.custom-toast-error .custom-toast-icon {
    color: #dc3545;
}

.custom-toast-message {
    flex: 1;
    color: #333;
    font-size: 14px;
    line-height: 1.4;
}

.custom-toast-close {
    background: none;
    border: none;
    font-size: 24px;
    color: #999;
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    flex-shrink: 0;
    line-height: 1;
    transition: color 0.2s;
}

.custom-toast-close:hover {
    color: #333;
}

/* JSON textarea validation feedback */
textarea[name="json_query"].is-invalid {
	border-color: #dc3545 !important;
	border-width: 2px;
	background-color: #fff5f5;
}

textarea[name="json_query"].border-warning {
	border-color: #ffc107 !important;
	border-width: 2px;
	background-color: #fffbf0;
}

/* Brief success flash when UI updates JSON */
textarea[name="json_query"].border-success {
	border-color: #198754 !important;
	border-width: 2px;
	transition: border-color 0.3s ease;
}
</style>';