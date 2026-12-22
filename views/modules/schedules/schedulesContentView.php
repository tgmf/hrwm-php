<?php
// schedulesContentView.php

// Безопасная подготовка переменных из БД для передачи в JS
$schedule_name = $schedule_name ?? '';
$js_schedule_id = isset($schedule_id) ? (int)$schedule_id : 0;
$js_schedule_name = isset($schedule_name) ? json_encode($schedule_name, JSON_UNESCAPED_UNICODE) : '""';
$js_settings_json = isset($settings_json) && json_decode($settings_json) !== null ? $settings_json : '{}';

// Вывод HTML-разметки
echo '
    <style>
        /* Стили для слотов (остаются без изменений) */
        .slot-card.slot-blocked { opacity: 0.5; background-color: #f8f9fa; }
        .slot-card .form-check-input { width: 2.5em; height: 1.25em; cursor: pointer; }
        .slot-card .form-check { padding-left: 0; display: flex; align-items: center; }

        /* Стиль для "липкой" правой колонки */
        .details-panel-sticky {
            position: sticky;
            top: calc(var(--admin-header-h, 0px) + 20px); /* Отступ сверху, под липкой шапкой */
        }
        /* Стиль для выделения активного слота */
        .slot-card.active-slot {
            background-color: #cfe2ff; /* Bootstrap primary-subtle цвет */
            border-color: #9ec5fe !important;
        }
    </style>

    <!-- ========================================================== -->
    <!--     HTML ДЛЯ БОКОВОЙ ПАНЕЛИ (OFFCANVAS)                     -->
    <!-- ========================================================== -->
    <div class="offcanvas offcanvas-start w-50" tabindex="-1" id="settingsOffcanvas" aria-labelledby="settingsOffcanvasLabel">
      <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="settingsOffcanvasLabel"><i class="fa-solid fa-sliders me-2"></i>Настройки</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>
      <div class="offcanvas-body">
        './* Весь ваш HTML для полей Offcanvas остается здесь без изменений */'
        <div class="mb-3"><label for="schedule-name" class="form-label">Название расписания</label><input type="text" class="form-control" id="schedule-name" value="'.htmlspecialchars($schedule_name).'"></div><hr>
        <div class="mb-3"><label class="form-label">Период генерации/расширения</label><div class="input-group"><span class="input-group-text">С</span><input type="date" class="form-control" id="period-start"><span class="input-group-text">По</span><input type="date" class="form-control" id="period-end"></div></div>
        <div class="mb-3"><label class="form-label">Рабочие дни недели</label><div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="1" id="wd-1"><label class="form-check-label" for="wd-1">Пн</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="2" id="wd-2"><label class="form-check-label" for="wd-2">Вт</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="3" id="wd-3"><label class="form-check-label" for="wd-3">Ср</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="4" id="wd-4"><label class="form-check-label" for="wd-4">Чт</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="5" id="wd-5"><label class="form-check-label" for="wd-5">Пт</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="6" id="wd-6"><label class="form-check-label" for="wd-6">Сб</label></div><div class="form-check form-check-inline"><input class="form-check-input workday-checkbox" type="checkbox" value="0" id="wd-0"><label class="form-check-label" for="wd-0">Вс</label></div></div></div>
        <div class="mb-3"><label class="form-label">Рабочее время</label><div class="input-group"><span class="input-group-text">С</span><input type="time" class="form-control" id="worktime-start" step="1800"><span class="input-group-text">До</span><input type="time" class="form-control" id="worktime-end" step="1800"></div></div>
        <div class="mb-3"><label class="form-label">Параметры слота (в минутах)</label><div class="input-group"><span class="input-group-text">Длительность</span><input type="number" class="form-control" id="slot-duration" min="5" step="5"><span class="input-group-text">Перерыв</span><input type="number" class="form-control" id="break-duration" min="0" step="5"></div></div>
        <div class="mb-3"><label for="default-max-bookings" class="form-label">Лимит записей на слот по умолчанию</label><div class="input-group"><span class="input-group-text"><i class="fa-solid fa-users"></i></span><input type="number" class="form-control" id="default-max-bookings" min="1" step="1" value="1"></div></div>
      </div>
      <div class="offcanvas-footer p-3 border-top bg-light">
          <button class="btn btn-primary w-100" id="generate-btn"><i class="fa-solid fa-bolt me-2"></i>Сгенерировать / Расширить расписание</button>
      </div>
    </div>


    <!-- ========================================================== -->
    <!--     ОСНОВНАЯ РАЗМЕТКА СТРАНИЦЫ                               -->
    <!-- ========================================================== -->
    <div class="container-fluid mt-4 px-4">
        <!-- Верхняя панель: Заголовок и главная кнопка сохранения -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 id="schedule-title-header">Редактирование расписания: ' . htmlspecialchars($schedule_name) . '</h4>
            <button class="btn btn-success" id="save-all-btn">
                <i class="fa-solid fa-save me-2"></i>Сохранить ручные правки
            </button>
        </div>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fa-solid fa-calendar-days me-2"></i>Слоты расписания</h5>
                        <div class="d-inline-flex align-items-center">
                            <button class="btn btn-outline-secondary me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#settingsOffcanvas">
                                <i class="fa-solid fa-sliders me-1"></i> Генерация
                            </button>
                            <div class="dropdown me-2">
                                <button class="btn btn-outline-danger dropdown-toggle" type="button" id="bulkActionsDropdown" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-bolt me-1"></i> Действия
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bulkActionsDropdown">
                                    <li><a class="dropdown-item text-danger" href="#" id="clear-past-btn">
                                        <i class="fa-solid fa-clock-rotate-left me-2"></i>Удалить прошедшие даты
                                    </a></li>
                                    <li><a class="dropdown-item text-danger" href="#" id="clear-schedule-btn">
                                        <i class="fa-solid fa-trash me-2"></i>Очистить всё расписание
                                    </a></li>
                                </ul>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" id="periodFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fa-solid fa-calendar-alt me-2"></i>Фильтр периода
                                </button>
                                <ul class="dropdown-menu" aria-labelledby="periodFilterDropdown" id="period-filter-menu">
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="today">Сегодня</a></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="tomorrow">Завтра</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="this-week">Текущая неделя</a></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="next-week">Следующая неделя</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="this-month">Текущий месяц</a></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="next-month">Следующий месяц</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item period-filter-btn" href="#" data-period="all">Показать все</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Контейнер для слотов теперь здесь -->
                        <div id="slots-container" class="p-2 bg-light rounded" style="max-height: 75vh; overflow-y: auto;">
                            <div class="text-center p-5"><p class="text-muted">Загрузка слотов...</p></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- >>> ПРАВАЯ КОЛОНКА ДЛЯ ДЕТАЛЕЙ (6/12) <<< -->
            <div class="col-lg-6">
                <div class="details-panel-sticky">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fa-solid fa-circle-info me-2"></i>Информация по слоту</h5>
                        </div>
                        <div class="card-body details-card-body" id="booking-details-panel" style="min-height: 400px;">
                            <div class="d-flex flex-column justify-content-center align-items-center h-100 text-center text-muted">
                                <i class="fa-solid fa-arrow-pointer fa-2x mb-3"></i>
                                <p>Выберите слот в списке слева, чтобы посмотреть информацию о записавшихся.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- /.row -->
    </div> <!-- /.container-fluid -->
';
?>

<script>
document.addEventListener("DOMContentLoaded", () => {
    // --- ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ (без изменений) ---
    const scheduleId = <?php echo $js_schedule_id; ?>;
    const initialSettingsData = <?php echo $js_settings_json; ?>;
    const initialScheduleName = <?php echo $js_schedule_name; ?>;

    // --- ПОЛУЧЕНИЕ ЭЛЕМЕНТОВ DOM (добавлен новый элемент) ---
    const nameInput = document.getElementById('schedule-name');
    const periodStartInput = document.getElementById('period-start');
    const periodEndInput = document.getElementById('period-end');
    const worktimeStartInput = document.getElementById('worktime-start');
    const worktimeEndInput = document.getElementById('worktime-end');
    const slotDurationInput = document.getElementById('slot-duration');
    const breakDurationInput = document.getElementById('break-duration');
    const defaultMaxBookingsInput = document.getElementById('default-max-bookings');

    // Slot times are shown as 24h text: a native type="time" follows the browser locale and may show AM/PM.
    // The clock button still opens the native picker (a hidden time input), whose value is always HH:MM.
    const TIME_24H_RE = /^([01]\d|2[0-3]):[0-5]\d$/;
    function timeFieldHtml(cssClass, value) {
        return `<span class="slot-time-field position-relative d-inline-flex align-items-center">
            <input type="text" inputmode="numeric" maxlength="5" placeholder="ЧЧ:ММ" autocomplete="off" class="form-control form-control-sm ${cssClass}" value="${value}">
            <button type="button" class="btn btn-sm p-0 ms-1 slot-time-picker-btn" tabindex="-1" title="Выбрать время"><i class="fa-regular fa-clock"></i></button>
            <input type="time" class="slot-time-picker" tabindex="-1" aria-hidden="true">
        </span>`;
    }
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.slot-time-picker-btn');
        if (!btn) return;
        const field = btn.closest('.slot-time-field');
        const picker = field.querySelector('.slot-time-picker');
        const text = field.querySelector('input[type="text"]');
        picker.value = TIME_24H_RE.test(text.value) ? text.value : '';
        if (picker.showPicker) picker.showPicker(); else picker.focus();
    });
    document.addEventListener('change', function(e) {
        if (!e.target.matches('.slot-time-picker')) return;
        const text = e.target.closest('.slot-time-field').querySelector('input[type="text"]');
        text.value = e.target.value;
        text.classList.remove('is-invalid');
    });
    document.addEventListener('input', function(e) {
        if (!e.target.matches('.slot-start-time, .slot-end-time')) return;
        const digits = e.target.value.replace(/\D/g, '').slice(0, 4);
        e.target.value = digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
        e.target.classList.remove('is-invalid');
    });
    document.addEventListener('focusout', function(e) {
        if (!e.target.matches('.slot-start-time, .slot-end-time')) return;
        e.target.classList.toggle('is-invalid', !TIME_24H_RE.test(e.target.value));
    });
    const slotsContainer = document.getElementById('slots-container');
    const saveButton = document.getElementById('save-all-btn');
    const generateButton = document.getElementById('generate-btn');
    const periodFilterMenu = document.getElementById('period-filter-menu');
    // >>> НОВЫЕ ЭЛЕМЕНТЫ ДЛЯ ПРАВОЙ ПАНЕЛИ <<<
    const detailsPanel = document.getElementById('booking-details-panel');
    let activeSlotCard = null; // для хранения ссылки на активный слот
	
    // ==========================================================
    // --- ФУНКЦИИ ---
    // ==========================================================

    function applyPeriodFilter(period) {
        const toYMD = (date) => {
            // Эта функция всегда возвращает строку YYYY-MM-DD без учета времени
            const d = new Date(date);
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); // Коррекция на часовой пояс
            return d.toISOString().slice(0, 10);
        };
        
        const dayElements = document.querySelectorAll('#slots-container > .mb-4');
        if (dayElements.length === 0) return;

        const today = new Date();
        const todayStr = toYMD(today);

        let startDateStr, endDateStr;
        let showAll = false;

        switch (period) {
            case 'today':
                startDateStr = endDateStr = todayStr;
                break;
            case 'tomorrow':
                const tomorrow = new Date(today);
                tomorrow.setDate(today.getDate() + 1);
                startDateStr = endDateStr = toYMD(tomorrow);
                break;
            case 'this-week': {
                const startOfWeek = new Date(today);
                const dayOfWeek = today.getDay(); // 0=Вс, 1=Пн...
                const diff = today.getDate() - dayOfWeek + (dayOfWeek === 0 ? -6 : 1);
                startOfWeek.setDate(diff);

                const endOfWeek = new Date(startOfWeek);
                endOfWeek.setDate(startOfWeek.getDate() + 6);

                startDateStr = toYMD(startOfWeek);
                endDateStr = toYMD(endOfWeek);
                break;
            }
            case 'next-week': {
                const startOfThisWeek = new Date(today);
                const dayOfWeek = today.getDay();
                const diff = today.getDate() - dayOfWeek + (dayOfWeek === 0 ? -6 : 1);
                startOfThisWeek.setDate(diff);

                const startOfNextWeek = new Date(startOfThisWeek);
                startOfNextWeek.setDate(startOfThisWeek.getDate() + 7);

                const endOfNextWeek = new Date(startOfNextWeek);
                endOfNextWeek.setDate(startOfNextWeek.getDate() + 6);

                startDateStr = toYMD(startOfNextWeek);
                endDateStr = toYMD(endOfNextWeek);
                break;
            }
            case 'this-month': {
                const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                const endOfMonth = new Date(today.getFullYear(), today.getMonth() + 1, 0); // 0-й день следующего месяца = последний день текущего
                startDateStr = toYMD(startOfMonth);
                endDateStr = toYMD(endOfMonth);
                break;
            }
            case 'next-month': {
                const startOfNextMonth = new Date(today.getFullYear(), today.getMonth() + 1, 1);
                const endOfNextMonth = new Date(today.getFullYear(), today.getMonth() + 2, 0);
                startDateStr = toYMD(startOfNextMonth);
                endDateStr = toYMD(endOfNextMonth);
                break;
            }
            case 'all':
            default:
                showAll = true;
                break;
        }

        // Теперь сам цикл фильтрации
        dayElements.forEach(dayEl => {
            if (showAll) {
                dayEl.style.display = 'block';
                return;
            }

            const slotDateStr = dayEl.querySelector('h6[data-date]').dataset.date;
            // Простое и надежное сравнение строк
            if (slotDateStr >= startDateStr && slotDateStr <= endDateStr) {
                dayEl.style.display = 'block';
            } else {
                dayEl.style.display = 'none';
            }
        });
    }

    function populateForm(settings, name) {
        nameInput.value = name || '';
        periodStartInput.value = settings.period_start || '';
        periodEndInput.value = settings.period_end || '';
        document.querySelectorAll('.workday-checkbox').forEach(cb => {
            cb.checked = (settings.workdays || []).includes(parseInt(cb.value));
        });
        worktimeStartInput.value = settings.worktime_start || '09:00';
        worktimeEndInput.value = settings.worktime_end || '18:00';
        slotDurationInput.value = settings.slot_duration || 30;
        breakDurationInput.value = settings.break_duration || 0;
        defaultMaxBookingsInput.value = settings.default_max_bookings || 1;
    }

    function collectSettings() {
        const workdays = [];
        document.querySelectorAll('.workday-checkbox:checked').forEach(cb => {
            workdays.push(parseInt(cb.value));
        });
        const slotDuration = parseInt(slotDurationInput.value, 10);
        const breakDuration = parseInt(breakDurationInput.value, 10);
        const defaultMaxBookings = parseInt(defaultMaxBookingsInput.value, 10);
        return {
            name: nameInput.value,
            period_start: periodStartInput.value,
            period_end: periodEndInput.value,
            workdays: workdays,
            worktime_start: worktimeStartInput.value,
            worktime_end: worktimeEndInput.value,
            slot_duration: !isNaN(slotDuration) ? slotDuration : 30,
            break_duration: !isNaN(breakDuration) ? breakDuration : 0,
            default_max_bookings: !isNaN(defaultMaxBookings) ? defaultMaxBookings : 1
        };
    }
    
function renderSlots(slotsByDate) {
    slotsContainer.innerHTML = '';
    if (!slotsByDate || Object.keys(slotsByDate).length === 0) {
        slotsContainer.innerHTML = `<div class="text-center p-5"><p class="text-muted">Слоты не сгенерированы. Задайте параметры в настройках и нажмите "Сгенерировать / Расширить".</p></div>`;
        return;
    }
    for (const date in slotsByDate) {
        const dayDiv = document.createElement('div');
        dayDiv.className = 'mb-4';
        let slotsHtml = '';
        slotsByDate[date].forEach(slot => {
            const currentBookings = slot.current_bookings || 0;
            const maxBookings = slot.max_bookings || 1;
            const isVisible = slot.is_visible == 1;
            const isFull = currentBookings >= maxBookings;
            const badgeClass = isFull ? 'bg-secondary' : 'bg-success';
            const statusText = `${isFull ? 'Занято' : 'Свободно'} (${currentBookings}/${maxBookings})`;
            const blockedClass = !isVisible ? 'slot-blocked' : '';
            const isChecked = isVisible ? 'checked' : '';
            const toggleId = `toggle-slot-${slot.id || 'new-' + Date.now()}`;
           slotsHtml += `
                <div class="slot-card border rounded p-2 d-flex justify-content-between align-items-center ${blockedClass}" data-slot-id="${slot.id || ''}">
                    <div class="d-flex align-items-center flex-grow-1">
                        <i class="fa-regular fa-clock me-2"></i>
                        ${timeFieldHtml('slot-start-time', slot.time_start)}
                        <span class="mx-1">-</span>
                        ${timeFieldHtml('slot-end-time', slot.time_end)}
                        <div class="input-group input-group-sm ms-2" style="width: 100px;" title="Лимит записей">
                            <span class="input-group-text"><i class="fa-solid fa-users"></i></span>
                            <input type="number" class="form-control slot-max-bookings" value="${maxBookings}" min="1">
                        </div>
                        <span class="badge ${badgeClass} ms-2" style="white-space: nowrap;">${statusText}</span>
                    </div>

                    <!-- ОБЕРТКА ДЛЯ КНОПОК УПРАВЛЕНИЯ -->
                    <div class="d-flex align-items-center flex-shrink-0">
                        <div class="form-check form-switch mx-2" title="Видимость слота в боте">
                            <input class="form-check-input visibility-toggle" type="checkbox" role="switch" id="${toggleId}" ${isChecked}>
                        </div>
                        <button class="btn btn-sm btn-outline-danger remove-slot-btn" title="Удалить слот">×</button>
                    </div>
                </div>
            `;
        });

        dayDiv.innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0" data-date="${date}">${formatDate(date)}</h6>
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-secondary toggle-day-visibility-btn" title="Скрыть/показать все слоты дня">
                        <i class="fa-solid fa-eye-slash"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning change-date-btn" title="Изменить дату">
                        <i class="fa-solid fa-calendar"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-info duplicate-day-btn" title="Копировать на следующий день">
                        <i class="fa-solid fa-copy"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger delete-day-btn" title="Удалить день">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="slots-wrapper d-flex flex-wrap gap-2">
                ${slotsHtml}
                <div class="d-flex align-self-center">
                    <button class="btn btn-sm btn-outline-success add-slot-btn" title="Добавить слот">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </div>
            </div>
        `;
        slotsContainer.appendChild(dayDiv);
    }
}

    function formatDate(dateString) {
        const date = new Date(dateString);
        date.setMinutes(date.getMinutes() + date.getTimezoneOffset());
        const options = { year: 'numeric', month: 'long', day: 'numeric', weekday: 'long' };
        return new Intl.DateTimeFormat('ru-RU', options).format(date);
    }

    function applyInitialFilter() {
        const savedPeriod = localStorage.getItem(`schedule_${scheduleId}_filter`);
        const periodToApply = savedPeriod || 'all'; 
        const filterButton = periodFilterMenu.querySelector(`.period-filter-btn[data-period="${periodToApply}"]`);
        const buttonText = filterButton ? filterButton.textContent : 'Показать все';
        applyPeriodFilter(periodToApply);
        document.getElementById('periodFilterDropdown').innerHTML = `<i class="fa-solid fa-calendar-alt me-2"></i>${buttonText}`;
    }

    function loadSlots() {
        slotsContainer.innerHTML = '<div class="text-center p-5"><div class="spinner-border" role="status"><span class="visually-hidden">Загрузка...</span></div></div>';
        fetch(`/processing/schedules/loadSlots.php?id=${scheduleId}`)
            .then(response => {
                if (!response.ok) throw new Error(`Сетевая ошибка: ${response.status} ${response.statusText}`);
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    if (data.schedule_name) {
                        document.getElementById('schedule-title-header').textContent = 'Редактирование расписания: ' + data.schedule_name;
                    }
                    if (data.settings) {
                        populateForm(data.settings, data.schedule_name);
                    }
                    renderSlots(data.slots);
                    
                    // Вызываем применение фильтра после того, как слоты отрисованы
                    applyInitialFilter(); 
                    
                } else {
                    slotsContainer.innerHTML = `<div class="text-center p-5 text-danger">Ошибка загрузки: ${data.message}</div>`;
                }
            })
            .catch(err => {
                console.error("Ошибка при загрузке слотов:", err);
                slotsContainer.innerHTML = '<div class="text-center p-5 text-danger">Не удалось подключиться к серверу. Проверьте путь и консоль.</div>';
            });
    }

    // ==========================================================
    // --- ОБРАБОТЧИКИ СОБЫТИЙ ---
    // ==========================================================

    periodFilterMenu.addEventListener('click', (event) => {
        event.preventDefault();
        const target = event.target.closest('.period-filter-btn');
        if (target) {
            const periodValue = target.dataset.period;
            
            applyPeriodFilter(periodValue);
            document.getElementById('periodFilterDropdown').innerHTML = `<i class="fa-solid fa-calendar-alt me-2"></i>${target.textContent}`;
            localStorage.setItem(`schedule_${scheduleId}_filter`, periodValue);
        }
    });
    
    generateButton.addEventListener('click', function() {
        const settings = collectSettings();
        const payload = { settings: settings, slots: [], mode: 'generate' }; 
        generateButton.disabled = true;
        generateButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Генерация...';
        saveButton.disabled = true;

        fetch(`/processing/schedules/save.php?id=${scheduleId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(response => {
            if (!response.ok) { return response.text().then(text => { throw new Error(text) }); }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                alert(data.message || 'Генерация завершена успешно!');
                loadSlots();
                const offcanvasInstance = bootstrap.Offcanvas.getInstance(document.getElementById('settingsOffcanvas'));
                if (offcanvasInstance) {
                    offcanvasInstance.hide();
                }
            } else {
                alert('Ошибка генерации: ' + (data.message || 'Неизвестная ошибка.'));
            }
        })
        .catch(err => {
            console.error("Ошибка при генерации:", err);
            alert('Ошибка: ' + err.message);
        })
        .finally(() => {
            generateButton.disabled = false;
            generateButton.innerHTML = '<i class="fa-solid fa-bolt me-2"></i>Сгенерировать / Расширить расписание';
            saveButton.disabled = false;
        });
    });

    saveButton.addEventListener('click', function() {
        const badTime = Array.from(document.querySelectorAll('#slots-container .slot-start-time, #slots-container .slot-end-time'))
            .filter(input => !TIME_24H_RE.test(input.value));
        if (badTime.length > 0) {
            badTime.forEach(input => input.classList.add('is-invalid'));
            alert('Укажите время слотов в формате ЧЧ:ММ (24 часа).');
            return;
        }
        const settings = collectSettings();
        const editedSlots = [];
        
        document.querySelectorAll('#slots-container .slot-card').forEach(card => {
            const dayHeader = card.closest('.mb-4').querySelector('h6');
            if (dayHeader) {
                const isVisible = card.querySelector('.visibility-toggle').checked;
                const maxBookings = parseInt(card.querySelector('.slot-max-bookings').value, 10);
                editedSlots.push({
                    id: card.dataset.slotId,
                    date: dayHeader.dataset.date,
                    time_start: card.querySelector('.slot-start-time').value,
                    time_end: card.querySelector('.slot-end-time').value,
                    is_visible: isVisible,
                    max_bookings: !isNaN(maxBookings) && maxBookings > 0 ? maxBookings : 1
                });
            }
        });

        if (editedSlots.length === 0) {
            // Если слотов нет, но мы хотим сохранить настройки (например, только имя)
            // Мы все равно отправляем запрос, но с пустым массивом слотов
        }

        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Сохранение...';

        const seenDates = new Set();
        const dupeDates = new Set();
        document.querySelectorAll('#slots-container .mb-4').forEach(dayDiv => {
            const date = dayDiv.querySelector('h6[data-date]').dataset.date;
            if (seenDates.has(date)) dupeDates.add(date);
            seenDates.add(date);
        });
        if (dupeDates.size > 0) {
            const preview = [...dupeDates].slice(0, 2).join(', ');
            const suffix = dupeDates.size > 2 ? ` и ещё ${dupeDates.size - 2}...` : '';
            alert(`В расписании есть дублирующиеся даты: ${preview}${suffix}. Исправьте их перед сохранением.`);
            saveButton.disabled = false;
            return;
        }
        
        const payload = { settings: settings, slots: editedSlots, mode: 'save' };
        
        fetch(`/processing/schedules/save.php?id=${scheduleId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(response => {
            if (!response.ok) { return response.text().then(text => { throw new Error(text) }); }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                alert(data.message || 'Изменения успешно сохранены!');
                loadSlots(); 
            } else {
                alert('Ошибка сохранения: ' + (data.message || 'Неизвестная ошибка.'));
            }
        })
        .catch(err => {
            console.error("Ошибка при сохранении:", err);
            alert('Произошла ошибка при сохранении. Проверьте консоль.');
        })
        .finally(() => {
            saveButton.disabled = false;
            saveButton.innerHTML = '<i class="fa-solid fa-save me-2"></i>Сохранить ручные правки';
        });
    });

    slotsContainer.addEventListener('click', function(event) {
        
        // --- Удалить слот ---
        const removeBtn = event.target.closest('.remove-slot-btn');
        if (removeBtn) {
            const card = removeBtn.closest('.slot-card');
            if (confirm('Вы уверены, что хотите удалить этот слот?')) {
                card.remove();
            }
            return;
        }
        
        // --- Добавить новый слот ---
        const addBtn = event.target.closest('.add-slot-btn');
        if (addBtn) {
            // Оборачиваем кнопки в div, чтобы они были вместе
            const buttonsWrapper = addBtn.parentElement;
            const slotsWrapper = buttonsWrapper.parentElement;
            
            const newSlotCard = document.createElement('div');
            newSlotCard.className = 'slot-card border rounded p-2 d-flex justify-content-between align-items-center';
            newSlotCard.dataset.slotId = ''; 
            const newToggleId = `toggle-slot-new-${Date.now()}`;
            
            newSlotCard.innerHTML = `
                <div class="d-flex align-items-center flex-grow-1">
                    <i class="fa-regular fa-clock me-2"></i>
                    ${timeFieldHtml('slot-start-time', '14:00')}
                    <span class="mx-1">-</span>
                    ${timeFieldHtml('slot-end-time', '14:30')}
                    <div class="input-group input-group-sm ms-2" style="width: 100px;" title="Лимит записей">
                        <span class="input-group-text"><i class="fa-solid fa-users"></i></span>
                        <input type="number" class="form-control slot-max-bookings" value="1" min="1">
                    </div>
                    <span class="badge bg-success ms-2" style="white-space: nowrap;">Свободно (0/1)</span>
                </div>
                <div class="d-flex align-items-center flex-shrink-0">
                    <div class="form-check form-switch mx-2" title="Видимость слота в боте">
                        <input class="form-check-input visibility-toggle" type="checkbox" role="switch" id="${newToggleId}" checked>
                    </div>
                    <button class="btn btn-sm btn-outline-danger remove-slot-btn" title="Удалить слот">×</button>
                </div>
            `;
            // Вставляем новую карточку перед оберткой с кнопками
            slotsWrapper.insertBefore(newSlotCard, buttonsWrapper);
            return;
        }

        // --- Скопировать день ---
        const duplicateDayBtn = event.target.closest('.duplicate-day-btn');
        if (duplicateDayBtn) {
            // 1. Находим исходный блок дня
            const sourceDayDiv = duplicateDayBtn.closest('.mb-4');
            if (!sourceDayDiv) return;

            // 2. Вычисляем следующую дату
            const sourceDateStr = sourceDayDiv.querySelector('h6[data-date]').dataset.date;
            const sourceDate = new Date(sourceDateStr);
            sourceDate.setDate(sourceDate.getDate() + 1); // Увеличиваем день на 1
            // Форматируем новую дату в YYYY-MM-DD для data-атрибута
            const nextDateStr = sourceDate.toISOString().split('T')[0];
            const existing = document.querySelector(`#slots-container h6[data-date="${nextDateStr}"]`);

            if (existing) {
                alert(`День ${nextDateStr} уже существует. Измените дату после копирования.`);
                // still insert — user can change date manually after
            }

            // 3. Клонируем весь блок дня
            const newDayDiv = sourceDayDiv.cloneNode(true);

            // 4. Обновляем заголовок и data-атрибут в клоне
            newDayDiv.querySelector('h6').dataset.date = nextDateStr;
            newDayDiv.querySelector('h6').textContent = formatDate(nextDateStr);
            
            // 5. Проходим по всем скопированным слотам и сбрасываем их
            newDayDiv.querySelectorAll('.slot-card').forEach(card => {
                // Удаляем ID, чтобы при сохранении они создались как новые
                card.dataset.slotId = '';
                // Снимаем класс активности, если он был
                card.classList.remove('active-slot');
                
                // Генерируем новый уникальный ID для переключателя видимости
                const toggle = card.querySelector('.visibility-toggle');
                if (toggle) {
                    toggle.id = `toggle-slot-new-${Date.now()}-${Math.random()}`;
                }

                // Обновляем бейдж, т.к. в новом слоте записей 0
                const badge = card.querySelector('.badge');
                const maxBookingsInput = card.querySelector('.slot-max-bookings');
                if (badge && maxBookingsInput) {
                    badge.textContent = `Свободно (0/${maxBookingsInput.value})`;
                    badge.className = 'badge bg-success ms-2';
                }
            });
            
            // 6. Вставляем новый (клонированный) блок дня после исходного
            sourceDayDiv.insertAdjacentElement('afterend', newDayDiv);
            return; // Завершаем обработку
        }

        // --- Открыть карточку слота  ---
        const clickedCard = event.target.closest('.slot-card');
        if (clickedCard) {
            if (activeSlotCard) {
                activeSlotCard.classList.remove('active-slot');
            }
            
            clickedCard.classList.add('active-slot');
            activeSlotCard = clickedCard;
            const slotId = clickedCard.dataset.slotId;
            
            if (slotId) {
                detailsPanel.innerHTML = `
                    <div class="d-flex justify-content-center align-items-center h-100 p-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                `;
                fetch(`/processing/schedules/getBookingsForSlot.php?slot_id=${slotId}`)
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => { throw new Error(text || 'Ошибка сервера') });
                        }
                        return response.text();
                    })
                    .then(html => {
                        detailsPanel.innerHTML = html;
                    })
                    .catch(error => {
                        console.error('Ошибка загрузки данных о бронировании:', error);
                        detailsPanel.innerHTML = `<div class="alert alert-danger m-3">Не удалось загрузить данные: ${error.message}</div>`;
                    });
            } else {
                detailsPanel.innerHTML = `
                    <div class="d-flex flex-column justify-content-center align-items-center h-100 text-center text-muted p-3">
                        <i class="fa-solid fa-plus-circle fa-2x mb-3"></i>
                        <p>Это новый, еще не сохраненный слот. Информации о бронированиях нет.</p>
                    </div>
                `;
            }
        }

        // --- Удалить день ---
        const deleteDayBtn = event.target.closest('.delete-day-btn');
        if (deleteDayBtn) {
            const dayDiv = deleteDayBtn.closest('.mb-4');
            if (confirm('Удалить все слоты этого дня?')) {
                dayDiv.remove();
            }
            return;
        }

        // --- Скрыть/показать все слоты дня ---
        const toggleDayBtn = event.target.closest('.toggle-day-visibility-btn');
        if (toggleDayBtn) {
            const dayDiv = toggleDayBtn.closest('.mb-4');
            const toggles = dayDiv.querySelectorAll('.visibility-toggle');
            // Determine intent: if any are visible, hide all; otherwise show all
            const anyVisible = Array.from(toggles).some(t => t.checked);
            toggles.forEach(t => {
                t.checked = !anyVisible;
                t.closest('.slot-card').classList.toggle('slot-blocked', anyVisible);
            });
            // Update button icon to reflect current state
            const icon = toggleDayBtn.querySelector('i');
            icon.className = anyVisible ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
            return;
        }

        // --- Изменить дату ---
        const changeDateBtn = event.target.closest('.change-date-btn');
        if (changeDateBtn) {
            const dayDiv = changeDateBtn.closest('.mb-4');
            const h6 = dayDiv.querySelector('h6[data-date]');
            const currentDate = h6.dataset.date;

            // Replace h6 text with inline date input
            const originalText = h6.textContent;
            h6.innerHTML = `<input type="date" class="form-control form-control-sm d-inline-block w-auto" value="${currentDate}">`;
            const input = h6.querySelector('input');
            input.focus();

            const applyDateChange = () => {
                const newDate = input.value;
                if (!newDate || newDate === currentDate) {
                    // Cancelled or unchanged — restore
                    h6.textContent = originalText;
                    h6.dataset.date = currentDate;
                    return;
                }
                // Check for duplicate date in DOM
                const existing = document.querySelector(`#slots-container h6[data-date="${newDate}"]`);
                if (existing) {
                    alert(`День ${newDate} уже существует в расписании. Выберите другую дату.`);
                    // Restore original without closing input
                    h6.innerHTML = `<input type="date" class="form-control form-control-sm d-inline-block w-auto" value="${currentDate}">`;
                    h6.querySelector('input').addEventListener('blur', applyDateChange);
                    h6.querySelector('input').addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') applyDateChange();
                        if (e.key === 'Escape') { h6.textContent = originalText; h6.dataset.date = currentDate; }
                    });
                    return;
                }
                h6.textContent = formatDate(newDate);
                h6.dataset.date = newDate;
            };

            input.addEventListener('blur', applyDateChange);
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') applyDateChange();
                if (e.key === 'Escape') { h6.textContent = originalText; h6.dataset.date = currentDate; }
            });
            return;
        }
    });
	
    slotsContainer.addEventListener('change', function(event) {
        const toggle = event.target;
        if (toggle.classList.contains('visibility-toggle')) {
            const card = toggle.closest('.slot-card');
            if (card) {
                card.classList.toggle('slot-blocked', !toggle.checked);
            }
        }
    });

    // --- Очистить прошедшие даты ---
    document.getElementById('clear-past-btn').addEventListener('click', function(e) {
        e.preventDefault();
        const today = new Date().toISOString().slice(0, 10);
        const pastDays = Array.from(document.querySelectorAll('#slots-container .mb-4'))
            .filter(d => d.querySelector('h6[data-date]').dataset.date < today);
        if (pastDays.length === 0) {
            alert('Нет прошедших дат.');
            return;
        }
        if (confirm(`Удалить ${pastDays.length} прошедших дней со всеми слотами?`)) {
            pastDays.forEach(d => d.remove());
        }
    });

    // --- Очистить всё расписание ---
    document.getElementById('clear-schedule-btn').addEventListener('click', function(e) {
        e.preventDefault();
        if (confirm('Удалить все слоты расписания? Это действие необратимо.')) {
            document.querySelectorAll('#slots-container .mb-4').forEach(d => d.remove());
        }
    });

    // ==========================================================
    // --- ИНИЦИАЛИЗАЦИЯ ---
    // ==========================================================
    populateForm(initialSettingsData, initialScheduleName);
    loadSlots();
});

</script>