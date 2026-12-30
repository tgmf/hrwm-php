<?php
// /views/scenarios/scenarioContentView.php
require_once __DIR__ . '/../../classes/ScheduleReporter.php'; // DEFAULT_TEXTS; not in requireClasses.php
// Формируем структуру данных для JavaScript.
$modules_data_for_js = array( // Используем синтаксис array()
    // Добавляем наш новый модуль
    'bulkMessages' => array(
        'name' => 'Массовая рассылка',
        // Проверяем, существует ли переменная, перед использованием
        'items' => isset($available_bulk_messages_for_module) ? $available_bulk_messages_for_module : array()
    ),
    'schedule' => array(
        'name' => 'Расписание',
        // Проверяем, существует ли переменная, перед использованием
        'items' => isset($available_schedules_for_module) ? $available_schedules_for_module : array()
    ),
    // Analytics module — template-based dashboard reports sent to group chats
    'analytics' => array(
        'name' => 'Аналитика',
        'items' => isset($available_analytics_templates) ? $available_analytics_templates : array()
    ),
    // Gamification module — ranked leaderboard reports sent to group chats
    'gamification' => array(
        'name' => 'Геймификация',
        'items' => isset($available_gamification_configs) ? $available_gamification_configs : array()
    ),
);

// Кодируем финальную структуру в JSON для безопасной передачи в JavaScript.
$modules_data_json = json_encode($modules_data_for_js, JSON_UNESCAPED_UNICODE);

// В будущем это можно будет брать из настроек, а пока просто для примера
$date_variables_for_trigger = array(
    'Записи' => array(
        '{booking_start_at}'     => 'Начало слота',
        '{booking_end_at}'       => 'Конец слота',
        '{booking_created_at}'   => 'Дата создания брони',
    )
);

// Кодируем в JSON для JavaScript
$variables_for_trigger_json = json_encode($date_variables_for_trigger, JSON_UNESCAPED_UNICODE);

echo '
    <div class="offcanvas offcanvas-end offcanvas-wide" tabindex="-1" id="blockSidebar">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sidebarTitle">Редактирование блока</h5>
        <span class="view-only-badge badge text-bg-warning ms-3"><i class="fa-solid fa-eye me-1"></i>Только просмотр</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column">
    <!-- fieldset: в режиме просмотра отключает разом все поля, в том числе добавленные из JS -->
    <fieldset class="row" id="sidebarFields">
        
    <!-- ========================================================= -->
    <!-- [КОЛОНКА 1] Левая: Действия -->
    <!-- ========================================================= -->
    <div class="col-md-4 border-end" id="sidebar-settings-column">
        <div id="additionalSettingsGroup">
            <h6>Действия
                <a href="../../controllers/help/helpController.php#actions" target="_blank" title="Открыть справочник по действиям">
                    <i class="fa-solid fa-circle-question"></i> <!-- Иконка знака вопроса -->
                </a>
            </h6>		
            <small class="form-text text-muted mb-2 d-block">
                Действия выполняются по порядку, сверху вниз.
            </small>
            
            <!-- Сюда JavaScript будет динамически добавлять карточки действий -->
            <div id="actionStackList" class="mb-3"></div>

            <!-- Выпадающий список для добавления нового действия -->
            <div class="input-group input-group-sm">
                <select class="form-select" id="selectNewAction">
                    <option value="" disabled selected>+ Добавить действие...</option>
                    
                    <!-- ======================================================= -->
                    <!-- ОБЩИЕ ДЕЙСТВИЯ (ДЛЯ ВСЕХ ТИПОВ БЛОКОВ) -->
                    <!-- ======================================================= -->
                    <optgroup label="Общие действия">
                        <option value="commandEntry" data-hook="process" data-type="all">Вход по команде</option>
                        <option value="banTGUser" data-hook="process" data-type="all">Заблокировать пользователя</option>
                        <option value="notifyAdmins" data-hook="process" data-type="all">Отправить сообщение</option>
                        <option value="logToSpreadsheet" data-hook="process" data-type="all">Записать в Google Spreadsheet</option>
                    </optgroup>
                    
                    <optgroup label="Управление записями">
                        <option value="cancelBookingAction" data-hook="process" data-type="all">Отменить запись (счетчик)</option>
                        <option value="rescheduleBookingAction" data-hook="process" data-type="all">Перенести запись (счетчик) - устарело: перенос происходит сам при выборе нового слота</option>
                        <option value="checkScheduleSlots" data-hook="process" data-type="all">Проверить свободные места</option>
                    </optgroup>

                    <optgroup label="Переменные">
                        <option value="setVariables" data-hook="process" data-type="all">Установить переменные</option>
                    </optgroup>

                    <!-- ======================================================= -->
                    <!-- ДЕЙСТВИЯ ТОЛЬКО ДЛЯ РОУТЕРОВ (ОБОГАЩЕНИЕ КОНТЕКСТА) -->
                    <!-- ======================================================= -->
                    <optgroup label="Действия для Роутера">
                        <option value="injectBookingStatus" data-hook="process" data-type="router">Обновить данные записи (вручную, обычно не нужно)</option>
                        <option value="injectUserCounters" data-hook="process" data-type="router">Проверить счетчики отмен</option>
                    </optgroup>

                    <!-- ======================================================= -->
                    <!-- ДЕЙСТВИЯ ТОЛЬКО ДЛЯ ОБЫЧНЫХ БЛОКОВ -->
                    <!-- ======================================================= -->
                    <optgroup label="Управление попытками">
                        <option value="incrementAttemptCounter" data-hook="begin_attempt" data-type="scenario">Начать новую попытку</option>
                        <option value="applicationPassed" data-hook="process" data-type="scenario">Анкета успешно пройдена</option>
                        <option value="applicationFailed" data-hook="process" data-type="scenario">Анкета провалена</option>
                    </optgroup>
                    
                    <optgroup label="Обработка ответа">
                        <option value="saveUserAnswer" data-hook="process" data-type="scenario">Сохранить ответ пользователя</option>
                        <option value="saveDialogQuestion" data-hook="process" data-type="scenario">Сохранить вопрос для ИИ диалога</option>
                        <option value="forwardUserMessage" data-hook="process" data-type="scenario">Переслать сообщение пользователя в группу</option>
                        <option value="askAiDialog" data-hook="after_send" data-type="scenario">ИИ диалог: ответить на вопрос</option>
                        <option value="keepMessage" data-hook="process" data-type="scenario">Не заменять сообщение</option>
                    </optgroup>
                    
                    <optgroup label="Валидация (проверка ответа)">
                        <option value="validate_fio" data-hook="validate" data-type="scenario">Валидация: ФИО</option>
                        <option value="validate_phone" data-hook="validate" data-type="scenario">Валидация: Телефон</option>
                        <option value="validate_email" data-hook="validate" data-type="scenario">Валидация: Email</option>
                        <option value="validate_url" data-hook="validate" data-type="scenario">Валидация: Ссылка (URL)</option>
                        <option value="validate_hh_resume" data-hook="validate" data-type="scenario">Валидация: Ссылка на hh.ru</option>
                        <option value="validate_integer_only" data-hook="validate" data-type="scenario">Валидация: Целое число</option>
                        <option value="validate_text_only" data-hook="validate" data-type="scenario">Валидация: Только текст</option>
                    </optgroup>
                    
                    <optgroup label="Подсчет и результаты">
                        <option value="assessQuestionnaireWithAi" data-hook="after_send" data-type="all">Оценить анкету с помощью ИИ</option>
                        <option value="calculateAndShowResults" data-hook="finalize" data-type="all">Посчитать и показать результаты</option>
                        <option value="generateAndShowQuestionnaire" data-hook="finalize" data-type="all">Сформировать и показать анкету</option>
                    </optgroup>

                </select>
                <button class="btn btn-primary" id="addActionStackButton" title="Добавить выбранное действие в стек">+</button>
            </div>
        </div>
    </div> <!-- Конец левой колонки -->

    <!-- ========================================================= -->
    <!-- [КОЛОНКА 2] Центральная: Текст, Кнопки, Модули -->
    <!-- ========================================================= -->
    <div class="col-md-4 border-end" id="sidebar-content-column">

    <!-- ОБЩЕЕ ПОЛЕ ДЛЯ ТЕГОВ (вне textEditorGroup) -->
        <div class="mb-3" id="commonTagsField">
            <label class="form-label">Теги</label>
            <input type="text" class="form-control" id="editBlockTags" placeholder="quiz1, section_a, screening">
            <small class="form-text text-muted">Укажите теги через запятую. Первый тег используется для фильтрации данных попытки.</small>
        </div>
        <hr>

        <!-- Группа для редактирования ТЕКСТА -->
        <div id="textEditorGroup">
            <div class="mb-2">
                <label class="form-label">Вставить переменную</label>
                <div class="input-group">
                    <select class="form-select" id="insertVariableSelect">
                        <option value="">Выбрать переменную...</option>
                        <!-- JavaScript заполнит этот список -->
                    </select>
                    <button class="btn btn-outline-secondary" type="button" id="insertVariableButton">Вставить</button>
                </div>
                <div class="input-group">
                    <select class="form-select" id="insertAggVariableSelect">
                        <option value="">Выбрать агрег. переменную...</option>
                    </select>
                    <button class="btn btn-outline-secondary" type="button" id="insertAggVariableButton">Вставить</button>
                </div>
            </div>		
            <div class="mb-3">
                <label class="form-label">Текст</label>
                <textarea class="form-control" id="editBlockText" rows="8"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Emodji</label>
                <div id="emoji-panel"></div>
            </div>
        </div>

        <!-- Группа для редактирования МОДУЛЕЙ -->
        <div id="moduleEditorGroup" class="d-none">
            <div class="mb-3">
                <label for="selectModuleType" class="form-label">Тип модуля</label>
                <select class="form-select" id="selectModuleType"></select>
            </div>
            <div class="mb-3">
                <label for="selectModuleInstance" class="form-label">Выбрать модуль</label>
                <select class="form-select" id="selectModuleInstance"></select>
            </div>
            <div id="moduleParamsSection"></div>
        </div>
        
        <!-- Группа для редактирования РОУТЕРА (JS вставит сюда #routerEditorGroup) -->
        <div id="routerEditorPlaceholder"></div>

        <!-- Группа для редактирования КНОПОК -->
        <div id="buttonEditorGroup">
            <hr>
            <h6>Кнопки</h6>
            <div id="editBlockButtons" class="mb-3"></div>
            <button class="btn btn-sm btn-success" id="addSidebarButton">+ Добавить кнопку</button>
        </div>
        
    </div> <!-- Конец центральной колонки -->
    
    <!-- ========================================================= -->
    <!-- [КОЛОНКА 3] Правая: Медиа -->
    <!-- ========================================================= -->
    <div class="col-md-4" id="sidebar-media-column">
        <div id="mediaEditorGroup">
            <h6>Медиа</h6>
            
<!-- Область для предпросмотра -->
<div class="mb-3" id="mediaPreviewContainer" style="display: none;">
    <img id="mediaPreview" src="" alt="Предпросмотр" class="img-fluid rounded mb-2">
    <div class="d-grid"> <!-- Используем d-grid для кнопки на всю ширину -->
        <button id="deleteMediaButton" class="btn btn-outline-danger">
            <i class="bi bi-trash me-2"></i>Удалить медиа
        </button>
    </div>
</div>

            <!-- Поле для вставки URL -->
            <div class="mb-3">
                <label for="editBlockMediaUrl" class="form-label">Ссылка (URL) на медиа</label>
                <input type="text" class="form-control" id="editBlockMediaUrl" placeholder="https://example.com/image.jpg">
            </div>

            <!-- Кнопка для загрузки файла -->
            <div class="mb-3">
                <label for="uploadMediaButton" class="form-label">Или загрузите с компьютера</label>
                <input class="form-control" type="file" id="uploadMediaInput" accept="image/jpeg, image/png, image/gif, video/mp4, video/webm, audio/mpeg, audio/ogg, .pdf, .doc, .docx, .xls, .xlsx, .ppt, .pptx, .txt, .csv, .zip">
                <div id="uploadStatus" class="form-text"></div>
            </div>
        </div>
    </div> <!-- Конец правой колонки -->

        </fieldset> <!-- /.row -->

      </div> <!-- /.offcanvas-body -->
    </div> <!-- /.offcanvas -->

    <!-- Режим просмотра: сценарий редактирует кто-то другой (renderViewOnlyBar) -->
    <div id="view-only-bar" class="d-none" role="status">
        <span><i class="fa-solid fa-eye me-2"></i><strong>Только просмотр.</strong> <span id="view-only-text"></span></span>
        <button id="view-only-download" type="button" class="btn btn-sm btn-outline-dark d-none" title="Файл .json. Из него можно создать сценарий: страница «Сценарии», кнопка «Создать»">Скачать мою версию</button>
        <button id="view-only-refresh" type="button" class="btn btn-sm btn-outline-dark" title="Показать последнюю сохранённую версию">Обновить</button>
        <button id="view-only-take" type="button" class="btn btn-sm btn-dark"></button>
    </div>

    <div id="canvasContainer">
      <div id="canvas"></div>
        <div id="selection-box"></div>
    </div>

    <div id="zoom-controls">
        <button id="zoom-out-btn" class="btn btn-secondary btn-sm" title="Уменьшить">-</button>
        <button id="zoom-reset-btn" class="btn btn-secondary btn-sm" title="Сбросить масштаб">1:1</button>
        <button id="zoom-in-btn" class="btn btn-secondary btn-sm" title="Увеличить">+</button>
    </div>

<div id="add-block-btn">
    <button class="btn btn-primary" onclick="addBlock()">+ Блок</button>
    <button class="btn btn-info" onclick="addModuleBlock()">+ Модуль</button>
    <button class="btn btn-warning" onclick="addRouterBlock()">+ Роутер</button>
    <button class="btn btn-secondary" onclick="addTriggerBlock()">+ Триггер</button>
    <button class="btn btn-light" onclick="openTemplatePicker()">+ Шаблон</button>
    <button class="btn btn-outline-light ms-3" onclick="copyScenario()" title="Скопировать весь сценарий в буфер обмена (JSON)">
        <i class="fa-solid fa-copy me-2"></i>Копировать
    </button>
    <button class="btn btn-outline-light" onclick="openReplaceModal()" title="Заменить весь сценарий блоками из файла или JSON">
        <i class="fa-solid fa-file-import me-2"></i>Заменить
    </button>
    <button id="publish-btn" type="button" class="btn btn-success ms-3">
        <i class="fa-solid fa-paper-plane me-2"></i>Опубликовать
    </button>       
</div>
';
?>

<!-- ================================= -->
<!-- НОВОЕ КОНТЕКСТНОЕ МЕНЮ ДЛЯ ХОЛСТА -->
<!-- ================================= -->
<ul id="canvas-context-menu" class="dropdown-menu">
    <li><a class="dropdown-item" href="#" data-type="scenario"><i class="fa-solid fa-square-plus me-2"></i>Добавить Блок</a></li>
    <li><a class="dropdown-item" href="#" data-type="trigger"><i class="fa-solid fa-hourglass-start me-2"></i>Добавить Триггер</a></li>
    <li><a class="dropdown-item" href="#" data-type="router"><i class="fa-solid fa-sitemap me-2"></i>Добавить Роутер</a></li>
    <li><a class="dropdown-item" href="#" data-type="module"><i class="fa-solid fa-puzzle-piece me-2"></i>Добавить Модуль</a></li>
    <li><a class="dropdown-item" href="#" data-type="comment"><i class="fa-solid fa-note-sticky me-2"></i>Добавить Заметку</a></li>
    <li>
        <hr class="dropdown-divider">
    </li>
    <li><a class="dropdown-item" href="#" data-action="paste"><i class="fa-solid fa-paste me-2"></i>Вставить</a></li>
    <li><a class="dropdown-item" href="#" data-action="paste-template"><i class="fa-solid fa-layer-group me-2"></i>Вставить шаблон</a></li>
</ul>

<!-- Выбор шаблона для «Вставить шаблон» (меню холста и кнопка «+ Шаблон»), заполняет openTemplatePicker -->
<div class="modal fade" id="templatePickerModal" tabindex="-1" aria-labelledby="templatePickerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="templatePickerLabel">Вставить шаблон</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Все блоки шаблона вставятся с новыми id, как при обычной вставке</p>
                <div id="templatePickerList" class="list-group"></div>
            </div>
        </div>
    </div>
</div>

<!-- «Заменить»: все блоки сценария меняются на блоки из файла или вставленного JSON, см. openReplaceModal -->
<div class="modal fade" id="replaceModal" tabindex="-1" data-bs-backdrop="static" aria-labelledby="replaceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="replaceModalLabel">Заменить сценарий</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <strong>Все блоки этого сценария (<span id="replaceCurrentCount"></span>) будут удалены</strong> и заменены новыми. Отменить замену нельзя.
                    <button type="button" class="btn btn-link alert-link p-0 align-baseline" onclick="downloadMyVersion()">Скачать текущую версию</button>
                </div>
                <label for="replaceFile" class="form-label">Файл</label>
                <input type="file" class="form-control" id="replaceFile" accept=".json,.txt,.js">
                <label for="replaceJson" class="form-label mt-3">или JSON</label>
                <textarea class="form-control font-monospace" id="replaceJson" spellcheck="false" placeholder='{"blocks": [...]}'></textarea>
                <div class="invalid-feedback" id="replaceError"></div>
                <div class="valid-feedback" id="replaceSummary"></div>
                <div class="text-warning-emphasis small mt-2 d-none" id="replaceMissing"></div>
                <p class="text-muted small mt-3 mb-0">ID блоков останутся такими, как в файле или JSON. Название, настройки и бот сценария не изменятся. Бот продолжит работать по опубликованной версии, пока вы не нажмёте «Опубликовать».</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-danger" id="replaceConfirm" disabled>Заменить сценарий</button>
            </div>
        </div>
    </div>
</div>

<!-- Block Context Menu -->
<ul id="block-context-menu" class="dropdown-menu">
    <li><a class="dropdown-item" href="#" data-action="copy"><i class="fa-solid fa-copy me-2"></i>Копировать</a></li>
    <li><a class="dropdown-item" href="#" data-action="duplicate"><i class="fa-solid fa-clone me-2"></i>Дублировать</a></li>
    <li>
        <hr class="dropdown-divider">
    </li>
    <li><a class="dropdown-item text-danger" href="#" data-action="delete"><i class="fa-solid fa-trash me-2"></i>Удалить</a></li>
</ul>
<script>
// =========================================
// ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ И КОНСТАНТЫ
// =========================================
// Единая структура для всех переменных (text editor, router, triggers)
const allVariables = <?php echo $variables_json; ?>;
const aggVariables = <?php echo $agg_variables_json; ?>;
const subscriberGroups = <?php echo json_encode(isset($available_subscriber_groups) ? $available_subscriber_groups : [], JSON_UNESCAPED_UNICODE); ?>;
const emojiList = [
    '👋', '👍', '❤️', '😂', '😊', '😍', '🤔', '🎉', '🔥', '💯', '👏', '🙏', '🤝', '🥳', '🤯', '🤩',
    '✅', '❌', '➡️', '⬅️', '⬆️', '⬇️', '👇', '👉', '👈', '🔔', '📌', '🔗', '💡', '❗', '❓', '🔹', '▪️',
    '💰', '💸', '📈', '📉', '💼', '💳', '🎁', '🚀', '🎯', '⚙️', '💻', '📱', '⌨️', '✏️', '📄', '📅',
    '⏰', '📞', '📧', '🔍', '🌍', '🏠', '🛠️', '⚙️', '✨', '☕️', '🍔',
    '🔒', '🔓', '🔐', '🔑', '🚫',
    '🔄', '🗓️', '🕰️', '⇄'
];
let blocks = [];
let blockCount = 0;
let currentEditingBlockId = null;
let currentEditingToken = null;
let currentScenarioId = null;
let currentBotId = null;
const gridSize = 20;
let currentScale = 1.0;
let isPanning = false;
let wasPanning = false;
let totalPanDistance = 0;
let lastMouseX, lastMouseY;
// Selection box variables
let isBoxSelecting = false;
let boxSelectStartX = 0;
let boxSelectStartY = 0;
let selectedBlocks = new Set(); // Store selected block IDs
let uploadInProgress = false; // Flag to prevent scenario save during upload
let viewOnly = false; // Сценарий редактирует кто-то другой: ничего не меняем и не сохраняем
let controlLost = false; // Эта вкладка редактировала, но управление забрали
let hasUnsavedChanges = false; // Есть правки, которые сервер ещё не записал
let currentEditor = null; // Кто редактирует: {name, self} или null
const availableModules = <?php echo $modules_data_json; ?>;
// Кодируем PHP-массив с расписаниями в безопасный JSON и передаем его в JS-переменную
const availableSchedulesForActions = <?php echo json_encode($all_schedules_for_actions, JSON_UNESCAPED_UNICODE); ?>;
// Только расписания, привязанные к редактируемому сценарию (для действий, которые работают с расписанием сценария)
const availableSchedulesForScenario = <?php echo json_encode(isset($available_schedules_for_module) ? $available_schedules_for_module : [], JSON_UNESCAPED_UNICODE); ?>;
// Тексты блока «Расписание» по умолчанию (ключ - имя в params): ими заполняются новые блоки, их же видит пользователь, если поле пустое
const defaultScheduleTexts = <?php echo json_encode(ScheduleModule::DEFAULT_TEXTS, JSON_UNESCAPED_UNICODE); ?>;
// То же для авто-отчёта, который этот блок отправляет в свои чаты
const defaultScheduleReportTexts = <?php echo json_encode(ScheduleReporter::DEFAULT_TEXTS, JSON_UNESCAPED_UNICODE); ?>;
const triggerAvailableDateVariables = <?php echo $variables_for_trigger_json; ?>;
// Block context menu handling
let blockContextMenuTarget = null;
let lastFocusedTextField = null;

function escapeHtml(text) {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Поля вроде params хранят произвольные key/value пары и должны быть объектом.
// JS позволяет присвоить строковый ключ массиву, но JSON.stringify() такие ключи
// молча отбрасывает — если поле когда-то "испортилось" в [] (например, из-за
// PHP json_decode/json_encode на пустом объекте), дальнейшие правки в него
// пропадают при сохранении без единой ошибки. Вызывать перед каждой записью
// в такое поле.
function ensureObjectField(container, key) {
    if (!container[key] || Array.isArray(container[key]) || typeof container[key] !== 'object') {
        container[key] = {};
    }
    return container[key];
}

// ===========================================================
// ОСНОВНЫЕ ФУНКЦИИ-ПОМОЩНИКИ (СОХРАНЕНИЕ, ПУБЛИКАЦИЯ)
// ===========================================================

// Копия блоков в том виде, в котором они хранятся на сервере
function blocksForSave() {
    const copy = JSON.parse(JSON.stringify(blocks)); // Глубокая копия блоков
    copy.forEach(block => {
        // Transform block_tags from comma-separated string to array
        if (block.block_tags && typeof block.block_tags === 'string') {
            block.block_tags = block.block_tags.split(',')
                .map(tag => tag.trim())
                .filter(tag => tag);
        }
        if (block.actions) {
            block.actions.forEach(action => {
                if (action.function === 'calculateAndShowResults' && action.params.verdicts) {
                    action.params.verdicts.forEach(verdict => {
                        verdict.from = parseInt(verdict.from, 10) || 0;
                    });
                }
            });
        }
    });
    return copy;
}

// Сохранение всех блоков (отправка на сервер для временного сохранения)
function saveAllBlocks() {
    hasUnsavedChanges = true;
    if (viewOnly) { // например, файл догрузился после того, как управление забрали
        renderViewOnlyBar();
        return;
    }
    if (uploadInProgress) return; // Prevent saving while upload is in progress
    if (window.saveTimeout) clearTimeout(window.saveTimeout);

    window.saveTimeout = setTimeout(() => {
        const dataToSend = {
            id_scenario: currentScenarioId,
            blocks: blocksForSave(),
            editingToken: currentEditingToken
        };
        hasUnsavedChanges = false; // правки, сделанные во время отправки, снова поставят true

        fetch('../../processing/scenarios/scenarioProc.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(dataToSend)
            })
            .then(async response => {
                const data = await response.json();
                if (data.status !== 'success') hasUnsavedChanges = true;
                if (response.status === 409) loseControl(data.editor); // управление забрали
                return data;
            })
            .then(data => {
                console.log('=== AUTOSAVE STATUS ===');
                console.log('Block count:', blocks.length);
                console.log('Status:', data.status || 'N/A');
                console.log('=======================');
            })
            .catch(err => {
                hasUnsavedChanges = true;
                console.error("Ошибка сохранения:", err);
            });
    }, 1000);
}

// ===========================================================
// КТО РЕДАКТИРУЕТ: РЕЖИМ ПРОСМОТРА И ПЕРЕДАЧА УПРАВЛЕНИЯ
// Редактирует одна вкладка — та, чей токен записан на сервере (classes/ScenarioEditor.php). Остальные смотрят.
// ===========================================================

const EDITOR_PING_INTERVAL = 15000;
const EDITOR_URL = '../../processing/scenarios/editingControl.php';
let leavingPage = false; // перезагружаем сами: не спрашивать про несохранённые изменения

function editorRequestBody(action, token) {
    return new URLSearchParams({ id_scenario: currentScenarioId, action: action, token: token || '' });
}

async function editorRequest(action) {
    const response = await fetch(EDITOR_URL, { method: 'POST', body: editorRequestBody(action, currentEditingToken) });
    const data = await response.json();
    if (data.status !== 'success') throw new Error(data.message);
    return data;
}

// Сообщает серверу, что вкладка открыта, и узнаёт, кто сейчас редактирует
async function pingEditor() {
    try {
        const hadControl = !viewOnly;
        const data = await editorRequest('ping');
        if (hadControl) {
            if (!data.control) loseControl(data.editor);
        } else {
            currentEditor = data.editor;
            renderViewOnlyBar();
        }
    } catch (e) {
        console.error('Не удалось проверить, кто редактирует сценарий:', e); // повторим через 15 секунд
    }
}

// Управление забрали. Правки остаются на экране, но уже не сохраняются
function loseControl(editor) {
    clearTimeout(window.saveTimeout);
    controlLost = true;
    currentEditingToken = null;
    if (!viewOnly) showToast('Управление сценарием перешло в другое место. Теперь только просмотр', 'warning');
    enterViewOnly(editor);
}

function enterViewOnly(editor) {
    viewOnly = true;
    currentEditor = editor || null;
    document.body.classList.add('view-only');
    document.getElementById('sidebarFields').disabled = true;
    document.querySelectorAll('#canvas textarea').forEach(el => el.readOnly = true);
    document.querySelectorAll('#canvas input').forEach(el => el.disabled = true);
    bootstrap.Modal.getInstance(document.getElementById('templatePickerModal'))?.hide();
    bootstrap.Modal.getInstance(document.getElementById('replaceModal'))?.hide();
    renderViewOnlyBar();
}

function renderViewOnlyBar() {
    const showsUnsaved = controlLost && hasUnsavedChanges;
    const text = [];
    if (!currentEditor) {
        text.push('Сейчас сценарий никто не редактирует.');
    } else if (currentEditor.self) {
        text.push('Вы редактируете этот сценарий в другой вкладке или на другом устройстве.');
    } else {
        text.push((controlLost ? 'Управление перешло к: ' : 'Сейчас редактирует: ') + currentEditor.name + '.');
    }
    if (showsUnsaved) text.push('Ваши последние изменения не сохранены.');

    document.getElementById('view-only-text').textContent = text.join(' ');
    document.getElementById('view-only-download').classList.toggle('d-none', !showsUnsaved);
    document.getElementById('view-only-take').textContent =
        !currentEditor ? 'Начать редактирование' : currentEditor.self ? 'Редактировать здесь' : 'Взять управление';
    document.getElementById('view-only-bar').classList.remove('d-none');
}

// Правки, которые не успели сохраниться, пропадут вместе со страницей
function confirmDiscard() {
    return !(controlLost && hasUnsavedChanges) ||
        confirm('Ваши последние изменения не сохранены и пропадут. Чтобы оставить их себе, сначала нажмите «Скачать мою версию». Продолжить?');
}

// Управление берём вместе с последней сохранённой версией, поэтому страница загружается заново
async function takeControl() {
    if (!confirmDiscard()) return;
    if (currentEditor && !currentEditor.self &&
        !confirm(`Сценарий сейчас редактирует: ${currentEditor.name}. Если взять управление, у этого пользователя включится режим просмотра. Продолжить?`)) return;

    const button = document.getElementById('view-only-take');
    button.disabled = true;
    try {
        const data = await editorRequest('take');
        sessionStorage.setItem('editingToken:' + currentScenarioId, data.token);
        reloadEditor();
    } catch (e) {
        button.disabled = false;
        showToast(e.message || 'Не удалось взять управление', 'error');
    }
}

// Перезагрузка с тем же местом на холсте
function reloadEditor() {
    sessionStorage.setItem('editorView:' + currentScenarioId, JSON.stringify({
        scale: currentScale, left: canvasContainer.scrollLeft, top: canvasContainer.scrollTop
    }));
    leavingPage = true;
    location.reload();
}

function downloadMyVersion() {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([JSON.stringify({ blocks: blocksForSave() }, null, 2)], { type: 'application/json' }));
    link.download = `scenario_${currentScenarioId}_my_version.json`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

function initEditorControl() {
    document.getElementById('view-only-take').onclick = takeControl;
    document.getElementById('view-only-refresh').onclick = () => { if (confirmDiscard()) reloadEditor(); };
    document.getElementById('view-only-download').onclick = downloadMyVersion;

    setInterval(pingEditor, EDITOR_PING_INTERVAL);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) pingEditor(); });

    // Вкладку закрывают или перезагружают: освобождаем сценарий сразу. Токен нужен после перезагрузки, если
    // она обгонит этот запрос. Храним его только с этого момента, чтобы он не попал в дубликат вкладки.
    window.addEventListener('pagehide', () => {
        if (!currentEditingToken) return;
        sessionStorage.setItem('editingToken:' + currentScenarioId, currentEditingToken);
        navigator.sendBeacon(EDITOR_URL, editorRequestBody('release', currentEditingToken));
    });
    // «Назад» показывает страницу из памяти браузера, а сценарий уже освобождён
    window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
    window.addEventListener('beforeunload', e => {
        if (controlLost && hasUnsavedChanges && !leavingPage) e.preventDefault();
    });

    // В режиме просмотра блоки не двигаются и связи не тянутся: jsPlumb не видит нажатия.
    // Клики проходят, поэтому блок можно открыть; панорамирование начинается на самом холсте.
    ['mousedown', 'touchstart'].forEach(type => canvas.addEventListener(type, e => {
        if (viewOnly && e.target !== canvas) e.stopPropagation();
    }, true));
}

// Публикация сценария (отправка на сервер для финальной обработки и записи в БД)
function publishScenario() {
    const publishButton = document.getElementById('publish-btn');
    if (!publishButton || publishButton.disabled) return;
    publishButton.disabled = true;
    let resultShownFor = 2000;
    publishButton.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-2"></i>Публикация...`;

    const blocksToPublish = JSON.parse(JSON.stringify(blocks));
    fetch('../../processing/scenarios/public.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_scenario: currentScenarioId,
                blocks: blocksToPublish,
                editingToken: currentEditingToken
            })
        })
        .then(async response => {
            if (response.status === 409) { // управление забрали
                const data = await response.json();
                loseControl(data.editor);
                throw new Error(data.message);
            }
            if (response.status === 401) {
                throw new Error('Перелогиньтесь!');
            }
            if (!response.ok) {
                throw new Error(`Сетевая ошибка: ${response.status} ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            // Log metrics
            console.log('=== PUBLISH STATUS ===');
            console.log('Block count:', data.block_count || 'N/A');
            console.log('Status:', data.status || 'N/A');
            console.log('======================');

            if (data.status === 'success') {
                publishButton.classList.remove('btn-secondary');
                publishButton.classList.add('btn-success');
                publishButton.innerHTML = `<i class="fa-solid fa-check me-2"></i>${data.message}`;
            } else {
                throw new Error(data.message || 'Произошла неизвестная ошибка на сервере');
            }
        })
        .catch(error => {
            console.error('Ошибка публикации:', error.message);
            resultShownFor = 8000; // ошибку нужно успеть прочитать
            publishButton.classList.remove('btn-secondary');
            publishButton.classList.add('btn-danger');
            publishButton.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-2"></i>${error.message}`;
        })
        .finally(() => {
            setTimeout(() => {
                publishButton.disabled = false;
                publishButton.classList.remove('btn-secondary', 'btn-danger');
                publishButton.classList.add('btn-primary');
                publishButton.innerHTML = `<i class="fa-solid fa-paper-plane me-2"></i>Опубликовать`;
            }, resultShownFor);
        });
}

// ====================================
// TOAST NOTIFICATIONS
// ====================================

function showToast(message, type = 'success') {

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
        '<div class="custom-toast-icon">' + icons[type] + '</div>' +
        '<div class="custom-toast-message">' + message + '</div>' +
        '<button class="custom-toast-close" aria-label="Close">×</button>';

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

// ===================================================================
// ИНИЦИАЛИЗАЦИЯ ПРИ ЗАГРУЗКЕ СТРАНИЦЫ
// ===================================================================
let canvas;
let canvasContainer;
let jsp;

/**
 * Скрывает линии, точки и подписи за пределами экрана (с запасом), чтобы браузер
 * рисовал только видимую часть холста. Блоки не скрываем: иначе их не найти по Ctrl+F.
 */
function initOffscreenCulling() {
    const visibility = new IntersectionObserver(entries => {
        entries.forEach(({ target, isIntersecting }) => {
            target.toggleAttribute('data-offscreen', !isIntersecting);
        });
    }, { root: canvasContainer, rootMargin: '600px' });

    // Все элементы холста — прямые дети #canvas
    const isCullable = node => node instanceof Element && !node.classList.contains('block');
    new MutationObserver(mutations => {
        mutations.forEach(m => {
            m.removedNodes.forEach(node => { if (isCullable(node)) visibility.unobserve(node); });
            m.addedNodes.forEach(node => { if (isCullable(node)) visibility.observe(node); });
        });
    }).observe(canvas, { childList: true });
}

document.addEventListener("DOMContentLoaded", () => {
    // --- Инициализация jsPlumb (без изменений) ---
    canvas = document.getElementById('canvas');
    canvasContainer = document.getElementById('canvasContainer');
    jsp = jsPlumb.getInstance({
        Connector: ["StateMachine", {
            cornerRadius: 10,
            margin: 5,
            proximityLimit: 80
        }],
        Endpoint: ["Dot", {
            radius: 9
        }],
        EndpointStyle: {
            fill: "#0d6efd",
            stroke: "#ffffff",
            strokeWidth: 3
        },
        EndpointHoverStyle: {
            fill: "#0b5ed7"
        },
        PaintStyle: {
            stroke: "#adb5bd",
            strokeWidth: 2,
            outlineWidth: 10,
            outlineStroke: "transparent"
        },
        HoverPaintStyle: {
            stroke: "#0d6efd",
            strokeWidth: 3,
            outlineWidth: 10,
            outlineStroke: "transparent"
        },
        Container: "canvas"
    });
    window.jsp = jsp;
    initOffscreenCulling();
    renderEmojiPanel();

    // =================================================================================
    // СОЗДАЕМ РЕДАКТОР. ПЕРЕКЛЮЧАТЕЛЬ УДАЛЁН.
    // =================================================================================
    const routerEditorHtml = `
    <div id="routerEditorGroup" class="d-none">
        <h6></h6> <!-- Заголовок -->
        <small class="form-text text-muted mb-2 d-block"></small> <!-- Подсказка -->
        <div id="editBlockConditions" class="mb-3"></div>
        <button class="btn btn-sm btn-success" id="addSidebarCondition">+ Добавить условие</button>
    </div>
`;
    document.getElementById('routerEditorPlaceholder').innerHTML = routerEditorHtml;

    // Порядок условий роутера/триггера меняется перетаскиванием. AND-группа двигается целиком.
    Sortable.create(document.getElementById('editBlockConditions'), {
        draggable: '.condition-drag-item',
        handle: '.condition-drag-handle',
        animation: 150,
        onChoose: () => { isDraggingCondition = true; },
        onUnchoose: () => { isDraggingCondition = false; },
        onEnd: applyConditionOrder
    });

    // =================================================================================
    // ПРИВЯЗЫВАЕМ ОБРАБОТЧИК К КНОПКЕ
    // =================================================================================
    document.getElementById('addSidebarCondition').onclick = function() {
        if (currentEditingBlockId === null) return;
        const currentBlock = blocks.find(b => b.id == currentEditingBlockId);
        if (!currentBlock || currentBlock.type !== 'router') return;

        currentBlock.conditions.push({
            uuid: 'cond_' + Date.now() + Math.random(),
            variable: '',
            target: null
        });
        renderSidebarRouter();
        updateBlockOutputs(document.getElementById(String(currentBlock.id)), currentBlock);
        saveAllBlocks();
    };

    // ====================================
    // CONTEXT MENU SETUP
    // ====================================
    const contextMenu = document.getElementById('canvas-context-menu');
    const blockContextMenu = document.getElementById('block-context-menu');
    let lastRightClickCoords = {
        x: 0,
        y: 0
    };

    // Canvas right-click handler
    canvasContainer.addEventListener('contextmenu', (e) => {
        if (e.target.id !== 'canvas') return;

        e.preventDefault();
        if (viewOnly || isPanning || isBoxSelecting || wasPanning) return;

        const rect = canvasContainer.getBoundingClientRect();
        const clickX = e.clientX;
        const clickY = e.clientY;
        contextMenu.style.left = `${clickX}px`;
        contextMenu.style.top = `${clickY}px`;
        contextMenu.style.display = 'block';
        const canvasX = (clickX - rect.left + canvasContainer.scrollLeft) / currentScale;
        const canvasY = (clickY - rect.top + canvasContainer.scrollTop) / currentScale;
        lastRightClickCoords.x = Math.round(canvasX / gridSize) * gridSize;
        lastRightClickCoords.y = Math.round(canvasY / gridSize) * gridSize;
    });

    // Global click to close menus
    window.addEventListener('click', () => {
        if (contextMenu.style.display === 'block') contextMenu.style.display = 'none';
        if (blockContextMenu && blockContextMenu.style.display === 'block') {
            blockContextMenu.style.display = 'none';
        }
    });

    // Canvas context menu click handler
    contextMenu.addEventListener('click', async (e) => {
        e.preventDefault();
        const targetItem = e.target.closest('.dropdown-item');
        if (!targetItem) return;

        const action = targetItem.dataset.action;
        const blockType = targetItem.dataset.type;
        const {
            x,
            y
        } = lastRightClickCoords;

        if (action === 'paste') {
            await pasteBlocks(x, y);
        } else if (action === 'paste-template') {
            openTemplatePicker(x, y);
        } else {
            switch (blockType) {
                case 'scenario':
                    addBlock(x, y);
                    break;
                case 'module':
                    addModuleBlock(x, y);
                    break;
                case 'router':
                    addRouterBlock(x, y);
                    break;
                case 'trigger':
                    addTriggerBlock(x, y);
                    break;
                case 'comment':
                    addCommentBlock(x, y);
                    break;
            }
        }
    });

    // Block context menu click handler
    blockContextMenu.addEventListener('click', async (e) => {
        e.preventDefault();
        const targetItem = e.target.closest('.dropdown-item');
        if (!targetItem) return;

        const action = targetItem.dataset.action;

        switch (action) {
            case 'copy':
                await copyBlocks();
                break;
            case 'duplicate':
                await duplicateBlocks();
                break;
            case 'delete':
                deleteSelectedBlocks();
                break;
        }

        blockContextMenu.style.display = 'none';
    });

    const urlParams = new URLSearchParams(window.location.search);
    const scenarioIdFromUrl = urlParams.get('id_scenario');
    if (!scenarioIdFromUrl) {
        alert("Ошибка: ID сценария не найден в URL. Невозможно загрузить данные.");
        return;
    }
    currentScenarioId = scenarioIdFromUrl;

    // Токен этой же вкладки до перезагрузки (см. initEditorControl): сами себе не мешаем
    const tokenKey = 'editingToken:' + currentScenarioId;
    const ownToken = sessionStorage.getItem(tokenKey) || '';
    sessionStorage.removeItem(tokenKey);

    fetch(`../../processing/scenarios/load.php?id_scenario=${currentScenarioId}`, {
            method: 'POST',
            body: new URLSearchParams({ own_token: ownToken })
        })
        .then(response => {
            if (!response.ok) throw new Error(`Ошибка сети: ${response.statusText}`);
            return response.json();
        })
        .then(data => {
            currentEditingToken = data.editingToken || null;
            currentBotId = data.id_bot || null;
            viewOnly = !currentEditingToken; // до отрисовки: она сама вызывает автосохранение

            blocks = data.blocks || [];
            const numericIds = [];

            // Prepare data, render, and track variables
            blocks.forEach(block => {
                // Initialize missing data
                if (!block.actions) block.actions = [];
                if (block.buttons) {
                    block.buttons.flat().forEach(btn => {
                        if (!btn.uuid) btn.uuid = 'btn_' + Date.now() + Math.random();
                    });
                }

                // Collect numeric IDs
                const numericId = parseInt(block.id, 10);
                if (!isNaN(numericId)) {
                    numericIds.push(numericId);
                }

                // Render block to DOM
                addBlockToDOM(block);

                // Track variables from setVariables actions (FLAT!)
                if (block.actions) {
                    block.actions.forEach(action => {
                        if (action.function === 'setVariables' && action.params.variables) {
                            Object.keys(action.params.variables).forEach(key => {
                                // Parse "tag:variable" or "variable" syntax
                                const varName = key.includes(':') ? key.split(':', 2)[1] : key;
                                const trimmedName = varName.trim();
                                if (trimmedName.includes('{')) return; // dynamic key, name unknown until runtime
                                const varKey = '{' + trimmedName + '}';

                                // Add or increment count (FLAT!)
                                if (!allVariables[varKey]) {
                                    allVariables[varKey] = {
                                        label: trimmedName,
                                        type: 'string',
                                        count: 1,
                                        group: 'Переменные из действий'
                                    };
                                } else {
                                    allVariables[varKey].count++;
                                }
                            });
                        }
                    });
                }
            });

            blockCount = numericIds.length > 0 ? Math.max(0, ...numericIds) : 0;

            populateTextEditorVariables();
            document.getElementById('insertVariableButton').addEventListener('click', () => insertVariableIntoText('insertVariableSelect'));
            document.getElementById('insertAggVariableButton').addEventListener('click', () => insertVariableIntoText('insertAggVariableSelect'));

            if (viewOnly) enterViewOnly(data.editor);
            initEditorControl();

            const viewKey = 'editorView:' + currentScenarioId;
            const savedView = JSON.parse(sessionStorage.getItem(viewKey) || 'null');
            sessionStorage.removeItem(viewKey);
            if (savedView) {
                setZoom(savedView.scale);
                canvasContainer.scrollLeft = savedView.left;
                canvasContainer.scrollTop = savedView.top;
            }
        })
        .catch(error => {
            console.error('Не удалось загрузить данные сценария:', error);
            alert('Произошла критическая ошибка при загрузке сценария. Проверьте консоль для деталей.');
        });

    jsp.bind("connection", info => {
        const sourceBlockEl = info.source.closest('.block');
        if (!sourceBlockEl) return;
        const sourceBlockData = blocks.find(b => b.id == sourceBlockEl.id);
        if (!sourceBlockData) return;

        setPortTarget(sourceBlockData, info.sourceId, info.target.id);
        saveAllBlocks();
    });

    jsp.bind("dblclick", conn => {
        if (viewOnly) return;
        const sourceBlockEl = conn.source.closest('.block');
        if (!sourceBlockEl) return;
        const sourceBlockData = blocks.find(b => b.id == sourceBlockEl.id);
        if (!sourceBlockData) return;

        setPortTarget(sourceBlockData, conn.sourceId, null);
        jsp.deleteConnection(conn);
        saveAllBlocks();
    });

    function setZoom(scale) {
        scale = Math.max(0.2, Math.min(scale, 2.0));
        currentScale = scale;
        canvas.style.transform = `scale(${currentScale})`;
        window.jsp.setZoom(currentScale);
    }
    document.getElementById('zoom-in-btn').onclick = () => setZoom(currentScale + 0.1);
    document.getElementById('zoom-out-btn').onclick = () => setZoom(currentScale - 0.1);
    document.getElementById('zoom-reset-btn').onclick = () => setZoom(1.0);

    // ====================================
    // CANVAS INTERACTION (PAN + BOX SELECT)
    // ====================================
    canvasContainer.addEventListener('mousedown', (e) => {
        if (e.target.id === 'canvas' || e.target.id === 'canvasContainer') {

            // LEFT BUTTON (0) = Box Selection
            if (e.button === 0) {
                // Clear previous selection unless Ctrl/Cmd is pressed
                if (!e.ctrlKey && !e.metaKey) {
                    clearSelection();
                }

                isBoxSelecting = true;
                const rect = canvasContainer.getBoundingClientRect();

                boxSelectStartX = e.clientX - rect.left + canvasContainer.scrollLeft;
                boxSelectStartY = e.clientY - rect.top + canvasContainer.scrollTop;

                const selectionBox = document.getElementById('selection-box');
                selectionBox.style.left = boxSelectStartX + 'px';
                selectionBox.style.top = boxSelectStartY + 'px';
                selectionBox.style.width = '0px';
                selectionBox.style.height = '0px';
                selectionBox.style.display = 'block';

                e.preventDefault();
            }

            // MIDDLE BUTTON (1) or RIGHT BUTTON (2) = Panning
            if (e.button === 1 || e.button === 2) {
                clearSelection(); // Clear selections when starting to pan
                isPanning = true;
                wasPanning = false; // Reset the flag when starting new pan
                totalPanDistance = 0; // Reset distance tracker
                canvasContainer.style.cursor = 'grabbing';
                lastMouseX = e.clientX;
                lastMouseY = e.clientY;
                e.preventDefault();
            }
        }
    });

    canvasContainer.addEventListener('mousemove', (e) => {
        if (isBoxSelecting) {
            const rect = canvasContainer.getBoundingClientRect();
            const currentX = e.clientX - rect.left + canvasContainer.scrollLeft;
            const currentY = e.clientY - rect.top + canvasContainer.scrollTop;

            const selectionBox = document.getElementById('selection-box');
            const width = currentX - boxSelectStartX;
            const height = currentY - boxSelectStartY;

            // Handle negative dimensions (dragging left/up)
            if (width < 0) {
                selectionBox.style.left = (boxSelectStartX + width) + 'px';
                selectionBox.style.width = Math.abs(width) + 'px';
            } else {
                selectionBox.style.left = boxSelectStartX + 'px';
                selectionBox.style.width = width + 'px';
            }

            if (height < 0) {
                selectionBox.style.top = (boxSelectStartY + height) + 'px';
                selectionBox.style.height = Math.abs(height) + 'px';
            } else {
                selectionBox.style.top = boxSelectStartY + 'px';
                selectionBox.style.height = height + 'px';
            }

            e.preventDefault();
        } else if (isPanning) {
            const dx = e.clientX - lastMouseX;
            const dy = e.clientY - lastMouseY;
            canvasContainer.scrollLeft -= dx;
            canvasContainer.scrollTop -= dy;
            lastMouseX = e.clientX;
            lastMouseY = e.clientY;

            // Accumulate total distance moved
            totalPanDistance += Math.abs(dx) + Math.abs(dy);
            // Only set wasPanning if we've moved more than 5 pixels total
            if (totalPanDistance > 5) {
                wasPanning = true;
            }
        }
    });

    canvasContainer.addEventListener('mouseup', () => {
        if (isBoxSelecting) {
            // Calculate selection box bounds (accounting for zoom)
            const selectionBox = document.getElementById('selection-box');
            const boxRect = {
                left: parseInt(selectionBox.style.left) / currentScale,
                top: parseInt(selectionBox.style.top) / currentScale,
                right: (parseInt(selectionBox.style.left) + parseInt(selectionBox.style.width)) / currentScale,
                bottom: (parseInt(selectionBox.style.top) + parseInt(selectionBox.style.height)) / currentScale
            };

            // Check which blocks intersect with selection box
            blocks.forEach(block => {
                const blockEl = document.getElementById(String(block.id));
                if (!blockEl) return;

                const blockRect = {
                    left: block.x,
                    top: block.y,
                    right: block.x + blockEl.offsetWidth,
                    bottom: block.y + blockEl.offsetHeight
                };

                // Check if rectangles intersect
                if (!(blockRect.right < boxRect.left ||
                        blockRect.left > boxRect.right ||
                        blockRect.bottom < boxRect.top ||
                        blockRect.top > boxRect.bottom)) {
                    selectBlock(block.id);
                }
            });

            selectionBox.style.display = 'none';
            isBoxSelecting = false;
        }

        if (isPanning) {
            isPanning = false;
            canvasContainer.style.cursor = 'grab';
            // Clear the flag after a short delay to allow context menu to check it
            setTimeout(() => {
                wasPanning = false;
            }, 100);
        }
    });

    canvasContainer.addEventListener('mouseleave', () => {
        if (isBoxSelecting) {
            document.getElementById('selection-box').style.display = 'none';
            isBoxSelecting = false;
        }
        if (isPanning) {
            isPanning = false;
            wasPanning = false; // Clear the flag if mouse leaves
            canvasContainer.style.cursor = 'grab';
        }
    });

    
    // Track last focused text field — needed because clicking insert button
    // steals focus, so we can't use document.activeElement at insert time.
    document.addEventListener('focusin', (e) => {
        if (e.target.matches('textarea, input[type="text"], input:not([type])') &&
            e.target.id !== 'replaceJson' &&
            e.target.id !== 'insertVariableSelect' &&
            e.target.id !== 'insertAggVariableSelect') {
            lastFocusedTextField = e.target;
        }
    });

    // ====================================
    // KEYBOARD SHORTCUTS
    // ====================================
    document.addEventListener('keydown', async (e) => {
        // Only trigger if canvas container is focused or no input is focused
        const activeElement = document.activeElement;
        const isInputFocused = activeElement.tagName === 'INPUT' ||
            activeElement.tagName === 'TEXTAREA' ||
            activeElement.isContentEditable;

        // При открытом окне «Заменить» Ctrl+V и Delete не должны менять холст под ним
        if (isInputFocused || document.querySelector('#replaceModal.show')) return;

        // Ctrl+C / Cmd+C - Copy
        if ((e.ctrlKey || e.metaKey) && e.key === 'c' && selectedBlocks.size > 0) {
            e.preventDefault();
            await copyBlocks();
        }

        if (viewOnly) return; // дальше только то, что меняет сценарий

        // Ctrl+V / Cmd+V - Paste at center of viewport
        if ((e.ctrlKey || e.metaKey) && e.key === 'v') {
            e.preventDefault();
            const rect = canvasContainer.getBoundingClientRect();
            const centerX = (canvasContainer.scrollLeft + rect.width / 2) / currentScale;
            const centerY = (canvasContainer.scrollTop + rect.height / 2) / currentScale;
            await pasteBlocks(
                Math.round(centerX / gridSize) * gridSize,
                Math.round(centerY / gridSize) * gridSize
            );
        }

        // Delete key - Delete selected blocks
        if (e.key === 'Delete' && selectedBlocks.size > 0) {
            e.preventDefault();
            deleteSelectedBlocks();
        }

        // Ctrl+D / Cmd+D - Duplicate
        if ((e.ctrlKey || e.metaKey) && e.key === 'd' && selectedBlocks.size > 0) {
            e.preventDefault();
            await duplicateBlocks();
        }
    });

    // PUBLISH BUTTON
    document.getElementById('publish-btn').onclick = publishScenario;

    // ACTION STACK BUTTON
    document.getElementById('addActionStackButton').addEventListener('click', function() {
        if (currentEditingBlockId === null) return;
        const blockIndex = blocks.findIndex(b => b.id == currentEditingBlockId);
        if (blockIndex === -1) return;
        if (!Array.isArray(blocks[blockIndex].actions)) {
            blocks[blockIndex].actions = [];
        }
        const select = document.getElementById('selectNewAction');
        const selectedOption = select.options[select.selectedIndex];
        if (!selectedOption || !selectedOption.value) return;
        const newAction = {
            hook: selectedOption.dataset.hook,
            function: selectedOption.value,
            params: {}
        };
        blocks[blockIndex].actions.push(newAction);
        renderActionStack();
        const blockData = blocks[blockIndex];
        const blockEl = document.getElementById(String(blockData.id));
        if (blockEl) updateBlockOutputs(blockEl, blockData);
        saveAllBlocks();
        select.selectedIndex = 0;
    });


});

/**
 * Select a block
 */
function selectBlock(blockId) {
    selectedBlocks.add(blockId);
    const blockEl = document.getElementById(String(blockId));
    if (blockEl) {
        blockEl.classList.add('selected');
    }
}

/**
 * Deselect a block
 */
function deselectBlock(blockId) {
    selectedBlocks.delete(blockId);
    const blockEl = document.getElementById(String(blockId));
    if (blockEl) {
        blockEl.classList.remove('selected');
    }
}

/**
 * Clear all selections
 */
function clearSelection() {
    selectedBlocks.forEach(blockId => {
        const blockEl = document.getElementById(String(blockId));
        if (blockEl) {
            blockEl.classList.remove('selected');
        }
    });
    selectedBlocks.clear();
}

/**
 * Toggle block selection (for Ctrl+Click)
 */
function toggleBlockSelection(blockId) {
    if (selectedBlocks.has(blockId)) {
        deselectBlock(blockId);
    } else {
        selectBlock(blockId);
    }
}

// --- ЕДИНЫЙ ОБРАБОТЧИК для всех КЛИКОВ внутри списка действий ---
document.getElementById('actionStackList').addEventListener('click', function(e) {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;

    // Сначала определим, на какую карточку действия кликнули
    const card = e.target.closest('.action-card');
    if (!card) return; // Если клик был не внутри карточки, ничего не делаем

    const actionIndex = parseInt(card.dataset.actionIndex, 10);
    const action = blockData.actions[actionIndex];
    if (!action) return;

    let needsRender = false; // Флаг, который покажет, нужно ли перерисовывать стек

    // --- Логика для кнопок управления карточкой (удалить, вверх, вниз) ---
    if (e.target.classList.contains('remove-action-btn')) {
        // If it's a setVariables action, decrement variable counts
        if (action.function === 'setVariables' && action.params.variables) {
            Object.keys(action.params.variables).forEach(key => {
                const varName = key.includes(':') ? key.split(':', 2)[1] : key;
                const trimmedName = varName.trim();
                if (trimmedName.includes('{')) return;
                const varKey = '{' + trimmedName + '}';

                if (allVariables[varKey]) {
                    allVariables[varKey].count--;
                    if (allVariables[varKey].count <= 0) {
                        delete allVariables[varKey];
                    }
                }
            });
        }

        blockData.actions.splice(actionIndex, 1);
        needsRender = true;
    } else if (e.target.classList.contains('move-up-btn') && actionIndex > 0) {
        // Меняем местами текущий элемент с предыдущим
        [blockData.actions[actionIndex], blockData.actions[actionIndex - 1]] = [blockData.actions[actionIndex - 1], blockData.actions[actionIndex]];
        needsRender = true;
    } else if (e.target.classList.contains('move-down-btn') && actionIndex < blockData.actions.length - 1) {
        // Меняем местами текущий элемент со следующим
        [blockData.actions[actionIndex], blockData.actions[actionIndex + 1]] = [blockData.actions[actionIndex + 1], blockData.actions[actionIndex]];
        needsRender = true;
    }

    // --- Логика для кнопок внутри редактора вердиктов ---
    else if (e.target.classList.contains('add-verdict-btn')) {
        if (!action.params.verdicts) action.params.verdicts = [];
        action.params.verdicts.push({
            from: 0,
            text: 'Новый вердикт'
        });
        needsRender = true;
    } else {
        const verdictRow = e.target.closest('[data-verdict-index]');
        if (e.target.classList.contains('delete-verdict-btn') && verdictRow) {
            const verdictIndex = parseInt(verdictRow.dataset.verdictIndex, 10);
            action.params.verdicts.splice(verdictIndex, 1);
            needsRender = true;
        }
    }

    // Если структура изменилась (было удаление, добавление или перемещение),
    // перерисовываем стек и сохраняем.
    if (needsRender) {
        renderActionStack();
        saveAllBlocks();
    }
});

// --- ЕДИНЫЙ ОБРАБОТЧИК для всех ИЗМЕНЕНИЙ в ПАРАМЕТРАХ ---

// Создаем одну функцию, чтобы не дублировать код
function handleActionParamChange(event) {
    // Проверяем, что мы в режиме редактирования
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;

    // Находим карточку действия, в которой произошло изменение
    const card = event.target.closest('.action-card');
    if (!card) return;

    const actionIndex = parseInt(card.dataset.actionIndex, 10);
    const action = blockData.actions[actionIndex];
    if (!action) return;

    // --- ГЛАВНАЯ ЛОГИКА ---

    // 1. Если изменилось поле с параметром (input, textarea или select)
    if (event.target.dataset.paramName) {
        ensureObjectField(action, 'params');

        const paramName = event.target.dataset.paramName;

        // Handle checkbox specifically
        if (event.target.type === 'checkbox') {
            action.params[paramName] = event.target.checked;

            // Toggle AI prompt visibility for ai_assess_flag checkbox
            if (paramName === 'ai_assess_flag') {
                const promptContainer = card.querySelector('.ai-prompt-container');
                if (promptContainer) {
                    promptContainer.style.display = event.target.checked ? 'block' : 'none';
                }
            }

            // Toggle Google Sheets settings visibility for save_to_sheets checkbox
            if (paramName === 'save_to_sheets') {
                const sheetsContainer = card.querySelector('.sheets-settings-container');
                if (sheetsContainer) {
                    sheetsContainer.style.display = event.target.checked ? 'block' : 'none';
                }
            }
        } else if (paramName === 'schedule_id') {
            // ВАЖНО: для schedule_id мы хотим сохранить число, а не строку
            action.params[paramName] = parseInt(event.target.value, 10) || null;
        } else {
            // Handle everything else as string
            action.params[paramName] = event.target.value;
        }
    }

    // 2. Если изменилось поле в редакторе вердиктов (ваш старый код)
    const verdictRow = event.target.closest('[data-verdict-index]');
    if (verdictRow) {
        const verdictIndex = parseInt(verdictRow.dataset.verdictIndex, 10);
        if (action.params.verdicts && action.params.verdicts[verdictIndex]) {
            const verdict = action.params.verdicts[verdictIndex];
            if (event.target.classList.contains('verdict-score-from')) {
                verdict.from = event.target.value;
            }
            if (event.target.classList.contains('verdict-text')) {
                verdict.text = event.target.value;
            }
        }
    }

    // После любого изменения "тихо" сохраняем весь сценарий
    saveAllBlocks();
}

// Привязываем нашу единую функцию к обоим событиям
const actionStackList = document.getElementById('actionStackList');
actionStackList.addEventListener('input', handleActionParamChange);
actionStackList.addEventListener('change', handleActionParamChange);

// ===================================================================
// БЛОК 4: ФУНКЦИИ-РЕНДЕРЕРЫ (ОТРИСОВКА ЭЛЕМЕНТОВ)
// ===================================================================

/**
 * Создает и добавляет на холст DOM-элемент для любого типа блока.
 * С единой логикой для кнопок удаления и открытия сайдбара.
 */
function addBlockToDOM(blockData) {
    // Проверка, что блок не существует и данные корректны
    if (!blockData || document.getElementById(String(blockData.id))) return;

    const blockEl = document.createElement('div');
    blockEl.className = 'block';
    blockEl.id = String(blockData.id);
    blockEl.style.left = blockData.x + 'px';
    blockEl.style.top = blockData.y + 'px';

    if (blockData.colorMark === 'red') {
        blockEl.classList.add('marked-red');
    } else if (blockData.colorMark === 'green') {
        blockEl.classList.add('marked-green');
    } else if (blockData.colorMark === 'blue') {
        blockEl.classList.add('marked-blue');
    }

    // Добавляем специальный класс для стартового блока
    if (blockData.id === 'start') {
        blockEl.classList.add('start-block');
    }

    let innerHTML = '';
    const deleteButtonHtml = blockData.id !== 'start' ?
        `<button class="delete-block-btn" title="Удалить блок"><i class="fa-solid fa-times"></i></button>` :
        '';

    switch (blockData.type) {

        case 'trigger':
            blockEl.classList.add('trigger-block');
            innerHTML = `
            <div class="block-inner-container"> 
                <div class="block-id">
                        ID: ${blockData.id}
                    ${deleteButtonHtml}
                </div>
                <div class="trigger-content">
                    <div class="trigger-icon"><i class="fa-solid fa-bell fa-2x"></i></div>
                    <div class="trigger-title">Триггер</div>
                </div>
                <div class="router-ports-container"></div> 
            </div>
        `;
            break;

        case 'router':
            blockEl.classList.add('router-block');
            innerHTML = `
            <div class="block-inner-container"> 
                <div class="block-id">
                        ID: ${blockData.id}
                    ${deleteButtonHtml}
                </div>
                <div class="router-content">
                    <div class="router-icon"><i class="fa-solid fa-sitemap fa-2x"></i></div>
                    <div class="router-title">Роутер</div>
                </div>
                <div class="router-ports-container"></div> 
            </div>
        `;
            break;

        case 'module':
            blockEl.classList.add('module-block');
            const moduleTypeName = availableModules[blockData.moduleType]?.name || 'Неизвестный тип';
            const moduleInstanceName = availableModules[blockData.moduleType]?.items[blockData.moduleId] || 'Не выбран';
            const moduleBlockName = blockData.params?.name || '';
            innerHTML = `
            ${deleteButtonHtml}
            <div class="block-id">ID: ${blockData.id}</div>
            <div class="module-content">
                <div class="module-icon"><i class="fa-solid fa-puzzle-piece"></i></div>
                <div class="module-type">${moduleTypeName}</div>
                <div class="module-name">${moduleInstanceName}</div>
                ${moduleBlockName ? `<div class="module-block-name">${escapeHtml(moduleBlockName)}</div>` : ''}
            </div>
            <div class="router-ports-container"></div>
        `;
            break;

        case 'comment':
            blockEl.classList.add('comment-block');
            innerHTML = `${deleteButtonHtml}<textarea class="comment-textarea" placeholder="Заметка...">${blockData.text || ''}</textarea>`;
            break;

        default: // 'scenario'
            innerHTML = `
            ${deleteButtonHtml}
            <div class="block-id">ID: ${blockData.id}</div>
            <textarea>${blockData.text || ''}</textarea>
            <div class="buttons-container"></div>
        `;
            break;
    }

    // Устанавливаем содержимое и добавляем блок на холст
    blockEl.innerHTML = innerHTML;
    document.getElementById('canvas').appendChild(blockEl);

    // --- ОБЩАЯ ЛОГИКА ДЛЯ ВСЕХ БЛОКОВ ---

    jsp.draggable(blockEl, {
        start: (e) => {
            // Store initial positions of all selected blocks
            if (selectedBlocks.has(blockData.id)) {
                // If dragging a selected block, prepare to move all selected blocks
                selectedBlocks.forEach(selectedId => {
                    const selectedBlock = blocks.find(b => b.id == selectedId);
                    if (selectedBlock) {
                        // Store original position for calculating delta
                        selectedBlock._dragStartX = selectedBlock.x;
                        selectedBlock._dragStartY = selectedBlock.y;
                    }
                });
            }
        },
        drag: (e) => {
            // Only do group dragging if this block is selected
            if (selectedBlocks.has(blockData.id) && selectedBlocks.size > 1) {
                // Calculate how much the current block has moved
                const currentX = e.pos[0];
                const currentY = e.pos[1];
                const deltaX = currentX - (blockData._dragStartX || blockData.x);
                const deltaY = currentY - (blockData._dragStartY || blockData.y);

                // Move all other selected blocks by the same delta
                selectedBlocks.forEach(selectedId => {
                    if (selectedId === blockData.id) return; // Skip the block being dragged

                    const selectedBlock = blocks.find(b => b.id == selectedId);
                    const selectedBlockEl = document.getElementById(String(selectedId));

                    if (selectedBlock && selectedBlockEl) {
                        const newX = (selectedBlock._dragStartX || selectedBlock.x) + deltaX;
                        const newY = (selectedBlock._dragStartY || selectedBlock.y) + deltaY;

                        selectedBlockEl.style.left = newX + 'px';
                        selectedBlockEl.style.top = newY + 'px';

                        // Update jsPlumb connections for this block
                        jsp.revalidate(selectedBlockEl);
                    }
                });
            }
        },
        stop: (e) => {
            const snappedX = Math.round(e.pos[0] / gridSize) * gridSize;
            const snappedY = Math.round(e.pos[1] / gridSize) * gridSize;
            blockEl.style.left = snappedX + 'px';
            blockEl.style.top = snappedY + 'px';
            blockData.x = snappedX;
            blockData.y = snappedY;

            // If this was a group drag, update all selected blocks
            if (selectedBlocks.has(blockData.id) && selectedBlocks.size > 1) {
                const deltaX = snappedX - (blockData._dragStartX || blockData.x);
                const deltaY = snappedY - (blockData._dragStartY || blockData.y);

                selectedBlocks.forEach(selectedId => {
                    if (selectedId === blockData.id) return; // Skip current block

                    const selectedBlock = blocks.find(b => b.id == selectedId);
                    const selectedBlockEl = document.getElementById(String(selectedId));

                    if (selectedBlock && selectedBlockEl) {
                        const finalX = Math.round(((selectedBlock._dragStartX || selectedBlock.x) + deltaX) / gridSize) * gridSize;
                        const finalY = Math.round(((selectedBlock._dragStartY || selectedBlock.y) + deltaY) / gridSize) * gridSize;

                        selectedBlockEl.style.left = finalX + 'px';
                        selectedBlockEl.style.top = finalY + 'px';
                        selectedBlock.x = finalX;
                        selectedBlock.y = finalY;

                        jsp.revalidate(selectedBlockEl);

                        // Clean up temporary drag start positions
                        delete selectedBlock._dragStartX;
                        delete selectedBlock._dragStartY;
                    }
                });
            }

            // Clean up drag start position for the dragged block
            delete blockData._dragStartX;
            delete blockData._dragStartY;

            jsp.revalidate(blockEl);
            saveAllBlocks();
        }
    });

    if (blockData.type !== 'comment') {
        jsp.makeTarget(blockEl, {
            anchor: "Left",
            dropOptions: {
                hoverClass: 'dragHover'
            }
        });
    }

    const deleteBlockBtn = blockEl.querySelector('.delete-block-btn');
    if (deleteBlockBtn) {
        deleteBlockBtn.onmousedown = (e) => e.stopPropagation();
        deleteBlockBtn.onclick = (e) => {
            e.stopPropagation();
            if (confirm(`Вы уверены, что хотите удалить блок ID: ${blockData.id}?`)) {
                deleteBlock(blockData.id);
            }
        };
    }

    // Привязка открытия сайдбара
    const textarea = blockEl.querySelector('textarea');
    if (textarea) {
        if (blockData.type === 'comment') {
            // inline editing — stop propagation to prevent color cycle on click
            textarea.addEventListener('mousedown', e => e.stopPropagation());
            textarea.addEventListener('click', e => e.stopPropagation());
            const autoResize = () => { textarea.style.height = 'auto'; textarea.style.height = textarea.scrollHeight + 'px'; };
            textarea.addEventListener('input', () => { blockData.text = textarea.value; autoResize(); saveAllBlocks(); });
            setTimeout(autoResize, 0);
        } else {
            textarea.addEventListener('click', function() { openSidebar(blockData.id); });
        }
    }

    const moduleContent = blockEl.querySelector('.module-content, .router-content, .trigger-content');
    if (moduleContent) {
        moduleContent.addEventListener('click', function(e) {
            const isInteractive = e.target.closest('.delete-block-btn, .router-port-handle');
            if (!isInteractive) {
                openSidebar(blockData.id);
            }
        });
    }

    // Вызываем функцию, которая отрисует все выходные порты для этого блока
    updateBlockOutputs(blockEl, blockData);

    blockEl.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        e.stopPropagation();

        // Don't show menu if we just finished panning
        if (wasPanning) return;

        // If right-clicking a non-selected block, select only that block
        if (!selectedBlocks.has(blockData.id)) {
            clearSelection();
            selectBlock(blockData.id);
        }

        blockContextMenuTarget = blockData.id;

        const blockContextMenu = document.getElementById('block-context-menu');
        blockContextMenu.style.left = `${e.clientX}px`;
        blockContextMenu.style.top = `${e.clientY}px`;
        blockContextMenu.style.display = 'block';

        // Hide canvas context menu if open
        document.getElementById('canvas-context-menu').style.display = 'none';
    });

    // Add color marking toggle on block click (with drag detection)
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    blockEl.addEventListener('mousedown', function(e) {
        isDragging = false;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
    });

    blockEl.addEventListener('mousemove', function(e) {
        const deltaX = Math.abs(e.clientX - dragStartX);
        const deltaY = Math.abs(e.clientY - dragStartY);

        // If mouse moved more than 5 pixels, it's a drag
        if (deltaX > 5 || deltaY > 5) {
            isDragging = true;
        }
    });

    blockEl.addEventListener('mouseup', function(e) {
        // Only toggle color if it was a click (not a drag) and left button
        if (!isDragging && e.button === 0) {
            // Check if Ctrl/Cmd key is pressed for multi-select
            if (e.ctrlKey || e.metaKey) {
                toggleBlockSelection(blockData.id);
                return;
            }
            if (viewOnly) return;

            // Don't trigger if clicking interactive elements OR elements that open sidebar
            if (e.target.closest('.delete-block-btn, .router-port-handle, textarea, .bot-button, input, select, button, .module-content, .router-content, .trigger-content')) {
                return;
            }

            // Cycle through states: none -> red -> green -> none
            if (!blockData.colorMark || blockData.colorMark === 'none') {
                blockData.colorMark = 'red';
                blockEl.classList.remove('marked-green', 'marked-blue');
                blockEl.classList.add('marked-red');
            } else if (blockData.colorMark === 'red') {
                blockData.colorMark = 'green';
                blockEl.classList.remove('marked-red', 'marked-blue');
                blockEl.classList.add('marked-green');
            } else if (blockData.colorMark === 'green') {
                blockData.colorMark = 'blue';
                blockEl.classList.remove('marked-red', 'marked-green');
                blockEl.classList.add('marked-blue');
            } else {
                blockData.colorMark = 'none';
                blockEl.classList.remove('marked-red', 'marked-green', 'marked-blue');
            }

            saveAllBlocks();
        }

        // Reset drag detection
        isDragging = false;
    });
}

document.getElementById('editBlockText').oninput = function() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    const blockEl = document.getElementById(String(currentEditingBlockId));
    if (blockData && blockEl) {
        blockData.text = this.value;
        blockEl.querySelector('textarea').value = this.value;
        saveAllBlocks();
    }
};

// Handler for tags field
document.getElementById('editBlockTags').oninput = function() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (blockData) {
        // Store as comma-separated string (transformation to array happens in saveAllBlocks)
        blockData.block_tags = this.value;
        saveAllBlocks();
    }
};

/**
 * Добавляет обычный блок.
 * @param {number} [x] - Координата X. Если не указана, используется значение по умолчанию.
 * @param {number} [y] - Координата Y. Если не указана, используется значение по умолчанию.
 */
function addBlock(x, y) {
    let newId;
    const startBlockExists = blocks.some(b => b.id === 'start');
    if (!startBlockExists) {
        newId = 'start';
    } else {
        blockCount++;
        newId = blockCount;
    }

    // Проверяем, были ли переданы координаты. Если нет - ставим по умолчанию.
    const finalX = (typeof x === 'number') ? x : 100;
    const finalY = (typeof y === 'number') ? y : 100;

    const newBlockData = {
        id: newId,
        type: 'scenario',
        text: `Новый блок ${newId}`,
        x: finalX, // Используем итоговые координаты
        y: finalY, // Используем итоговые координаты
        buttons: [],
        target: null,
        actions: []
    };
    blocks.push(newBlockData);
    addBlockToDOM(newBlockData);
    saveAllBlocks();
}

/**
 * Добавляет на холст новый блок-роутер.
 * @param {number} [x] - Координата X. Если не указана, используется значение по умолчанию.
 * @param {number} [y] - Координата Y. Если не указана, используется значение по умолчанию.
 */
function addRouterBlock(x, y) {
    blockCount++;

    // Проверяем, были ли переданы координаты. Если нет - ставим по умолчанию.
    const finalX = (typeof x === 'number') ? x : 200;
    const finalY = (typeof y === 'number') ? y : 200;

    const newRouterData = {
        id: blockCount,
        type: 'router',
        x: finalX, // Используем итоговые координаты
        y: finalY, // Используем итоговые координаты
        target_else: null,
        conditions: [{
            uuid: 'cond_' + Date.now() + Math.random(),
            variable: '',
            target: null
        }]
    };
    blocks.push(newRouterData);
    addBlockToDOM(newRouterData);
    saveAllBlocks();
}

/**
 * Добавляет на холст новый блок-триггер.
 * @param {number} [x] - Координата X.
 * @param {number} [y] - Координата Y.
 */
function addTriggerBlock(x, y) {
    blockCount++;

    const finalX = (typeof x === 'number') ? x : 250;
    const finalY = (typeof y === 'number') ? y : 250;

    const newTriggerData = {
        id: blockCount,
        type: 'trigger', // Новый тип блока
        x: finalX,
        y: finalY,
        target_else: null, // Выход по умолчанию, если ни одно условие не сработало
        actions: [], // Триггеры тоже могут выполнять действия
        conditions: [] // Пусто: первое добавленное условие определяет тип всего блока
    };
    blocks.push(newTriggerData);
    addBlockToDOM(newTriggerData);
    saveAllBlocks();
}

/**
 * Добавляет на холст новый блок-модуль.
 * @param {number} [x] - Координата X. Если не указана, используется значение по умолчанию.
 * @param {number} [y] - Координата Y. Если не указана, используется значение по умолчанию.
 */
function addModuleBlock(x, y) {
    const availableModuleKeys = Object.keys(availableModules);
    if (availableModuleKeys.length === 0) {
        alert("Нет доступных модулей для добавления.");
        return;
    }
    const defaultModuleType = availableModuleKeys[0];
    const availableItems = availableModules[defaultModuleType].items;
    const availableItemKeys = Object.keys(availableItems);
    if (availableItemKeys.length === 0) {
        alert(`В модуле "${availableModules[defaultModuleType].name}" нет доступных элементов для добавления.`);
        return;
    }
    const defaultModuleId = availableItemKeys[0];
    blockCount++;

    // Проверяем, были ли переданы координаты. Если нет - ставим по умолчанию.
    const finalX = (typeof x === 'number') ? x : 150;
    const finalY = (typeof y === 'number') ? y : 150;

    const newBlockData = {
        id: blockCount,
        type: 'module',
        moduleType: defaultModuleType,
        moduleId: defaultModuleId,
        x: finalX, // Используем итоговые координаты
        y: finalY, // Используем итоговые координаты
        target: null,
        no_slots_target: null,
        error_target: null,
        back_target: null
    };
    blocks.push(newBlockData);
    addBlockToDOM(newBlockData);
    saveAllBlocks();
}

function addCommentBlock(x, y) {
    blockCount++;
    const finalX = (typeof x === 'number') ? x : 300;
    const finalY = (typeof y === 'number') ? y : 300;
    const newBlockData = {
        id: blockCount,
        type: 'comment',
        text: '',
        x: finalX,
        y: finalY,
    };
    blocks.push(newBlockData);
    addBlockToDOM(newBlockData);
    saveAllBlocks();
}

/**
 * Записывает (или сбрасывает при value = null) цель порта в данные блока
 * и синхронизирует поле ввода ID этого порта.
 */
function setPortTarget(blockData, sourceId, value) {
    if (blockData.type === 'router' || blockData.type === 'trigger') {
        if (sourceId.startsWith('else-')) {
            blockData.target_else = value;
        } else {
            const condition = (blockData.conditions || []).find(c => c.uuid === sourceId);
            if (condition) {
                // Цель общая для всех условий одной AND-группы
                const gid = condition.group_id || null;
                blockData.conditions.forEach(c => {
                    if (c.uuid === condition.uuid || (gid !== null && c.group_id === gid)) {
                        c.target = value;
                    }
                });
            }
        }
    } else if (blockData.type === 'module' && blockData.moduleType === 'schedule') {
        if (sourceId.startsWith('noslots-')) {
            blockData.no_slots_target = value;
        } else if (sourceId.startsWith('error-')) {
            blockData.error_target = value;
        } else if (sourceId.startsWith('back-')) {
            blockData.back_target = value;
        } else {
            blockData.target = value;
        }
    } else {
        const sourceBtn = (blockData.buttons || []).flat().find(btn => btn.uuid === sourceId);
        if (sourceBtn) {
            sourceBtn.target = value;
        } else {
            blockData.target = value;
        }
    }

    document.querySelectorAll('.port-target-input').forEach(input => {
        if (input.dataset.portSource === sourceId) input.value = value ?? '';
    });
}

/**
 * Поле для ручного ввода ID целевого блока. Заменяет перетаскивание коннектора.
 */
function createTargetInput(blockId, sourceId, currentValue) {
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'port-target-input';
    input.placeholder = 'ID';
    input.title = 'ID целевого блока';
    input.dataset.portSource = sourceId;
    input.value = currentValue ?? '';
    input.addEventListener('change', () => {
        const blockData = blocks.find(b => b.id == blockId);
        if (!blockData) return;

        const value = input.value.trim();
        const connections = jsp.getConnections({ source: sourceId });

        // Значение с переменной ({x}, {= x + 1}) вычисляется в рантайме — коннектор не рисуем
        const isDynamic = value.includes('{');

        if (value !== '' && !isDynamic && !blocks.some(b => String(b.id) === value)) {
            // Нет такого блока — возвращаем значение действующей связи
            input.classList.add('is-invalid');
            input.value = connections.length ? connections[0].target.id : '';
            setTimeout(() => input.classList.remove('is-invalid'), 1500);
            return;
        }

        connections.forEach(conn => jsp.deleteConnection(conn));
        setPortTarget(blockData, sourceId, value === '' ? null : value);
        if (value !== '' && !isDynamic) jsp.connect({ source: sourceId, target: value });
        saveAllBlocks();
    });
    return input;
}

/**
 * Обновляет выходы для всех типов блоков.
 */
function updateBlockOutputs(blockEl, blockData) {
    if (blockData.type === 'comment') return;

    const buttonsContainer = blockEl.querySelector('.buttons-container');
    const portsContainer = blockEl.querySelector('.router-ports-container');

    jsp.batch(() => {
        // 1. Очистка старых элементов
        blockEl.querySelectorAll('.block-source-point, .bot-button, .router-port-handle').forEach(el => {
            jsp.remove(el);
        });
        if (buttonsContainer) buttonsContainer.innerHTML = '';
        if (portsContainer) portsContainer.innerHTML = '';

        // Отрисовка новых элементов в зависимости от типа блока

        if (blockData.type === 'router') {
            // ===============================================
            // ЛОГИКА ТОЛЬКО ДЛЯ РОУТЕРА (ПРОЦЕССОРА)
            // ===============================================
            if (!portsContainer) return;

            const elseHandleId = 'else-' + blockData.id;
            const elsePortRow = document.createElement('div');
            elsePortRow.className = 'router-port router-port-else';
            elsePortRow.innerHTML = `<span class="router-port-text">По умолчанию</span><div id="${elseHandleId}" class="router-port-handle"></div>`;
            elsePortRow.prepend(createTargetInput(blockData.id, elseHandleId, blockData.target_else));
            portsContainer.appendChild(elsePortRow);
            jsp.makeSource(elseHandleId, {
                anchor: "Right",
                maxConnections: 1,
                connector: ["StateMachine", {
                    stub: [50, 0]
                }],
                connectionOverlays: [
                    ["Arrow", {
                        width: 10,
                        length: 10,
                        location: 1
                    }]
                ]
            });

            // One port per AND-group, label shows all conditions joined by AND
            getConditionGroups(blockData.conditions || []).forEach(group => {
                const firstCond = group[0];
                if (!firstCond.variable) return; // skip unconfigured groups

                // Build composite label from all conditions in group
                const label = group.map(c => {
    let varLabel = c.variable;
    if (allVariables[c.variable]) varLabel = allVariables[c.variable].label;

    const usesRange = c.operator === 'range' || (c.from !== undefined || c.to !== undefined);

    if (usesRange) {
        const from = (c.from !== null && c.from !== undefined && c.from !== '') ? c.from : '-∞';
        const to   = (c.to   !== null && c.to   !== undefined && c.to   !== '') ? c.to   : '+∞';
        return `${varLabel}: [${from}..${to}]`;
    } else if (c.operator === 'is_empty') {
        return `${varLabel} пусто`;
    } else if (c.operator === 'is_not_empty') {
        return `${varLabel} не пусто`;
    } else if (c.operator && c.value !== undefined) {
        const operatorText = {
            '==':          '=',
            '!=':          '≠',
            '>':           '>',
            '>=':          '≥',
            '<':           '<',
            '<=':          '≤',
            'contains':    'содержит',
            'not_contains':'не содержит',
            'starts_with': 'начинается с',
            'ends_with':   'заканчивается на',
            'in':          'входит в',
            'not_in':      'не входит в'
        }[c.operator] || c.operator;
        return `${varLabel} ${operatorText} "${c.value}"`;
    } else {
        return `${varLabel} (не настроено)`;
    }
}).join(' AND ');

                const condPortRow = document.createElement('div');
                condPortRow.className = 'router-port';
                condPortRow.innerHTML = `<span class="router-port-text" title="${escapeHtml(label)}">${escapeHtml(label)}</span><div id="${firstCond.uuid}" class="router-port-handle"></div>`;
                condPortRow.prepend(createTargetInput(blockData.id, firstCond.uuid, firstCond.target));
                portsContainer.appendChild(condPortRow);
                jsp.makeSource(firstCond.uuid, {
                    anchor: 'Right',
                    maxConnections: 1,
                    connector: ['StateMachine', { stub: [50, 0] }],
                    connectionOverlays: [
                        ['Arrow', { width: 10, length: 10, location: 1 }],
                        ['Label', { label: escapeHtml(label), location: 0.3, cssClass: 'link-label' }]
                    ]
                });
            });

        } else if (blockData.type === 'trigger') {
            // ===============================================
            // ЛОГИКА ТОЛЬКО ДЛЯ ТРИГГЕРА
            // ===============================================
            if (!portsContainer) return;

            // Порт "По умолчанию"
            const elseHandleId = 'else-' + blockData.id;
            const elsePortRow = document.createElement('div');
            elsePortRow.className = 'router-port router-port-else';
            elsePortRow.innerHTML = `<span class="router-port-text">По умолчанию</span><div id="${elseHandleId}" class="router-port-handle"></div>`;
            elsePortRow.prepend(createTargetInput(blockData.id, elseHandleId, blockData.target_else));
            portsContainer.appendChild(elsePortRow);
            jsp.makeSource(elseHandleId, {
                anchor: "Right",
                maxConnections: 1,
                connector: ["StateMachine", {
                    stub: [50, 0]
                }],
                connectionOverlays: [
                    ["Arrow", {
                        width: 10,
                        length: 10,
                        location: 1
                    }]
                ]
            });

            // Порты для условий
            (blockData.conditions || []).forEach(cond => {
                let label = 'Ошибка правила';

                // Проверяем тип правила, чтобы правильно сгенерировать подпись
                if (cond.rule_type === 'absolute') {
                    // --- Логика для "абсолютного" правила ---
                    const directionText = cond.offset_direction === 'before' ? 'до' : 'после';
                    const value = cond.offset_value || 1;
                    const unit = cond.offset_unit || '...';

                    // Получаем короткое имя переменной для компактности
                    let varLabel = cond.date_variable || '';
                    for (const group of Object.values(triggerAvailableDateVariables)) {
                        if (group[cond.date_variable]) {
                            varLabel = group[cond.date_variable];
                            break;
                        }
                    }
                    // Обрезаем длинное название переменной для красоты
                    varLabel = varLabel.length > 15 ? varLabel.substring(0, 12) + '...' : varLabel;

                    label = `${value} ${unit} ${directionText} "${varLabel}"`;

                } else {
                    // --- Логика для "относительного" правила (старый код) ---
                    const unitText = cond.time_unit || '...';
                    const val = cond.time_value || 0;
                    label = `Отправить через ${val} ${unitText}`;
                }

                // Общий код для создания порта
                const condPortRow = document.createElement('div');
                condPortRow.className = 'router-port';
                condPortRow.innerHTML = `<span class="router-port-text" title="${label}">${label}</span><div id="${cond.uuid}" class="router-port-handle"></div>`;
                condPortRow.prepend(createTargetInput(blockData.id, cond.uuid, cond.target));
                portsContainer.appendChild(condPortRow);
                jsp.makeSource(cond.uuid, {
                    anchor: "Right",
                    maxConnections: 1,
                    connector: ["StateMachine", {
                        stub: [50, 0]
                    }],
                    connectionOverlays: [
                        ["Arrow", {
                            width: 10,
                            length: 10,
                            location: 1
                        }],
                        ["Label", {
                            label,
                            location: 0.3,
                            cssClass: "link-label"
                        }]
                    ]
                });
            });

        } else if (blockData.type === 'module' && blockData.moduleType === 'schedule') {
            // ===============================================
            // ЛОГИКА ДЛЯ МОДУЛЯ "РАСПИСАНИЕ" — 4 фиксированных пина
            // ===============================================
            if (!portsContainer) return;

            const schedulePins = [
                { id: 'source-point-' + blockData.id, label: 'Успешная запись', target: blockData.target },
                { id: 'noslots-' + blockData.id, label: 'Нет свободных слотов', target: blockData.no_slots_target },
                { id: 'error-' + blockData.id, label: 'Ошибка', target: blockData.error_target },
                { id: 'back-' + blockData.id, label: 'Назад (кнопка)', target: blockData.back_target }
            ];

            schedulePins.forEach(pin => {
                const portRow = document.createElement('div');
                portRow.className = 'router-port';
                portRow.innerHTML = `<span class="router-port-text">${pin.label}</span><div id="${pin.id}" class="router-port-handle"></div>`;
                portRow.prepend(createTargetInput(blockData.id, pin.id, pin.target));
                portsContainer.appendChild(portRow);
                jsp.makeSource(pin.id, {
                    anchor: "Right",
                    maxConnections: 1,
                    connector: ["StateMachine", {
                        stub: [50, 0]
                    }],
                    connectionOverlays: [
                        ["Arrow", {
                            width: 10,
                            length: 10,
                            location: 1
                        }],
                        ["Label", {
                            label: pin.label,
                            location: 0.3,
                            cssClass: "link-label"
                        }]
                    ]
                });
            });

        } else {
            // ===============================================
            // ЛОГИКА ДЛЯ ОБЫЧНЫХ БЛОКОВ
            // ===============================================
            const hasButtons = blockData.buttons && blockData.buttons.flat().length > 0;
            if (hasButtons) {
                if (blockData.target) blockData.target = null;
                blockData.buttons.forEach(row => {
                    const rowDiv = document.createElement('div');
                    rowDiv.style.cssText = 'display: flex; gap: 4px; margin-top: 4px;';
                    row.forEach(btnData => {
                        const cell = document.createElement('div');
                        cell.style.cssText = 'flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px;';
                        const b = document.createElement('button');
                        b.id = btnData.uuid;
                        b.textContent = btnData.text;
                        b.className = 'bot-button';
                        cell.appendChild(b);
                        cell.appendChild(createTargetInput(blockData.id, btnData.uuid, btnData.target));
                        rowDiv.appendChild(cell);
                        jsp.makeSource(b, {
                            parent: rowDiv,
                            anchor: "Right",
                            maxConnections: 1,
                            connector: ["StateMachine", {
                                stub: [50, 0]
                            }],
                            connectionOverlays: [
                                ["Arrow", {
                                    width: 10,
                                    length: 10,
                                    location: 1
                                }],
                                ["Label", {
                                    label: btnData.text,
                                    location: 0.3,
                                    cssClass: "link-label"
                                }]
                            ]
                        });
                    });
                    buttonsContainer.appendChild(rowDiv);
                });
            } else {
                const sourcePointId = 'source-point-' + blockData.id;
                const sourcePoint = document.createElement('div');
                sourcePoint.className = 'block-source-point';
                sourcePoint.id = sourcePointId;
                blockEl.appendChild(sourcePoint);
                if (buttonsContainer) {
                    buttonsContainer.appendChild(createTargetInput(blockData.id, sourcePointId, blockData.target));
                }
                jsp.makeSource(sourcePointId, {
                    anchor: "Right",
                    maxConnections: 1,
                    connector: ["StateMachine", {
                        stub: [50, 0]
                    }],
                    connectionOverlays: [
                        ["Arrow", {
                            width: 10,
                            length: 10,
                            location: 1
                        }]
                    ]
                });
            }
        }
    }, true); // true — не перерисовывать весь холст ради одного блока

    // 3. Восстановление связей
    scheduleConnectionRestore(blockData);
}

// Блоки, чьи связи нужно нарисовать: id → данные блока
const pendingRestores = new Map();

/**
 * Откладывает восстановление связей блока, чтобы нарисовать связи всех
 * изменённых блоков одним проходом.
 */
function scheduleConnectionRestore(blockData) {
    if (pendingRestores.size === 0) {
        setTimeout(() => {
            const pending = [...pendingRestores.values()];
            pendingRestores.clear();

            if (pending.length === 1) {
                restoreConnectionsForBlock(pending[0]);
                // Высота блока могла измениться — поправляем и входящие линии
                const blockEl = document.getElementById(String(pending[0].id));
                if (blockEl) jsp.revalidate(blockEl);
            } else {
                jsp.batch(() => pending.forEach(restoreConnectionsForBlock));
            }
        }, 0);
    }
    pendingRestores.set(String(blockData.id), blockData);
}

/**
 * Вспомогательная функция для создания одного порта роутера.
 */
function createRouterPort(container, portData, isElse) {
    const portRow = document.createElement('div');
    portRow.className = 'router-port';
    if (isElse) portRow.classList.add('router-port-else');
    portRow.innerHTML = `<span class="router-port-text">${portData.label}</span><div class="router-port-handle"></div>`;
    const handle = portRow.querySelector('.router-port-handle');
    handle.id = portData.uuid;
    jsp.makeSource(handle, {
        anchor: "Right",
        maxConnections: 1,
        connector: ["StateMachine", {
            stub: [50, 0]
        }],
        connectionOverlays: [
            ["Arrow", {
                width: 10,
                length: 10,
                location: 1
            }],
            ["Label", {
                label: () => portData.label,
                location: 0.3,
                cssClass: "link-label"
            }]
        ]
    });
    container.appendChild(portRow);
}

/**
 * Вспомогательная функция для восстановления ВСЕХ связей от одного блока.
 */
function restoreConnectionsForBlock(blockData) {
    const connectionsToMake = [];
    if (blockData.type === 'router') {
        if (blockData.target_else) {
            connectionsToMake.push({
                source: 'else-' + blockData.id,
                target: String(blockData.target_else)
            });
        }
        // Only first condition of each AND-group holds the port
        getConditionGroups(blockData.conditions || []).forEach(group => {
            const firstCond = group[0];
            if (firstCond.target) {
                connectionsToMake.push({ source: firstCond.uuid, target: String(firstCond.target) });
            }
        });
    } else if (blockData.type === 'trigger') {
        // Trigger has no AND-grouping — each condition has its own port
        if (blockData.target_else) {
            connectionsToMake.push({ source: 'else-' + blockData.id, target: String(blockData.target_else) });
        }
        (blockData.conditions || []).forEach(cond => {
            if (cond.target) {
                connectionsToMake.push({ source: cond.uuid, target: String(cond.target) });
            }
        });

    } else if (blockData.type === 'module' && blockData.moduleType === 'schedule') {
        if (blockData.target) {
            connectionsToMake.push({ source: 'source-point-' + blockData.id, target: String(blockData.target) });
        }
        if (blockData.no_slots_target) {
            connectionsToMake.push({ source: 'noslots-' + blockData.id, target: String(blockData.no_slots_target) });
        }
        if (blockData.error_target) {
            connectionsToMake.push({ source: 'error-' + blockData.id, target: String(blockData.error_target) });
        }
        if (blockData.back_target) {
            connectionsToMake.push({ source: 'back-' + blockData.id, target: String(blockData.back_target) });
        }
    } else {
        if (blockData.buttons && blockData.buttons.flat().length > 0) {
            blockData.buttons.flat().forEach(btn => {
                if (btn.target) {
                    connectionsToMake.push({ source: btn.uuid, target: String(btn.target) });
                }
            });
        } else if (blockData.target) {
            connectionsToMake.push({ source: 'source-point-' + blockData.id, target: String(blockData.target) });
        }
    }

    // Восстанавливаем связи
    connectionsToMake.forEach(conn => {
        // Проверяем, что оба конца существуют в DOM перед соединением
        // и что связь ещё не нарисована (connect не проверяет maxConnections)
        if (document.getElementById(conn.source) && document.getElementById(conn.target) &&
            jsp.getConnections({ source: conn.source }).length === 0) {
            jsp.connect(conn);
        }
    });
}

/**
 * Открывает сайдбар.
 */
function openSidebar(blockId) {
    currentEditingBlockId = blockId;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;

    // Шаг 1: Находим все DOM-элементы ---
    const textEditor = document.getElementById('textEditorGroup');
    const moduleEditor = document.getElementById('moduleEditorGroup');
    const buttonEditor = document.getElementById('buttonEditorGroup');
    const additionalSettings = document.getElementById('additionalSettingsGroup');
    const mediaEditor = document.getElementById('mediaEditorGroup');
    const routerEditor = document.getElementById('routerEditorGroup');

    // Сбрасываем состояние сайдбара
    document.getElementById('sidebarTitle').textContent = `Редактирование блока (ID: ${blockData.id})`;
    textEditor.classList.add('d-none');
    moduleEditor.classList.add('d-none');
    buttonEditor.classList.add('d-none');
    additionalSettings.classList.add('d-none');
    routerEditor.classList.add('d-none');
    mediaEditor.classList.add('d-none');
    document.getElementById('actionStackList').innerHTML = '';
    document.getElementById('editBlockConditions').innerHTML = '';
    document.getElementById('editBlockButtons').innerHTML = '';
    document.getElementById('uploadStatus').textContent = '';

    const oldButtonGroup = document.getElementById('triggerButtonContainer');
    if (oldButtonGroup) {
        oldButtonGroup.remove();
    }

    // Фильтруем список действий
    const select = document.getElementById('selectNewAction');
    const allOptions = select.querySelectorAll('option');
    const allOptgroups = select.querySelectorAll('optgroup');

    allOptions.forEach(option => {
        if (!option.value) return;
        const optionType = option.dataset.type;
        if (optionType === 'all' || optionType === blockData.type || (blockData.type === 'trigger' && optionType === 'router')) {
            option.style.display = 'block';
        } else {
            option.style.display = 'none';
        }
    });
    allOptgroups.forEach(group => {
        const hasVisibleOptions = group.querySelector("option[style*='display: block']");
        group.style.display = hasVisibleOptions ? 'block' : 'none';
    });

    document.getElementById('editBlockTags').value = blockData.block_tags || '';

    // Включаем нужные секции в зависимости от типа блока
    switch (blockData.type) {

        case 'trigger':
            routerEditor.classList.remove('d-none');
            additionalSettings.classList.remove('d-none');

            routerEditor.querySelector('h6').textContent = 'Правила Триггера';
            routerEditor.querySelector('small').textContent = 'Условия выполняются по времени. Сработает первое подходящее.';

            const buttonContainer = document.createElement('div');
            buttonContainer.id = 'triggerButtonContainer';
            buttonContainer.className = 'trigger-button-group';

            const addRelativeBtn = document.createElement('button');
            addRelativeBtn.id = 'addRelativeCondition';
            addRelativeBtn.className = 'btn btn-sm btn-success';
            addRelativeBtn.textContent = '+ Ожидание';
            addRelativeBtn.onclick = function() {
                const currentBlock = blocks.find(b => b.id == currentEditingBlockId);
                if (!currentBlock) return;
                if (!currentBlock.conditions) currentBlock.conditions = [];
                currentBlock.conditions.push({
                    uuid: 'cond_' + Date.now() + Math.random(),
                    rule_type: 'relative',
                    time_value: 0,
                    time_unit: 'hours',
                    target: null
                });
                updateBlockOutputs(document.getElementById(String(currentBlock.id)), currentBlock);
                renderSidebarTrigger();
                saveAllBlocks();
            };

            const addAbsoluteBtn = document.createElement('button');
            addAbsoluteBtn.id = 'addReminderCondition';
            addAbsoluteBtn.className = 'btn btn-sm btn-outline-success';
            addAbsoluteBtn.textContent = '+ Напомнить';
            addAbsoluteBtn.onclick = function() {
                const currentBlock = blocks.find(b => b.id == currentEditingBlockId);
                if (!currentBlock) return;
                if (!currentBlock.conditions) currentBlock.conditions = [];

                currentBlock.conditions.push({
                    uuid: 'cond_' + Date.now() + Math.random(),
                    rule_type: 'absolute',
                    offset_value: 1,
                    offset_unit: 'hours',
                    offset_direction: 'before',
                    date_variable: '{booking_start_at}',
                    target: null
                });

                updateBlockOutputs(document.getElementById(String(currentBlock.id)), currentBlock);
                renderSidebarTrigger();
                saveAllBlocks();
            };

            buttonContainer.appendChild(addRelativeBtn);
            buttonContainer.appendChild(addAbsoluteBtn);
            routerEditor.appendChild(buttonContainer);
            document.getElementById('addSidebarCondition').style.display = 'none';

            renderSidebarTrigger();
            renderActionStack();
            break;

        case 'router':
            routerEditor.classList.remove('d-none');
            additionalSettings.classList.remove('d-none');

            routerEditor.querySelector('h6').textContent = 'Правила маршрутизации';
            routerEditor.querySelector('small').textContent = 'Условия проверяются сверху вниз. Сработает первое подходящее.';

            const defaultAddBtn = document.getElementById('addSidebarCondition');
            defaultAddBtn.style.display = 'block';
            defaultAddBtn.textContent = '+ Добавить условие';

            renderSidebarRouter();
            renderActionStack();
            break;

        case 'module':
            moduleEditor.classList.remove('d-none');
            renderSidebarModuleEditor(blockData);
            break;

        default: // 'scenario'
            textEditor.classList.remove('d-none');
            buttonEditor.classList.remove('d-none');
            additionalSettings.classList.remove('d-none');
            mediaEditor.classList.remove('d-none');
            renderMediaEditor(blockData);
            document.getElementById('editBlockText').value = blockData.text || '';
            renderSidebarButtons();
            renderActionStack();
            break;
    }

    // Показываем сайдбар ---
    new bootstrap.Offcanvas(document.getElementById('blockSidebar')).show();
}

/**
 * Groups flat conditions array into AND-groups by group_id.
 * Conditions with group_id=null each form their own standalone group.
 * Order of groups matches first appearance of each group_id in the array.
 *
 * @param {Array} conditions - Flat conditions array from blockData.conditions
 * @returns {Array} Array of groups, each group is an array of condition objects
 */
function getConditionGroups(conditions) {
    const groups = [];
    const gidIndex = {}; // group_id → index in groups array

    (conditions || []).forEach(cond => {
        const gid = cond.group_id || null;
        if (gid === null) {
            // Standalone condition — own group
            groups.push([cond]);
        } else if (gid in gidIndex) {
            // Append to existing group
            groups[gidIndex[gid]].push(cond);
        } else {
            // First condition of a new named group
            gidIndex[gid] = groups.length;
            groups.push([cond]);
        }
    });

    return groups;
}

// true while a condition is held by its drag handle: the sidebar must not be re-rendered under it
let isDraggingCondition = false;

const conditionDragHandleHtml = '<span class="condition-drag-handle text-muted px-1" style="cursor: grab; touch-action: none;" title="Перетащите, чтобы изменить порядок"><i class="fa-solid fa-grip-vertical"></i></span>';

/**
 * Saves the order of the dragged sidebar items into blockData.conditions (router and trigger).
 * An item is a standalone condition or a whole AND-group; data-condition-index points to its first condition.
 */
function applyConditionOrder() {
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData || !blockData.conditions) return;

    const groups = getConditionGroups(blockData.conditions);
    const items = document.querySelectorAll('#editBlockConditions > .condition-drag-item');
    const ordered = [...items].map(el => {
        const condition = blockData.conditions[el.dataset.conditionIndex];
        return groups.find(group => group.includes(condition));
    });
    const newConditions = [...new Set(ordered)].flat();
    const isChanged = newConditions.some((c, i) => c !== blockData.conditions[i]);
    if (isChanged) blockData.conditions = newConditions;

    // Re-render even if nothing changed: the AND togglers stay in place while items move
    if (blockData.type === 'router') renderSidebarRouter();
    else renderSidebarTrigger();

    if (isChanged) {
        updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
        saveAllBlocks();
    }
}

/**
 * Renders the router condition editor in the sidebar.
 * Supports AND-groups: conditions sharing a group_id are evaluated together
 * (all must match). Groups are evaluated in order, first match fires its target.
 */
function renderSidebarRouter() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData || blockData.type !== 'router') return;

    const container = document.getElementById('editBlockConditions');
    container.innerHTML = '';

    if (!blockData.conditions) blockData.conditions = [];

    // ── Operator dropdown config ──────────────────────────────────────────────
    const operatorGroups = [
        [
            { value: '==',  text: 'равно (=)'            },
            { value: '!=',  text: 'не равно (≠)'          }
        ],
        [
            { value: '>',     text: 'больше (>)'            },
            { value: '>=',    text: 'больше или равно (≥)'  },
            { value: '<',     text: 'меньше (<)'            },
            { value: '<=',    text: 'меньше или равно (≤)'  },
            { value: 'range', text: 'диапазон [от..до]'     }
        ],
        [
            { value: 'contains',     text: 'содержит'         },
            { value: 'not_contains', text: 'не содержит'      },
            { value: 'starts_with',  text: 'начинается с'     },
            { value: 'ends_with',    text: 'заканчивается на' }
        ],
        [
            { value: 'in',     text: 'входит в список'    },
            { value: 'not_in', text: 'не входит в список' }
        ],
        [
            { value: 'is_empty',     text: 'пусто'    },
            { value: 'is_not_empty', text: 'не пусто' }
        ]
    ];

    /**
     * Builds <option> HTML for operator <select>.
     * @param {string|null} selectedValue - Currently selected operator value
     * @returns {string} HTML string of <option> elements with group separators
     */
    const buildOperatorOptions = (selectedValue) => {
        let html = '';
        operatorGroups.forEach((group, groupIndex) => {
            group.forEach(opt => {
                html += `<option value="${opt.value}" ${opt.value === selectedValue ? 'selected' : ''}>${opt.text}</option>`;
            });
            if (groupIndex < operatorGroups.length - 1) {
                html += '<option disabled>──────────</option>';
            }
        });
        return html;
    };

    // ── Debounce timers — one per toggler, keyed by condition index ───────────
    // 1500ms: sits between saveAllBlocks debounce (1000ms) and feels deliberate.
    const togglerTimers = {};
    const TOGGLER_DEBOUNCE_MS = 1500;

    // ── Render flat conditions with group wrappers and togglers ───────────────
    // We iterate the flat conditions array. Group wrappers are opened/closed
    // as group_id changes. Togglers appear between every adjacent pair.
    let currentGroupEl = null;  // the currently open group wrapper div
    let currentGroupId = null;  // group_id of the currently open wrapper

    blockData.conditions.forEach((condition, index) => {

        // ── Open/close group wrapper as group_id changes ──────────────────────
        const gid = condition.group_id || null;
        const isInGroup = gid !== null;

        if (gid !== currentGroupId) {
            // Close previous wrapper if open
            if (currentGroupEl) {
                container.appendChild(currentGroupEl);
                currentGroupEl = null;
            }
            currentGroupId = gid;

            if (isInGroup) {
                // Open new group wrapper with blue border
                currentGroupEl = document.createElement('div');
                currentGroupEl.className = 'border border-primary rounded p-1 mb-2 condition-drag-item';
                currentGroupEl.style.borderWidth = '2px';
                currentGroupEl.dataset.conditionIndex = index;
                currentGroupEl.innerHTML = conditionDragHandleHtml;
            }
        }

        // ── Determine active operator (backward compat: range has no operator key) ──
        let currentOperator = condition.operator || null;
        if (!currentOperator && (condition.from !== undefined || condition.to !== undefined)) {
            currentOperator = 'range';
        }

        // ── Variable autocomplete ─────────────────────────────────────────────
        const variableAutocomplete = createVariableAutocomplete(
            condition.variable || '',
            (newVariable) => {
                condition.variable = newVariable;
                if (!isDraggingCondition) renderSidebarRouter();
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            }
        );

        // ── Operator + value fields ───────────────────────────────────────────
        let conditionFieldsHtml = '';
        if (currentOperator === 'range') {
            conditionFieldsHtml = `
                <select class="form-select operator-select" style="flex-grow: 2;">${buildOperatorOptions(currentOperator)}</select>
                <span class="input-group-text">От</span>
                <input type="number" class="form-control condition-from" placeholder="От" value="${condition.from || ''}">
                <span class="input-group-text">до</span>
                <input type="number" class="form-control condition-to" placeholder="До" value="${condition.to || ''}">
            `;
        } else if (currentOperator) {
            const showValueInput = currentOperator !== 'is_empty' && currentOperator !== 'is_not_empty';
            conditionFieldsHtml = `
                <select class="form-select operator-select" style="flex-grow: 0.62;">${buildOperatorOptions(currentOperator)}</select>
                <input type="text" class="form-control value-input" placeholder="Значение" value="${escapeHtml(String(condition.value || ''))}"
                    ${!showValueInput ? 'style="display:none;"' : ''}>
            `;
        } else {
            // No operator chosen yet
            conditionFieldsHtml = `
                <select class="form-select operator-select" style="flex-grow: 1;">
                    <option value="">Выберите операцию...</option>
                    ${buildOperatorOptions('')}
                </select>
                <input type="text" class="form-control value-input" placeholder="Значение" value="" style="display:none;">
            `;
        }

        // ── Condition card ────────────────────────────────────────────────────
        const condCard = document.createElement('div');
        condCard.className = 'border rounded p-2 mb-1';

        const autocompleteRow = document.createElement('div');
        autocompleteRow.className = 'd-flex align-items-center mb-1';
        if (!isInGroup) {
            // Inside an AND-group only the whole group is draggable
            condCard.classList.add('condition-drag-item');
            condCard.dataset.conditionIndex = index;
            autocompleteRow.innerHTML = conditionDragHandleHtml;
        }
        autocompleteRow.appendChild(variableAutocomplete);
        condCard.appendChild(autocompleteRow);

        const inputGroupDiv = document.createElement('div');
        inputGroupDiv.className = 'input-group input-group-sm mt-1';
        inputGroupDiv.innerHTML = `
            ${conditionFieldsHtml}
            <button class="btn btn-outline-danger delete-condition-btn" title="Удалить условие">
                <i class="fa-solid fa-times"></i>
            </button>
        `;
        condCard.appendChild(inputGroupDiv);

        // Append card to group wrapper or directly to container
        if (currentGroupEl) {
            currentGroupEl.appendChild(condCard);
        } else {
            container.appendChild(condCard);
        }

        // ── Event handlers ────────────────────────────────────────────────────
        const operatorSelect     = condCard.querySelector('.operator-select');
        const valueInput         = condCard.querySelector('.value-input');
        const conditionFrom      = condCard.querySelector('.condition-from');
        const conditionTo        = condCard.querySelector('.condition-to');
        const deleteConditionBtn = condCard.querySelector('.delete-condition-btn');

        if (operatorSelect) {
            operatorSelect.onchange = function() {
                const newOperator = this.value;
                if (!newOperator) return;
                if (newOperator === 'range') {
                    delete condition.operator;
                    delete condition.value;
                    condition.from = condition.from || '';
                    condition.to   = condition.to   || '';
                } else {
                    delete condition.from;
                    delete condition.to;
                    condition.operator = newOperator;
                    if (newOperator !== 'is_empty' && newOperator !== 'is_not_empty') {
                        condition.value = condition.value || '';
                    } else {
                        delete condition.value;
                    }
                }
                renderSidebarRouter();
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }

        if (conditionFrom) {
            conditionFrom.oninput = () => {
                condition.from = conditionFrom.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }
        if (conditionTo) {
            conditionTo.oninput = () => {
                condition.to = conditionTo.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }
        if (valueInput) {
            valueInput.oninput = () => {
                condition.value = valueInput.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }

        if (deleteConditionBtn) {
            deleteConditionBtn.onclick = () => {
                blockData.conditions.splice(index, 1);
                // Dissolve group if only one condition remains in it
                if (condition.group_id) {
                    const remaining = blockData.conditions.filter(c => c.group_id === condition.group_id);
                    if (remaining.length === 1) remaining[0].group_id = null;
                }
                renderSidebarRouter();
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }

        // ── Toggler between this condition and the next ───────────────────────
        // One toggler per adjacent pair, state depends on whether they share group_id.
        // Visual updates immediately on click; data commit is debounced 1500ms.
        if (index < blockData.conditions.length - 1) {
            const nextCondition = blockData.conditions[index + 1];
            const currentlyAnded = gid !== null && gid === (nextCondition.group_id || null);

            // Track pending visual state independently from committed data
            let pendingState = currentlyAnded ? 'and' : 'separate';

            const togglerBtn = document.createElement('button');
            togglerBtn.className = currentlyAnded
                ? 'btn btn-primary btn-sm px-2 py-0'
                : 'btn btn-outline-secondary btn-sm px-2 py-0';
            togglerBtn.style.cssText = `font-size:0.7rem; border-style:${currentlyAnded ? 'solid' : 'dashed'};`;
            togglerBtn.textContent = currentlyAnded ? 'AND' : '+ AND';
            togglerBtn.title = currentlyAnded
                ? 'AND — нажмите чтобы разделить'
                : 'Нажмите чтобы объединить через AND';

            togglerBtn.onclick = function() {
                // Toggle pending state and update visual immediately
                pendingState = pendingState === 'and' ? 'separate' : 'and';

                if (pendingState === 'and') {
                    togglerBtn.textContent = 'AND';
                    togglerBtn.className = 'btn btn-primary btn-sm px-2 py-0';
                    togglerBtn.style.borderStyle = 'solid';
                    togglerBtn.title = 'AND — нажмите чтобы разделить';
                } else {
                    togglerBtn.textContent = '+ AND';
                    togglerBtn.className = 'btn btn-outline-secondary btn-sm px-2 py-0';
                    togglerBtn.style.borderStyle = 'dashed';
                    togglerBtn.title = 'Нажмите чтобы объединить через AND';
                }

                // Debounce commit — resets timer on each click,
                // only fires after user stops clicking for TOGGLER_DEBOUNCE_MS
                const key = `toggler-${index}`;
                clearTimeout(togglerTimers[key]);
                togglerTimers[key] = setTimeout(() => {
                    // The pair may have been dragged apart while the commit was pending
                    if (blockData.conditions.indexOf(nextCondition) !== blockData.conditions.indexOf(condition) + 1) return;
                    if (pendingState === 'and') {
                        // Merge: give both conditions the same group_id
                        let newGid = condition.group_id;
                        if (!newGid) {
                            newGid = 'g_' + Date.now() + '_' + Math.random().toString(36).slice(2);
                            condition.group_id = newGid;
                        }
                        nextCondition.group_id = newGid;
                    } else {
                        // Split: detach nextCondition from current group
                        const oldGid = nextCondition.group_id;
                        nextCondition.group_id = null;
                        // Dissolve old group if only one condition remains
                        if (oldGid) {
                            const remaining = blockData.conditions.filter(c => c.group_id === oldGid);
                            if (remaining.length === 1) remaining[0].group_id = null;
                        }
                    }
                    renderSidebarRouter();
                    updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                    saveAllBlocks();
                    delete togglerTimers[key];
                }, TOGGLER_DEBOUNCE_MS);
            };

            const togglerRow = document.createElement('div');
            togglerRow.className = 'text-center my-1';
            togglerRow.appendChild(togglerBtn);

            // Toggler inside group wrapper if both conditions share a group,
            // outside (directly in container) if they don't
            if (currentlyAnded && currentGroupEl) {
                currentGroupEl.appendChild(togglerRow);
            } else {
                // Flush current group wrapper before appending toggler between groups
                if (currentGroupEl) {
                    container.appendChild(currentGroupEl);
                    currentGroupEl = null;
                    currentGroupId = null;
                }
                container.appendChild(togglerRow);
            }
        }
    }); // end conditions.forEach

    // Flush any remaining open group wrapper
    if (currentGroupEl) {
        container.appendChild(currentGroupEl);
    }
}

/**
 * Creates an autocomplete variable input
 * @param {string} selectedValue - Current variable value (with or without {})
 * @param {Function} onChange - Callback when variable changes
 * @param {Object} presetVariables - Extra suggestions shown with the existing variables: {'{key}': {label, group}}
 * @param {Function|null} isAllowed - (varData, varKey) => bool; hides suggestions it rejects (typing stays free)
 * @returns {HTMLElement} - The autocomplete container element
 */
function createVariableAutocomplete(selectedValue, onChange, presetVariables = {}, isAllowed = null) {
    const container = document.createElement('div');
    container.className = 'position-relative';
    container.style.cssText = 'flex: 1;';

    // Normalize selected value (ensure it has braces)
    const normalizedValue = selectedValue ?
        (selectedValue.startsWith('{') ? selectedValue.slice(1, -1) : selectedValue) : '';

    container.innerHTML = `
    <div class="input-group input-group-sm">
        <span class="input-group-text text-muted">{</span>
        <input type="text" 
                class="form-control variable-autocomplete-input" 
                placeholder="переменная или tag:переменная"
                value="${escapeHtml(normalizedValue)}"
                autocomplete="off">
        <span class="input-group-text text-muted">}</span>
    </div>
    <div class="variable-autocomplete-dropdown border rounded shadow-sm bg-white" 
            style="position: absolute; z-index: 1050; width: 100%; max-height: 300px; overflow-y: auto; display: none;">
    </div>
`;

    const input = container.querySelector('.variable-autocomplete-input');
    const dropdown = container.querySelector('.variable-autocomplete-dropdown');

    // Render dropdown with filtered results
    function renderRouterConditionVariables(filterText) {
        const filter = filterText.toLowerCase().trim();
        dropdown.innerHTML = '';

        // Strip tag prefix from search term if present
        let searchTerm = filter;
        if (searchTerm.includes(':')) {
            searchTerm = searchTerm.split(':')[1]; // 'quiz_1:score' → 'score'
        }

        // Group variables with filtering
        const grouped = {};
        const combinedVariables = Object.assign({}, presetVariables, allVariables, aggVariables);
        for (const varKey in combinedVariables) {
            const varData = combinedVariables[varKey]
            if (isAllowed && !isAllowed(varData, varKey)) continue;
            const keyWithoutBraces = varKey.slice(1, -1); // '{score}' → 'score'
            const matchesKey = keyWithoutBraces.toLowerCase().includes(searchTerm);
            const matchesLabel = varData.label.toLowerCase().includes(searchTerm);

            // Only include if matches filter (or no filter)
            if (!filter || matchesKey || matchesLabel) {
                const groupName = varData.group;
                if (!grouped[groupName]) {
                    grouped[groupName] = [];
                }
                grouped[groupName].push({
                    key: varKey,
                    keyWithoutBraces: keyWithoutBraces,
                    label: varData.label
                });
            }
        }

        // Check if we have results
        const hasResults = Object.keys(grouped).length > 0;

        if (hasResults) {
            // Render grouped dropdown
            for (const groupName in grouped) {
                // Group header
                const groupHeader = document.createElement('div');
                groupHeader.className = 'px-2 py-1 bg-light border-bottom small fw-bold text-muted';
                groupHeader.textContent = groupName;
                dropdown.appendChild(groupHeader);

                // Variables in group
                grouped[groupName].forEach(v => {
                    const option = document.createElement('div');
                    option.className = 'px-2 py-1 variable-autocomplete-option';
                    option.style.cursor = 'pointer';
                    option.innerHTML = `
                    <div class="small">${v.label}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">${v.keyWithoutBraces}</div>
                `;
                    option.dataset.varKey = v.keyWithoutBraces;

                    option.onmouseenter = () => option.classList.add('bg-light');
                    option.onmouseleave = () => option.classList.remove('bg-light');

                    option.onclick = () => {
                        input.value = v.keyWithoutBraces;
                        dropdown.style.display = 'none';
                        onChange('{' + v.keyWithoutBraces + '}');
                    };

                    dropdown.appendChild(option);
                });
            }
        } else if (filter) {
            // Show "no results" message
            const noResults = document.createElement('div');
            noResults.className = 'px-2 py-2 text-muted small';
            noResults.innerHTML = `
            <div>Нет совпадений.</div>
            <div class="mt-1" style="font-size: 0.7rem;">Используйте существующую переменную или создайте новую через действие <strong>setVariables</strong></div>
        `;
            dropdown.appendChild(noResults);
        }
    }

    // Show dropdown on focus
    input.onfocus = () => {
        renderRouterConditionVariables(input.value);
        dropdown.style.display = 'block';
    };

    // Filter on input
    input.oninput = () => {
        renderRouterConditionVariables(input.value);
        dropdown.style.display = 'block';
    };

    // Hide dropdown on blur (with delay to allow clicks)
    input.onblur = () => {
        setTimeout(() => {
            dropdown.style.display = 'none';
            // Normalize value on blur (add braces if not custom format)
            const currentValue = input.value.trim();
            if (currentValue) {
                onChange('{' + currentValue + '}');
            }
        }, 200);
    };

    // Hide dropdown on Escape
    input.onkeydown = (e) => {
        if (e.key === 'Escape') {
            dropdown.style.display = 'none';
            input.blur();
        }
    };

    return container;
}

/**
 * Отрисовывает интерфейс для ДВУХ типов правил Триггера.
 */
function renderSidebarTrigger() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData || blockData.type !== 'trigger') return;

    const container = document.getElementById('editBlockConditions');
    container.innerHTML = '';

    if (!blockData.conditions) blockData.conditions = [];

    // One trigger block holds one type of conditions: waiting or reminders
    const hasAbsolute = blockData.conditions.some(c => c.rule_type === 'absolute');
    const hasRelative = blockData.conditions.some(c => c.rule_type !== 'absolute');
    document.getElementById('addRelativeCondition').disabled = hasAbsolute;
    document.getElementById('addReminderCondition').disabled = hasRelative;

    const typeHint = document.createElement('div');
    if (hasAbsolute && hasRelative) {
        // Blocks saved before the types were separated
        typeHint.className = 'alert alert-warning small p-2 mb-2';
        typeHint.textContent = 'В этом блоке смешаны «Ожидание» и «Напомнить» — ожидания могут не сработать. Оставьте один тип, а второй вынесите в отдельный триггер.';
    } else {
        typeHint.className = 'form-text mb-2';
        typeHint.textContent = 'В одном триггере — условия только одного типа: «Ожидание» или «Напомнить». Для второго типа создайте отдельный триггер.';
    }
    container.appendChild(typeHint);

    blockData.conditions.forEach((condition, index) => {
        const group = document.createElement('div');
        group.className = 'border rounded p-3 mb-2 d-flex align-items-center condition-drag-item';
        group.dataset.conditionIndex = index;

        let conditionHtml = '';

        if (condition.rule_type === 'absolute') {
            // РИСУЕМ "АБСОЛЮТНОЕ" ПРАВИЛО
            conditionHtml = `
            <div class="input-group input-group-sm">
                <span class="input-group-text">Напомнить за</span>
                <input type="number" class="form-control offset-value" min="1" value="${condition.offset_value || 1}">
                <select class="form-select offset-unit">
                    <option value="minutes" ${condition.offset_unit === 'minutes' ? 'selected' : ''}>минут</option>
                    <option value="hours" ${condition.offset_unit === 'hours' ? 'selected' : ''}>часов</option>
                    <option value="days" ${condition.offset_unit === 'days' ? 'selected' : ''}>дней</option>
                </select>
                <select class="form-select offset-direction">
                    <option value="before" ${condition.offset_direction === 'before' ? 'selected' : ''}>ДО</option>
                    <option value="after" ${condition.offset_direction === 'after' ? 'selected' : ''}>ПОСЛЕ</option>
                </select>
            </div>
            <div class="d-flex align-items-start gap-1 mt-2">
                <span class="input-group input-group-sm w-auto"><span class="input-group-text">даты из переменной</span></span>
                <div class="date-variable-slot" style="flex: 1;"></div>
                <button class="btn btn-sm btn-outline-danger delete-condition-btn" title="Удалить условие"><i class="fa-solid fa-times"></i></button>
            </div>
        `;
        } else {
            // РИСУЕМ "ОТНОСИТЕЛЬНОЕ" ПРАВИЛО
            const timeValue = condition.time_value || 0;
            const timeUnit = condition.time_unit || 'hours';
            conditionHtml = `
            <div class="input-group input-group-sm">
                <span class="input-group-text">Отправить через</span>
                <input type="number" class="form-control time-value" min="0" value="${timeValue}">
                <select class="form-select time-unit">
                    <option value="minutes" ${timeUnit === 'minutes' ? 'selected' : ''}>минут</option>
                    <option value="hours" ${timeUnit === 'hours' ? 'selected' : ''}>часов</option>
                    <option value="days" ${timeUnit === 'days' ? 'selected' : ''}>дней</option>
                </select>
                <button class="btn btn-outline-danger delete-condition-btn" title="Удалить условие"><i class="fa-solid fa-times"></i></button>
            </div>
        `;
        }

        group.innerHTML = `${conditionDragHandleHtml}<div class="flex-grow-1" style="min-width: 0;">${conditionHtml}</div>`;
        container.appendChild(group);

        // --- Привязка событий ---
        group.querySelector('.delete-condition-btn').onclick = function() {
            const currentBlock = blocks.find(b => b.id == currentEditingBlockId);
            if (currentBlock && currentBlock.conditions) {
                currentBlock.conditions.splice(index, 1);
            }
            renderSidebarTrigger();
            updateBlockOutputs(document.getElementById(String(currentBlock.id)), currentBlock);
            saveAllBlocks();
        };

        if (condition.rule_type === 'absolute') {
            group.querySelector('.offset-value').oninput = function() {
                condition.offset_value = parseInt(this.value, 10);
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
            group.querySelector('.offset-unit').onchange = function() {
                condition.offset_unit = this.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
            group.querySelector('.offset-direction').onchange = function() {
                condition.offset_direction = this.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
            // Booking dates as presets, plus any variable or {= expression}, like in the router
            const datePresets = {};
            for (const groupName in triggerAvailableDateVariables) {
                for (const varName in triggerAvailableDateVariables[groupName]) {
                    datePresets[varName] = { label: triggerAvailableDateVariables[groupName][varName], group: groupName };
                }
            }
            group.querySelector('.date-variable-slot').appendChild(createVariableAutocomplete(
                condition.date_variable || '',
                (newVariable) => {
                    condition.date_variable = newVariable;
                    updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                    saveAllBlocks();
                },
                datePresets,
                // Hide what is known not to be a date: aggregates, registry variables without is_date and scenario
                // settings whose text may not be a date (may_be_date, see scenarioController).
                // Variables set by actions (no `source`) stay: their values are unknown here.
                // Also hidden: anything based on "now" ({date} etc.), which would never be in the future
                (varData, varKey) => !(varKey in aggVariables)
                    && !['{date}', '{datetime}', '{time}', '{weekday}'].includes(varKey)
                    && !(varData.source && !varData.is_date)
                    && !(varData.group === 'Настройки сценария' && !varData.may_be_date)
            ));
        } else {
            group.querySelector('.time-value').oninput = function() {
                condition.time_value = parseInt(this.value, 10) || 0;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
            group.querySelector('.time-unit').onchange = function() {
                condition.time_unit = this.value;
                updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
                saveAllBlocks();
            };
        }
    });
}

// Функция для добавления медиа
function renderMediaEditor(mediaUrlOrBlockData) {
    const previewContainer = document.getElementById('mediaPreviewContainer');
    // const previewImage = document.getElementById('mediaPreview');
    const urlInput = document.getElementById('editBlockMediaUrl');

    // Handle both old calls (just URL) and new calls (full block data)
    let mediaUrl = null;
    let mediaType = 'photo';
    let blockData = null;
    document.getElementById('uploadStatus').textContent = 'Максимальный размер файла: 50МБ. (как для загрузки, так и для URL)';

    if (typeof mediaUrlOrBlockData === 'string') {
        // Old style: just URL passed
        mediaUrl = mediaUrlOrBlockData;
    } else if (mediaUrlOrBlockData && typeof mediaUrlOrBlockData === 'object') {
        // New style: block data passed
        blockData = mediaUrlOrBlockData;
        mediaUrl = blockData.media_url;
        mediaType = blockData.media_type || 'photo';
    }

    // No media - hide preview
    if (!mediaUrl) {
        previewContainer.innerHTML = '';
        previewContainer.style.display = 'none';
        if (urlInput) urlInput.value = '';
        return;
    }

    // Show preview container
    previewContainer.style.display = 'block';
    if (urlInput) urlInput.value = mediaUrl;

    // Generate preview based on media type
    let previewHtml = '';

    switch (mediaType) {
        case 'photo':
        case 'animation':
            previewHtml = `
            <img id="mediaPreview" src="${mediaUrl}" alt="Предпросмотр" class="img-fluid rounded mb-2">
            <div class="d-grid">
                <button id="deleteMediaButton" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-2"></i>Удалить картинку
                </button>
            </div>
        `;
            break;

        case 'video':
            previewHtml = `
            <video controls class="w-100 rounded mb-2" style="max-height: 200px;">
                <source src="${mediaUrl}" type="video/mp4">
                Ваш браузер не поддерживает видео.
            </video>
            <div class="d-grid">
                <button id="deleteMediaButton" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-2"></i>Удалить видео
                </button>
            </div>
        `;
            break;

        case 'audio':
        case 'voice':
            const filename = blockData?.original_filename || 'Аудиофайл';
            previewHtml = `
            <div class="alert alert-info mb-2">
                <audio controls class="w-100">
                    <source src="${mediaUrl}" type="audio/mpeg">
                    Ваш браузер не поддерживает аудио.
                </audio>
                <div class="text-muted small mt-2">🎵 ${filename}</div>
            </div>
            <div class="d-grid">
                <button id="deleteMediaButton" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-2"></i>Удалить аудио
                </button>
            </div>
        `;
            break;

        case 'document':
            const docFilename = blockData?.original_filename || 'Документ';
            const fileSize = blockData?.file_size ? formatFileSize(blockData.file_size) : '';
            previewHtml = `
            <div class="alert alert-info mb-2">
                <i class="bi bi-file-earmark-pdf me-2"></i>
                <strong>${docFilename}</strong>
                ${fileSize ? `<br><small class="text-muted">${fileSize}</small>` : ''}
            </div>
            <div class="d-grid">
                <button id="deleteMediaButton" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-2"></i>Удалить документ
                </button>
            </div>
        `;
            break;

        default:
            // Fallback for unknown types - treat as image
            previewHtml = `
            <img id="mediaPreview" src="${mediaUrl}" alt="Предпросмотр" class="img-fluid rounded mb-2">
            <div class="d-grid">
                <button id="deleteMediaButton" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-2"></i>Удалить медиа
                </button>
            </div>
        `;
    }

    previewContainer.innerHTML = previewHtml;

    // Re-attach delete button handler (since we replaced the HTML)
    document.getElementById('deleteMediaButton').addEventListener('click', function() {
        if (currentEditingBlockId === null) return;
        const blockData = blocks.find(b => b.id == currentEditingBlockId);
        if (!blockData) return;

        // Clear all media fields
        delete blockData.media_id;
        delete blockData.media_url;
        delete blockData.media_type;

        renderMediaEditor(null);
        saveAllBlocks();
    });
}

// Обработчик для поля ввода URL
document.getElementById('editBlockMediaUrl').addEventListener('blur', function() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;

    const url = this.value.trim();

    if (url) {
        // Validate URL format
        if (!url.match(/^https?:\/\/.+/)) {
            alert('Пожалуйста, введите корректный URL (начинается с http:// или https://)');
            return;
        }

        // Register URL in media_library
        const formData = new FormData();
        formData.append('media_url', url);

        fetch('../../processing/scenarios/registerMediaUrl.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    blockData.media_id = data.media_id;
                    blockData.media_url = data.storage_url;
                    blockData.media_type = data.media_type;

                    renderMediaEditor(blockData);
                    saveAllBlocks();
                } else {
                    alert('Ошибка регистрации URL: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error registering media URL:', error);
                alert('Ошибка при регистрации URL');
            });
    } else {
        // Clear if empty - set to null explicitly
        blockData.media_id = null;
        blockData.media_url = null;
        blockData.media_type = null;

        // Also delete to remove from JSON
        delete blockData.media_id;
        delete blockData.media_url;
        delete blockData.media_type;

        console.log('Media cleared for block', currentEditingBlockId, 'Block data:', blockData);

        renderMediaEditor(null);
        saveAllBlocks();
    }
});

// Обработчик для кнопки удаления медиа
document.getElementById('deleteMediaButton').addEventListener('click', function() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;

    // Clear all media fields
    delete blockData.media_id;
    delete blockData.media_url;
    delete blockData.media_type;

    renderMediaEditor(null);
    saveAllBlocks();
});

// Обработчик для поля выбора файла
document.getElementById('uploadMediaInput').addEventListener('change', function(event) {
    if (currentEditingBlockId === null) return;
    const file = event.target.files[0];
    if (!file) return;

    const statusDiv = document.getElementById('uploadStatus');
    statusDiv.textContent = 'Загрузка...';
    uploadInProgress = true;

    const formData = new FormData();
    formData.append('mediaFile', file); // Changed from 'photoFile'
    formData.append('id_bot', currentBotId);

    fetch('../../processing/scenarios/uploadMedia.php', { // Changed endpoint
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                statusDiv.textContent = 'Загрузка успешна!';
                uploadInProgress = false;
                const blockData = blocks.find(b => b.id == currentEditingBlockId);
                if (blockData) {
                    // Store new media fields
                    blockData.media_id = data.media_id;
                    blockData.media_url = data.storage_url;
                    blockData.media_type = data.media_type;

                    renderMediaEditor(blockData); // This will still work for previews
                    saveAllBlocks();
                }

                // Clear input
                event.target.value = '';
            } else {
                throw new Error(data.message || 'Ошибка на сервере.');
            }
        })
        .catch(error => {
            statusDiv.textContent = 'Ошибка: ' + error.message;
            console.error('Ошибка загрузки:', error);
            // Re-enable autosave and persist edits made while the upload was running
            uploadInProgress = false;
            saveAllBlocks();
        });
});

// --- Управление кнопками в сайдбаре ---
function renderSidebarButtons() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;
    
    const container = document.getElementById('editBlockButtons');
    container.innerHTML = '';
    
    if (!blockData.buttons) blockData.buttons = [];
    
    const flatButtons = blockData.buttons.flat();
    
    // Track row position for warnings (single pass)
    let currentRowIndex = 0;
    let buttonsInCurrentRow = 0;
    
    flatButtons.forEach((btnData, index) => {
        // Calculate row position
        if (index === 0 || !btnData.starts_new_row) {
            buttonsInCurrentRow++;
        } else {
            currentRowIndex++;
            buttonsInCurrentRow = 1;
        }
        
        const group = document.createElement('div');
        group.className = 'input-group mb-2';
        
        // NEW ROW CHECKBOX (disabled for first button)
        const newRowCheckbox = document.createElement('input');
        newRowCheckbox.type = 'checkbox';
        newRowCheckbox.className = 'form-check-input me-2';
        newRowCheckbox.checked = btnData.starts_new_row || false;
        newRowCheckbox.disabled = (index === 0);
        newRowCheckbox.title = index === 0 ? 'Первая кнопка всегда начинает ряд' : 'Начать новый ряд';
        newRowCheckbox.style.marginTop = '8px';
        newRowCheckbox.onchange = () => {
            btnData.starts_new_row = newRowCheckbox.checked;
            rebuildButtonLayout(blockData);
        };
        
        const textInput = document.createElement('input');
        textInput.type = 'text';
        textInput.className = 'form-control';
        textInput.placeholder = 'Текст ответа';
        textInput.value = btnData.text || '';
        textInput.oninput = () => {
            btnData.text = textInput.value;
            updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
            saveAllBlocks();
        };
        
        const pointsLabel = document.createElement('span');
        pointsLabel.className = 'input-group-text points-label';
        pointsLabel.textContent = 'Балл';
        
        const pointsInput = document.createElement('input');
        pointsInput.type = 'text';
        pointsInput.className = 'form-control points-input';
        pointsInput.placeholder = '0 или {var}';
        pointsInput.value = btnData.points || 0;
        pointsInput.oninput = () => {
            const raw = pointsInput.value.trim();
            // Keep variable expressions as-is; resolved at click time on the backend
            btnData.points = raw.includes('{') ? raw : (parseInt(raw, 10) || 0);
            saveAllBlocks();
        };
        
        const deleteButtonBtn = document.createElement('button');
        deleteButtonBtn.className = 'btn btn-outline-danger';
        deleteButtonBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
        deleteButtonBtn.title = 'Удалить кнопку';
        deleteButtonBtn.onclick = () => {
            const allButtons = blockData.buttons.flat();
            const indexToRemove = allButtons.findIndex(btn => btn.uuid === btnData.uuid);
            
            if (indexToRemove > -1) {
                const wasStartingRow = allButtons[indexToRemove].starts_new_row;
                
                // Remove the button
                allButtons.splice(indexToRemove, 1);
                
                // If removed button was starting a row, transfer that flag to next button
                if (wasStartingRow && indexToRemove < allButtons.length) {
                    allButtons[indexToRemove].starts_new_row = true;
                }
        
                // Write flat array back as temporary structure
                if (allButtons.length === 0) {
                    blockData.buttons = [];
                } else {
                    blockData.buttons = [allButtons]; // Wrap in single row temporarily
                }
                
                rebuildButtonLayout(blockData);
            }
        };
        
        group.appendChild(newRowCheckbox);
        group.appendChild(textInput);
        group.appendChild(pointsLabel);
        group.appendChild(pointsInput);
        group.appendChild(deleteButtonBtn);
        container.appendChild(group);
        
        // WARNING MESSAGE: Show after 8th button in a row
        if (buttonsInCurrentRow === 8) {
            // Check if next button exists and is in same row
            const nextBtn = flatButtons[index + 1];
            if (nextBtn && !nextBtn.starts_new_row) {
                const warning = document.createElement('div');
                warning.className = 'alert alert-warning alert-sm mt-2 mb-2 py-1 px-2';
                warning.style.fontSize = '0.85rem';
                warning.innerHTML = '<i class="fa-solid fa-exclamation-triangle me-1"></i> <strong>Ограничение Telegram:</strong> не больше 8 кнопок в ряду. Следующая кнопка будет перенесена в новый ряд.';
                container.appendChild(warning);
            }
        }
    });
}

/**
 * Rebuilds button layout based on starts_new_row flags
 */
function rebuildButtonLayout(blockData) {
    const flatButtons = blockData.buttons.flat();
    
    if (flatButtons.length === 0) {
        blockData.buttons = [];
        renderSidebarButtons();
        updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
        saveAllBlocks();
        return;
    }

    let currentRowCount = 1;
    
    flatButtons.forEach((btn, index) => {
        // Set default for undefined (backward compatibility)
        if (btn.starts_new_row === undefined) {
            btn.starts_new_row = true;
        }
        
        // First button always starts row 1
        if (index === 0) {
            btn.starts_new_row = false;
            currentRowCount = 1;
        } else if (btn.starts_new_row) {
            currentRowCount = 1; // Reset counter for new row
        } else {
            currentRowCount++;
            // ENFORCE TELEGRAM LIMIT: Force new row if exceeding 8 buttons
            if (currentRowCount > 8) {
                btn.starts_new_row = true;
                currentRowCount = 1;
            }
        }
        
        // Renumber callback_data
        btn.callback_data = String(index + 1);
    });
    
    // Build rows based on starts_new_row flags
    const newRows = [];
    let currentRow = [];
    
    flatButtons.forEach((btn, index) => {
        if (index === 0 || !btn.starts_new_row) {
            currentRow.push(btn);
        } else {
            // Start new row
            if (currentRow.length > 0) {
                newRows.push(currentRow);
            }
            currentRow = [btn];
        }
    });
    
    // Don't forget the last row
    if (currentRow.length > 0) {
        newRows.push(currentRow);
    }
    
    blockData.buttons = newRows;
    
    renderSidebarButtons();
    updateBlockOutputs(document.getElementById(String(blockData.id)), blockData);
    saveAllBlocks();
    
    setTimeout(() => {
        const blockEl = document.getElementById(String(blockData.id));
        if (blockEl) jsp.revalidate(blockEl);
    }, 100);
}

document.getElementById('addSidebarButton').onclick = function() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData) return;
    
    if (!blockData.buttons) {
        blockData.buttons = [];
    }

    const newBtn = {
        uuid: 'btn_' + Date.now() + Math.random(),
        text: 'Новый ответ',
        callback_data: '',
        target: null,
        points: 0,
        starts_new_row: true 
    };

    const flatButtons = blockData.buttons.flat();
    flatButtons.push(newBtn);
    blockData.buttons = [flatButtons];
    rebuildButtonLayout(blockData);
};

/**
 * Отрисовывает стек действий и поля для их параметров.
 */
function renderActionStack() {
    if (currentEditingBlockId === null) return;
    const blockData = blocks.find(b => b.id == currentEditingBlockId);
    if (!blockData || !Array.isArray(blockData.actions)) {
        document.getElementById('actionStackList').innerHTML = '';
        return;
    }

    const container = document.getElementById('actionStackList');
    container.innerHTML = '';

    blockData.actions.forEach((action, index) => {
        const card = document.createElement('div');
        card.className = 'card bg-light mb-2 action-card';
        card.dataset.actionIndex = index;

        // ИЩЕМ ТОЧНОЕ СООТВЕТСТВИЕ по ДВУМ атрибутам: value И data-hook
        const actionOption = document.querySelector(`#selectNewAction option[value="${action.function}"][data-hook="${action.hook}"]`);
        // Если нашли - берем текст, если нет - показываем запасной вариант
        const actionName = actionOption ? actionOption.textContent : `${action.function} (${action.hook})`;

        let paramsHtml = '';

        switch (action.function) {

            case 'cancelBookingAction':
            case 'rescheduleBookingAction':
            case 'injectBookingStatus':
            case 'injectUserCounters': {
                let scheduleOptions = '<option value="">Выберите расписание...</option>';
                for (const scheduleId in availableSchedulesForActions) {
                    if (availableSchedulesForActions.hasOwnProperty(scheduleId)) {
                        const scheduleName = availableSchedulesForActions[scheduleId];
                        const isSelected = (String(action.params.schedule_id) === String(scheduleId)) ? 'selected' : '';
                        scheduleOptions += `<option value="${scheduleId}" ${isSelected}>${scheduleName}</option>`;
                    }
                }

                paramsHtml = `
                    <div>
                        <label class="form-label form-label-sm">Целевое расписание</label>
                        <select class="form-select form-select-sm" data-param-name="schedule_id">
                            ${scheduleOptions}
                        </select>
                        <small class="form-text text-muted">Укажите, к какому расписанию применяется действие.</small>
                    </div>
                `;
            }
            break;

            case 'checkScheduleSlots': {
                let scheduleOptions = '<option value="">Выберите расписание...</option>';
                for (const scheduleId in availableSchedulesForScenario) {
                    if (availableSchedulesForScenario.hasOwnProperty(scheduleId) && scheduleId !== '0') {
                        const isSelected = (String(action.params.schedule_id) === String(scheduleId)) ? 'selected' : '';
                        scheduleOptions += `<option value="${scheduleId}" ${isSelected}>${availableSchedulesForScenario[scheduleId]}</option>`;
                    }
                }

                paramsHtml = `
                    <div>
                        <label class="form-label form-label-sm">Расписание</label>
                        <select class="form-select form-select-sm" data-param-name="schedule_id">
                            ${scheduleOptions}
                        </select>
                        <small class="form-text text-muted">Только расписания, привязанные к этому сценарию. Число свободных мест записывается в <code>{booking_places_available}</code> под тегами всех блоков «Расписание» этого расписания и в <code>{booking_places_available_ID}</code> (ID расписания; в списке переменных — «Свободных мест: название») — по нему расписания можно сравнивать между собой независимо от тегов.</small>
                    </div>
                `;
            }
            break;

            case 'notifyAdmins':
                const destinationsString = Array.isArray(action.params.destinations)
                    ? action.params.destinations.join(', ')
                    : (action.params.destinations || '');

                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">Кому</label>
                    <input type="text" class="form-control form-control-sm" data-param-name="destinations" value="${destinationsString}">
                    <small class="form-text text-muted">chat_id через запятую. Группы: -100123 или -100123:42 (с thread). Личные чаты: 123456. Поддерживает переменные: {destinations}</small>
                </div>
                <div class="mb-2">
                    <label class="form-label form-label-sm">Текст сообщения</label>
                    <textarea class="form-control form-control-sm" data-param-name="message_template" rows="6">${action.params.message_template || ''}</textarea>
                    <small class="form-text text-muted">Доступны все переменные.</small>
                </div>
                `;
                break;

            case 'logToSpreadsheet':
                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">Spreadsheet ID или URL</label>
                    <input type="text" 
                        class="form-control form-control-sm" 
                        data-param-name="sheets_spreadsheet_id" 
                        value="${action.params.sheets_spreadsheet_id || ''}"
                        placeholder="Например: 1mmwJgV9ASBLZuGUZv39BfZsijVzhcxiuQWEWyscW2u4 или полный URL">
                    <small class="form-text text-muted">ID таблицы Google Sheets или её URL</small>
                </div>
                <div class="mb-2">
                    <label class="form-label form-label-sm">Sheet ID или Название листа</label>
                    <input type="text" 
                        class="form-control form-control-sm" 
                        data-param-name="sheets_sheet_id" 
                        value="${action.params.sheets_sheet_id || ''}"
                        placeholder="Например: Лист1 или Sheet1">
                    <small class="form-text text-muted">Название листа</small>
                </div>
                <div class="mb-2">
                    <label class="form-label form-label-sm">Колонки</label>
                    <div class="columns-container" data-action-index="${index}">
                        ${(action.params.columns || []).map((val, colIndex) => `
                        <div class="mb-2 column-row input-group input-group-sm" data-col-index="${colIndex}">
                            <input type="text" class="form-control form-control-sm col-value" value="${escapeHtml(String(val))}" placeholder="Например: {first_name} или статичный текст">
                            <button type="button" class="btn btn-outline-danger delete-col-btn"><i class="fa-solid fa-times"></i></button>
                        </div>
                        `).join('')}
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm add-col-btn" data-action-index="${index}">
                        <i class="fa-solid fa-plus me-1"></i>Добавить колонку
                    </button>
                    <small class="form-text text-muted d-block mt-1">
                        Каждое поле — отдельная колонка в этой же строке, по порядку.
                        Поддерживает все переменные, например: <code>{first_name}</code>, <code>{attempt_count}</code>;
                        и тэги в формате <code>{tag:variable}</code>.
                    </small>
                </div>
            `;

                // Attach event listeners after render
                setTimeout(() => initLogToSpreadsheetColumnsListeners(index), 100);
                break;

            case 'setVariables':
                // Build variables HTML
                let variablesHtml = '';
                const variables = action.params.variables || {};
                for (const [key, value] of Object.entries(variables)) {
                    variablesHtml += `
                    <div class="mb-2 variable-row input-group input-group-sm" data-var-key="${key}">
                            <input type="text" class="form-control form-control-sm var-key" value="${key}" placeholder="variable или tag:variable">
                            <input type="text" class="form-control form-control-sm var-value" value="${escapeHtml(String(value))}" placeholder="значение">
                            <button type="button" class="btn btn-outline-danger delete-var-btn"><i class="fa-solid fa-times"></i></button>
                    </div>
                `;
                }

                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">Переменные</label>
                    <small class="form-text text-muted d-block mb-2">
                        Установите переменные для этого пользователя (в том числе и настройки сценария).<br/>
                        <strong>Синтаксис:</strong><br>
                        • <code>variable_name</code> - использует тег блока или 'default'<br>
                        • <code>tag:variable_name</code> - явно указывает тег<br>
                        <strong>Примеры:</strong> <code>manager_email</code>, <code>quiz_1:score</code>, <code>vip:discount</code>
                    </small>
                    <div class="variables-container" data-action-index="${index}">
                        ${variablesHtml}
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm add-var-btn" data-action-index="${index}">
                        <i class="fa-solid fa-plus me-1"></i>Добавить переменную
                    </button>
                </div>
            `;

                // Attach event listeners after render
                setTimeout(() => initSetVariablesListeners(index), 100);
                break;

            case 'calculateAndShowResults':
                paramsHtml = `<div class="verdict-editor-container"></div>`;
                break;

            case 'assessQuestionnaireWithAi':
                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">AI Model</label>
                    <select class="form-select form-select-sm" data-param-name="model">
                        <option value="">Выберите модель...</option>
                        <option value="gemini-3.8-flash" ${action.params.model === 'gemini-3.8-flash' ? 'selected' : ''}>Gemini-3.8-flash</option>
                        <option value="gemini-3.5-flash" ${(action.params.model || 'gemini-3.5-flash') === 'gemini-3.5-flash' ? 'selected' : ''}>Gemini-3.5-flash</option>
                        <option value="gpt-3.5-turbo" ${action.params.model === 'gpt-3.5-turbo' ? 'selected' : ''} disabled>GPT-3.5 Turbo</option>
                        <option value="claude-sonnet" ${action.params.model === 'claude-sonnet' ? 'selected' : ''} disabled>Claude Sonnet</option>
                    </select>
                </div>
                <div>
                    <label class="form-label form-label-sm">Системные инструкции</label>
                    <textarea class="form-control form-control-sm" 
                            rows="4" 
                            data-param-name="system_prompt" 
                            placeholder="Например: Вы кадровик-эксперт ...">${action.params.system_prompt || ''}</textarea>
                    <small class="form-text text-muted">Инструкции для искусственного интеллекта.</small>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" 
                        data-param-name="detect_ai_generated"
                        id="detect_ai_generated_${index}"
                        ${action.params.detect_ai_generated ? 'checked' : ''}>
                    <label class="form-check-label small" for="detect_ai_generated_${index}">
                        Определять AI-сгенерированные ответы (только свободный текст ≥15 слов)
                    </label>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" 
                        data-param-name="count_tokens"
                        id="count_tokens_${index}"
                        ${action.params.count_tokens ? 'checked' : ''}>
                    <label class="form-check-label small" for="count_tokens_${index}">
                        Посчитать токены в запросе (для отладки и оптимизации)
                    </label>
                </div>
            `;
                break;

            case 'saveDialogQuestion':
                paramsHtml = `<small class="form-text text-muted">Сохраняет ввод пользователя как переменную <code>ai_dialog_{block_id}_question</code>. Не влияет на историю и баллы.</small>`;
                break;

            case 'commandEntry':
                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">Команда</label>
                    <select class="form-select form-select-sm mb-1 command-select">
                        <option value="">Загрузка команд из BotFather...</option>
                    </select>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">/</span>
                        <input type="text" class="form-control" data-param-name="command" value="${escapeHtml(normalizeCommand(action.params.command))}" placeholder="help">
                    </div>
                    <small class="form-text text-muted">Выберите команду, зарегистрированную в BotFather, или впишите свою. Команда в личном чате переводит пользователя на этот блок. Блок, где он был, — <code>{previous_state}</code>. Как вернуть его обратно, см. <a href="../../controllers/help/helpController.php#commands-scenario" target="_blank">справку</a>.</small>
                </div>
                `;
                break;

            case 'keepMessage':
                paramsHtml = `<small class="form-text text-muted">Сообщение блока остаётся в чате, следующие блоки отправляются новыми сообщениями.</small>`;
                break;

            case 'forwardUserMessage':
                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">Кому</label>
                    <input type="text" class="form-control form-control-sm" data-param-name="destinations" value="${action.params.destinations || ''}">
                    <small class="form-text text-muted">Группы: -100123 или -100123:42 (с thread), через запятую. Пусто — «Куда пересылать сообщения пользователей» из настроек сценария, если и там пусто — «Группы для уведомлений».</small>
                </div>
                `;
                break;

            case 'applicationPassed':
            case 'applicationFailed': {
                const passedLabel = action.function === 'applicationPassed' ? 'true (одобрена)' : 'false (провалена)';
                paramsHtml = `
                <div class="mb-2">
                    <small class="form-text text-muted d-block mb-2">
                        Устанавливает переменную <code>application_passed = ${passedLabel}</code> для указанного тега.
                        Если тег не указан — используется тег блока.
                    </small>
                    <label class="form-label form-label-sm">Тег (необязательно)</label>
                    <input type="text" class="form-control form-control-sm" data-param-name="tag"
                        value="${action.params.tag || ''}" placeholder="Например: quiz_1 (оставьте пустым для тега блока)">
                </div>
                `;
            }
            break;

            case 'askAiDialog':
                paramsHtml = `
                <div class="mb-2">
                    <label class="form-label form-label-sm">AI Model</label>
                    <select class="form-select form-select-sm" data-param-name="model">
                        <option value="">Выберите модель...</option>
                        <option value="gemini-3.8-flash" ${action.params.model === 'gemini-3.8-flash' ? 'selected' : ''}>Gemini-3.8-flash</option>
                        <option value="gemini-3.5-flash" ${(action.params.model || 'gemini-3.5-flash') === 'gemini-3.5-flash' ? 'selected' : ''}>Gemini-3.5-flash</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label form-label-sm">Промпт (знания + вопрос через переменную)</label>
                    <textarea class="form-control form-control-sm" 
                            data-param-name="system_prompt" 
                            rows="10"
                            placeholder="Вы — помощник компании [Название]. Отвечайте на вопросы кандидатов строго на основе информации ниже. Если ответа нет в тексте — так и скажите, не придумывайте.&#10;&#10;=== ИНФОРМАЦИЯ О КОМПАНИИ ===&#10;[Вставьте сюда текст: условия работы, зарплата, требования, адрес и т.д.]&#10;&#10;{ai_dialog_42_question}">${action.params.system_prompt || ''}</textarea>
                    <small class="form-text text-muted">
                        Укажите <code>{ai_dialog_[block_id]_question}</code>, чтобы выбрать, на какой вопрос отвечать.
                        В промпт вопрос не подставляется: ИИ получает его отдельным сообщением вместе с историей диалога.
                        Строка, где есть только переменная, удаляется, поэтому не пишите над ней заголовок вроде «Вопрос кандидата:» — он останется пустым.
                        Лучше поставить переменную отдельной строкой в конце промпта.
                        Ответ сохраняется в <code>{ai_dialog_[block_id]_answer}</code>.
                    </small>
                </div>
                `;
                break;
            case 'generateAndShowQuestionnaire':
                const isSaveToSheetsChecked = action.params.save_to_sheets || false;
                paramsHtml = `
                <div class="mb-2">
                    <div class="form-check">
                        <input class="form-check-input" 
                            type="checkbox" 
                            data-param-name="save_to_sheets" 
                            id="saveToSheets_${index}"
                            ${isSaveToSheetsChecked ? 'checked' : ''}>
                        <label class="form-check-label" for="saveToSheets_${index}">
                            Сохранить в Google Spreadsheets
                        </label>
                    </div>
                </div>
                <div class="sheets-settings-container" style="display: ${isSaveToSheetsChecked ? 'block' : 'none'};">
                    <div class="mb-2">
                        <label class="form-label form-label-sm">Spreadsheet ID или URL</label>
                        <input type="text" 
                            class="form-control form-control-sm" 
                            data-param-name="sheets_spreadsheet_id" 
                            value="${action.params.sheets_spreadsheet_id || ''}"
                            placeholder="Например: 1mmwJgV9ASBLZuGUZv39BfZsijVzhcxiuQWEWyscW2u4 или https://docs.google.com/spreadsheets/d/1mmwJgV9ASBLZuGUZv39BfZsijVzhcxiuQWEWyscW2u4/edit">
                        <small class="form-text text-muted">ID таблицы Google Sheets или его URL</small>
                    </div>
                    <div class="mb-2">
                        <label class="form-label form-label-sm">Sheet ID или Название листа</label>
                        <input type="text" 
                            class="form-control form-control-sm" 
                            data-param-name="sheets_sheet_id" 
                            value="${action.params.sheets_sheet_id || ''}"
                            placeholder="Например: Лист1 или Sheet1">
                        <small class="form-text text-muted">Название листа</small>
                    </div>
                </div>
            `;
                break;

            case 'saveUserAnswer':
                const isAiAssessChecked = action.params.ai_assess_flag || false;
                paramsHtml = `
                <div class="mb-2">
                    <div class="form-check">
                        <input class="form-check-input" 
                            type="checkbox" 
                            data-param-name="ai_assess_flag" 
                            id="aiAssessFlag_${index}"
                            ${isAiAssessChecked ? 'checked' : ''}>
                        <label class="form-check-label" for="aiAssessFlag_${index}">
                            Включить в AI оценку
                        </label>
                    </div>
                </div>
                <div class="mb-2 ai-prompt-container" style="display: ${isAiAssessChecked ? 'block' : 'none'};">
                    <label class="form-label form-label-sm">
                        Индивидуальный промпт для AI (необязательно)
                    </label>
                    <textarea class="form-control form-control-sm" 
                            data-param-name="ai_assess_prompt" 
                            rows="8"
                            placeholder="Дополнительные инструкции для оценки этого вопроса...">${action.params.ai_assess_prompt || ''}</textarea>
                    <small class="form-text text-muted">
                        Если указан, AI получит эти инструкции при оценке данного вопроса
                    </small>
                </div>
            `;
                break;

            default:
                paramsHtml = '';
                break;
        }

        card.innerHTML = `
        <div class="card-body p-2">
            <div class="d-flex justify-content-between align-items-center">
                <span class="action-name">${actionName}</span>
                <div class="action-controls">
                    <button class="btn btn-sm btn-outline-secondary move-up-btn" title="Поднять">↑</button>
                    <button class="btn btn-sm btn-outline-secondary move-down-btn" title="Опустить">↓</button>
                    <button class="btn btn-sm btn-outline-danger remove-action-btn" title="Удалить"><i class="fa-solid fa-times"></i></button>
                </div>
            </div>
            <div class="action-params mt-2 border-top pt-2">${paramsHtml}</div> 
        </div>
    `;

        container.appendChild(card);

        if (action.function === 'calculateAndShowResults') {
            const verdictContainer = card.querySelector('.verdict-editor-container');
            renderVerdictEditorForAction(verdictContainer, action);
        }
        if (action.function === 'commandEntry') {
            initCommandSelect(card, blockData.id);
        }
    });
}

// "/Help" и "help" - одна и та же команда (так же сравнивает FSM_states::getCommandBlock)
function normalizeCommand(command) {
    return String(command || '').trim().replace(/^\/+/, '').toLowerCase();
}

let registeredCommandsRequest = null; // Один запрос к Telegram на загрузку страницы (после ошибки - заново)

function loadRegisteredCommands() {
    if (!registeredCommandsRequest) {
        registeredCommandsRequest = fetch(`../../processing/scenarios/registeredCommands.php?id_scenario=${currentScenarioId}`)
            .then(response => response.json())
            .catch(() => ({ status: 'error', message: 'Не удалось загрузить команды' }))
            .then(data => {
                if (data.status !== 'success') registeredCommandsRequest = null;
                return data;
            });
    }
    return registeredCommandsRequest;
}

/**
 * Список команд в карточке «Вход по команде». Выбор вписывает команду в поле под списком, хранится значение поля.
 */
async function initCommandSelect(card, blockId) {
    const select = card.querySelector('.command-select');
    const input = card.querySelector('[data-param-name="command"]');
    const data = await loadRegisteredCommands();

    select.innerHTML = '';
    if (data.status !== 'success' || data.commands.length === 0) {
        select.add(new Option(data.message || 'В BotFather нет команд для сценария', ''));
        select.disabled = true;
        return;
    }

    // Команда ведёт на первый блок с ней, поэтому занятую другим блоком выбрать нельзя
    const usedIn = {};
    blocks.forEach(b => {
        if (b.id == blockId || !Array.isArray(b.actions)) return;
        b.actions.forEach(a => {
            if (a.function === 'commandEntry') usedIn[normalizeCommand(a.params && a.params.command)] = b.id;
        });
    });

    select.add(new Option('Выберите команду...', ''));
    data.commands.forEach(item => {
        const usedNote = usedIn[item.command] !== undefined ? ` (уже в блоке ${usedIn[item.command]})` : '';
        const option = new Option(`/${item.command} — ${item.description}${usedNote}`, item.command);
        option.disabled = usedNote !== '';
        select.add(option);
    });

    const syncSelect = () => {
        select.value = normalizeCommand(input.value);
        if (select.selectedIndex === -1) select.value = ''; // нет в BotFather
    };
    syncSelect();
    input.addEventListener('input', syncSelect);
    select.addEventListener('change', () => {
        if (!select.value) return;
        input.value = select.value;
        input.dispatchEvent(new Event('input', { bubbles: true })); // сохраняет handleActionParamChange
    });
}

/**
 * Отрисовывает редактор вердиктов внутри карточки действия.
 * @param {HTMLElement} container - Контейнер, куда вставлять редактор.
 * @param {object} action - Объект действия, у которого есть params.verdicts.
 */
function renderVerdictEditorForAction(container, action) {
    // Убеждаемся, что у действия есть массив для вердиктов в параметрах
    if (!action.params.verdicts) {
        action.params.verdicts = [];
    }

    let verdictsHtml = `
    <h6>Настройка вердиктов</h6>
    <small class="form-text text-muted mb-2 d-block">
        Задайте диапазоны баллов и текст.
    </small>
    <div class="verdict-list-container">
`;

    action.params.verdicts.forEach((verdict, index) => {
        verdictsHtml += `
        <div class="input-group input-group-sm mb-2" data-verdict-index="${index}">
            <span class="input-group-text">От</span>
            <input type="number" class="form-control verdict-score-from" placeholder="Балл" value="${verdict.from || 0}">
            <span class="input-group-text">Текст</span>
            <input type="text" class="form-control verdict-text" placeholder="Текст вердикта" value="${verdict.text || ''}">
            <button class="btn btn-outline-danger delete-verdict-btn" title="Удалить вердикт"><i class="fa-solid fa-times"></i></button>
        </div>
    `;
    });

    verdictsHtml += `
    </div>
    <button class="btn btn-sm btn-outline-primary mt-2 add-verdict-btn">+ Добавить вердикт</button>
`;

    container.innerHTML = verdictsHtml;
}

/**
 * Copy selected blocks to clipboard
 */
async function copyBlocks() {
    let blocksToCopy;

    if (selectedBlocks.size > 0) {
        // Copy selected blocks
        blocksToCopy = blocks.filter(b => selectedBlocks.has(b.id));
    } else {
        // Should not happen, but fallback
        return;
    }

    if (blocksToCopy.length === 0) {
        return;
    }

    // Deep clone to avoid reference issues
    const clonedBlocks = JSON.parse(JSON.stringify(blocksToCopy));

    // Create clipboard data with metadata
    const clipboardData = {
        version: 1,
        source_scenario: currentScenarioId,
        timestamp: Date.now(),
        blocks: clonedBlocks
    };

    const jsonString = JSON.stringify(clipboardData);

    // Try Clipboard API first
    try {
        await navigator.clipboard.writeText(jsonString);
        showToast(`Скопировано блоков: ${blocksToCopy.length}`, 'success');
    } catch (err) {
        // Fallback to sessionStorage
        sessionStorage.setItem('copiedBlocks', jsonString);
        showToast(`Скопировано блоков: ${blocksToCopy.length} (только в этой вкладке)`, 'warning');
    }
}

/**
 * Paste blocks from clipboard at specified position
 */
async function pasteBlocks(x, y) {
    let clipboardData;

    // Try Clipboard API first
    try {
        const text = await navigator.clipboard.readText();
        clipboardData = JSON.parse(text);
    } catch (err) {
        // Fallback to sessionStorage
        const stored = sessionStorage.getItem('copiedBlocks');
        if (!stored) {
            showToast('Нечего вставлять', 'warning');
            return;
        }
        clipboardData = JSON.parse(stored);
    }

    // Validate clipboard data
    if (!clipboardData || !clipboardData.blocks || !Array.isArray(clipboardData.blocks)) {
        showToast('В буфере обмена нет блоков сценария', 'error');
        return;
    }

    insertBlocks(clipboardData.blocks, x, y);
}

/**
 * Insert copies of blocks at (x, y) with new ids: links between them are remapped, links outside are cleared.
 * Used by paste and by "Вставить шаблон".
 */
function insertBlocks(sourceBlocks, x, y) {
    // Calculate offset for positioning
    if (sourceBlocks.length === 0 || viewOnly) return;

    // Find bounding box of source blocks
    const minX = Math.min(...sourceBlocks.map(b => b.x));
    const minY = Math.min(...sourceBlocks.map(b => b.y));

    // Create ID mapping for remapping references.
    // Keys are strings: targets come as numbers, numeric strings or 'start' (the start block)
    const idMap = new Map();
    const remap = target => idMap.get(String(target));
    const newBlocks = [];

    // First pass: Create new blocks with new IDs
    sourceBlocks.forEach(sourceBlock => {
        blockCount++;
        const newId = blockCount;
        idMap.set(String(sourceBlock.id), newId);

        // Deep clone the block
        const newBlock = JSON.parse(JSON.stringify(sourceBlock));
        newBlock.id = newId;

        // Adjust position relative to paste location
        newBlock.x = x + (sourceBlock.x - minX);
        newBlock.y = y + (sourceBlock.y - minY);

        // Clear all targets (will remap internal connections in second pass)
        newBlock.target = null;
        if (newBlock.target_else) newBlock.target_else = null;

        // Regenerate UUIDs for buttons
        if (newBlock.buttons) {
            newBlock.buttons = newBlock.buttons.map(row =>
                row.map(btn => ({
                    ...btn,
                    uuid: 'btn_' + Date.now() + Math.random(),
                    target: null // Clear target, will remap if internal
                }))
            );
        }

        // Regenerate UUIDs for conditions (router/trigger)
        if (newBlock.conditions) {
            const gidMap = new Map(); // old group_id → new group_id
            newBlock.conditions = newBlock.conditions.map(cond => {
                const newCond = {
                    ...cond,
                    uuid: 'cond_' + Date.now() + Math.random(),
                    target: null
                };
                // Remap group_id — all conditions sharing a group_id get the same new one
                if (cond.group_id) {
                    if (!gidMap.has(cond.group_id)) {
                        gidMap.set(cond.group_id, 'g_' + Date.now() + '_' + Math.random().toString(36).slice(2));
                    }
                    newCond.group_id = gidMap.get(cond.group_id);
                }
                return newCond;
            });
        }

        newBlocks.push(newBlock);
    });

    // Second pass: Remap internal connections
    newBlocks.forEach((newBlock, index) => {
        const sourceBlock = sourceBlocks[index];

        // Remap main target if it was internal
        if (remap(sourceBlock.target)) {
            newBlock.target = remap(sourceBlock.target);
        }

        // Remap target_else if it was internal
        if (remap(sourceBlock.target_else)) {
            newBlock.target_else = remap(sourceBlock.target_else);
        }

        // Remap button targets if they were internal
        if (newBlock.buttons && sourceBlock.buttons) {
            newBlock.buttons.forEach((row, rowIdx) => {
                row.forEach((btn, btnIdx) => {
                    const srcBtnTarget = sourceBlock.buttons[rowIdx][btnIdx].target;
                    if (remap(srcBtnTarget)) {
                        btn.target = remap(srcBtnTarget);
                    }
                });
            });
        }

        // Remap condition targets if they were internal
        if (newBlock.conditions && sourceBlock.conditions) {
            newBlock.conditions.forEach((cond, condIdx) => {
                const srcCondTarget = sourceBlock.conditions[condIdx].target;
                if (remap(srcCondTarget)) {
                    cond.target = remap(srcCondTarget);
                }
            });
        }
    });

    // Add new blocks to canvas (each block restores its own connections)
    newBlocks.forEach(block => {
        blocks.push(block);
        addBlockToDOM(block);
    });

    // Select the newly pasted blocks
    clearSelection();
    newBlocks.forEach(block => selectBlock(block.id));

    // Save
    saveAllBlocks();

    showToast(`Вставлено блоков: ${newBlocks.length}`, 'success');
}

/**
 * Duplicate selected blocks (paste at offset location)
 */
async function duplicateBlocks() {
    if (selectedBlocks.size === 0) return;

    // First, copy the selected blocks to clipboard
    await copyBlocks();

    const blocksToDuplicate = blocks.filter(b => selectedBlocks.has(b.id));
    const avgX = blocksToDuplicate.reduce((sum, b) => sum + b.x, 0) / blocksToDuplicate.length;
    const avgY = blocksToDuplicate.reduce((sum, b) => sum + b.y, 0) / blocksToDuplicate.length;

    // Paste 50px offset from original position
    pasteBlocks(avgX + 50, avgY + 50);
}

/**
 * "Вставить шаблон": pick a scenario from the "Шаблоны" tab and insert all its blocks at (x, y), like paste.
 * Without coordinates (button "+ Шаблон") inserts at the center of the viewport, like Ctrl+V.
 */
async function openTemplatePicker(x, y) {
    if (typeof x !== 'number') {
        const container = document.getElementById('canvasContainer');
        const rect = container.getBoundingClientRect();
        x = Math.round((container.scrollLeft + rect.width / 2) / currentScale / gridSize) * gridSize;
        y = Math.round((container.scrollTop + rect.height / 2) / currentScale / gridSize) * gridSize;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('templatePickerModal'));
    const list = document.getElementById('templatePickerList');
    list.innerHTML = '<div class="text-muted">Загрузка…</div>';
    modal.show();

    // ошибку списка показываем в окне: modal.hide() во время анимации открытия Bootstrap игнорирует
    let res;
    try {
        res = await fetchTemplates('');
    } catch (e) {
        list.innerHTML = '';
        const error = document.createElement('div');
        error.className = 'text-danger';
        error.textContent = e.message;
        list.append(error);
        return;
    }
    if (res.templates.length === 0) {
        list.innerHTML = '<div class="text-muted">Во вкладке «Шаблоны» пока нет сценариев. Перенесите туда сценарий на странице сценариев.</div>';
        return;
    }

    list.replaceChildren(...res.templates.map(template => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'list-group-item list-group-item-action';
        btn.textContent = template.name;
        btn.addEventListener('click', async () => {
            list.querySelectorAll('button').forEach(b => b.disabled = true);
            let data;
            try {
                data = await fetchTemplates('?id_scenario=' + template.id_scenario);
            } catch (e) {
                showToast(e.message, 'error');
                return;
            } finally {
                modal.hide();
            }
            if (data.blocks.length === 0) {
                showToast('Шаблон пустой', 'warning');
                return;
            }
            insertBlocks(data.blocks, x, y);
        });
        return btn;
    }));
}

// GET to scenarioTemplates.php; throws Error with a message for the user on failure
async function fetchTemplates(query) {
    let res = null;
    try {
        res = await (await fetch('../../processing/scenarios/scenarioTemplates.php' + query)).json();
    } catch (e) {}
    if (res && res.status === 'success') return res;
    throw new Error((res && res.message) || 'Не удалось загрузить шаблоны');
}

// "Копировать": the whole scenario as the same JSON that downloadMyVersion() saves to a file
async function copyScenario() {
    try {
        await navigator.clipboard.writeText(JSON.stringify({ blocks: blocksForSave() }, null, 2));
        showToast(`Сценарий скопирован, блоков: ${blocks.length}`, 'success');
    } catch (e) {
        console.error('Не удалось скопировать сценарий:', e);
        showToast('Не удалось скопировать сценарий. Разрешите сайту доступ к буферу обмена', 'error');
    }
}

/**
 * "Заменить": all blocks of this scenario are replaced with the blocks of a file or pasted JSON, ids included
 * (paste on the canvas gives new ids). The field used last counts, the other one is cleared.
 * Only the draft changes: the bot gets the new blocks after "Опубликовать".
 */
function openReplaceModal() {
    if (viewOnly) return;
    const file = document.getElementById('replaceFile');
    const json = document.getElementById('replaceJson');
    const confirmButton = document.getElementById('replaceConfirm');
    const missing = document.getElementById('replaceMissing');
    let newBlocks = null;

    // text: содержимое поля source (файл или JSON); пустое — выбирать ещё нечего
    const check = (source, text) => {
        let error = null;
        newBlocks = null;
        if (text.trim()) {
            try {
                newBlocks = parseScenarioFile(text);
            } catch (e) {
                error = e.message;
            }
        }
        [file, json].forEach(el => {
            el.classList.toggle('is-invalid', el === source && !!error);
            el.classList.toggle('is-valid', el === source && !!newBlocks);
        });
        document.getElementById('replaceError').textContent = error || '';
        document.getElementById('replaceSummary').textContent = newBlocks ? 'JSON в порядке, блоков: ' + newBlocks.length : '';
        const newIds = new Set((newBlocks || []).map(b => String(b.id)));
        const lost = newBlocks ? blocks.filter(b => b.type !== 'comment' && !newIds.has(String(b.id))).map(b => b.id) : [];
        missing.classList.toggle('d-none', lost.length === 0);
        missing.textContent = `В новой версии нет блоков: ${lost.slice(0, 20).join(', ')}${lost.length > 20 ? ` и ещё ${lost.length - 20}` : ''}. ` +
            'Подписчики, которые остановились на них, после публикации не получат ответа на сообщение, пока не нажмут /start или кнопку.';
        confirmButton.disabled = !newBlocks;
    };

    document.getElementById('replaceCurrentCount').textContent = blocks.length;
    file.value = '';
    json.value = '';
    check(file, '');

    file.onchange = async () => {
        json.value = '';
        check(file, '');
        const picked = file.files[0];
        if (!picked) return;
        const text = await picked.text();
        if (file.files[0] === picked) check(file, text); // иначе, пока читали, выбрали другой файл или вставили JSON
    };
    json.oninput = () => {
        file.value = '';
        check(json, json.value);
    };
    confirmButton.onclick = () => replaceScenario(newBlocks);

    bootstrap.Modal.getOrCreateInstance(document.getElementById('replaceModal')).show();
}

// Blocks from the text of a scenario: {"blocks": [...]} or just [...]. Throws Error with a message for the user
function parseScenarioFile(text) {
    let data;
    try {
        data = JSON.parse(text);
    } catch (e) {
        throw new Error('Ошибка в JSON: ' + e.message);
    }
    const fileBlocks = Array.isArray(data) ? data : data && data.blocks;
    if (!Array.isArray(fileBlocks)) throw new Error('В JSON нет массива blocks: ожидается {"blocks": [...]}');

    const ids = new Set();
    fileBlocks.forEach(block => {
        const id = String(block?.id ?? '');
        if (id === '') throw new Error('В JSON есть блок без id');
        if (ids.has(id)) throw new Error(`В JSON несколько блоков с id ${id}`);
        ids.add(id);
    });
    if (!ids.has('start')) throw new Error('В JSON нет блока start: это не целый сценарий');
    return fileBlocks;
}

// Saves the new blocks and loads the page again, as if the scenario was opened anew
async function replaceScenario(newBlocks) {
    if (viewOnly) return;
    if (uploadInProgress) {
        showToast('Дождитесь загрузки файла в блок', 'warning');
        return;
    }
    const confirmButton = document.getElementById('replaceConfirm');
    confirmButton.disabled = true;
    // Старые блоки больше не сохраняем: автосохранение записало бы их поверх новых
    clearTimeout(window.saveTimeout);
    uploadInProgress = true;
    try {
        const response = await fetch('../../processing/scenarios/scenarioProc.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_scenario: currentScenarioId, blocks: newBlocks, editingToken: currentEditingToken })
        });
        const data = await response.json();
        if (response.status === 409) loseControl(data.editor); // управление забрали
        if (data.status !== 'success') throw new Error(data.message);
        leavingPage = true;
        location.reload();
    } catch (e) {
        console.error('Не удалось заменить сценарий:', e);
        uploadInProgress = false;
        confirmButton.disabled = false;
        if (hasUnsavedChanges && !viewOnly) saveAllBlocks();
        showToast('Сценарий не заменён. Повторите попытку', 'error');
    }
}

/**
 * Delete selected blocks
 */
function deleteSelectedBlocks() {
    if (selectedBlocks.size === 0) return;

    const count = selectedBlocks.size;
    const hasStart = selectedBlocks.has('start');

    if (hasStart) {
        showToast('Стартовый блок нельзя удалить', 'error');
        return;
    }

    if (!confirm(`Удалить выбранные блоки (${count})?`)) return;

    // Convert to array to avoid Set modification during iteration
    const blocksToDelete = Array.from(selectedBlocks);

    blocksToDelete.forEach(id => removeBlockData(id));
    redrawEntireCanvas();
    saveAllBlocks();

    clearSelection();
    showToast(`Удалено блоков: ${count}`, 'success');
}

function deleteBlock(id) {
    if (id === 'start') {
        alert("Стартовый блок нельзя удалить.");
        return;
    }

    removeBlockData(id);

    // Теперь, когда данные в порядке, полностью перерисовываем весь холст
    redrawEntireCanvas();

    // И сохраняем изменения
    saveAllBlocks();
}

/**
 * Удаляет блок и все ссылки на него из данных (без перерисовки).
 */
function removeBlockData(id) {
    // Удаляем сам блок из нашего массива данных
    blocks = blocks.filter(b => b.id != id);

    // Проходим по ВСЕМ оставшимся блокам и чистим любые ссылки на удаленный ID
    blocks.forEach(b => {
        // Для обычных блоков
        if (b.target == id) {
            b.target = null;
        }
        // Для кнопок
        if (b.buttons) {
            b.buttons.flat().forEach(btn => {
                if (btn.target == id) {
                    btn.target = null;
                }
            });
        }
        // Для роутера и триггера
        if (b.type === 'router' || b.type === 'trigger') {
            if (b.target_else == id) {
                b.target_else = null;
            }
            if (b.conditions) {
                b.conditions.forEach(cond => {
                    if (cond.target == id) {
                        cond.target = null;
                    }
                });
            }
        }
        // Для модуля «Расписание»: выходы «Нет свободных слотов», «Ошибка» и «Назад»
        if (b.no_slots_target == id) {
            b.no_slots_target = null;
        }
        if (b.error_target == id) {
            b.error_target = null;
        }
        if (b.back_target == id) {
            b.back_target = null;
        }
    });
}

/**
 * Полностью очищает холст и рисует все блоки и связи с нуля
 * на основе текущего состояния массива `blocks`.
 */
function redrawEntireCanvas() {
    // Приостанавливаем отрисовку, чтобы избежать мерцания
    jsp.setSuspendDrawing(true);

    // Удаляем все конечные точки и связи
    jsp.deleteEveryConnection();
    jsp.deleteEveryEndpoint();

    // Удаляем все DOM-элементы блоков с холста
    const canvas = document.getElementById('canvas');
    canvas.innerHTML = ''; // Самый простой способ

    // Рисуем все блоки заново
    blocks.forEach(block => addBlockToDOM(block));

    // Возобновляем отрисовку и просим все перерисовать
    jsp.setSuspendDrawing(false, true);
}

// Функция для заполнения выпадающего списка переменных
function populateTextEditorVariables() {
    const select = document.getElementById('insertVariableSelect');
    select.innerHTML = '<option value="">Выбрать переменную...</option>';

    // Group variables by group property (FLAT!)
    const grouped = {};
    for (const varKey in allVariables) {
        const varData = allVariables[varKey];
        const groupName = varData.group;

        if (!grouped[groupName]) grouped[groupName] = [];
        grouped[groupName].push({ key: varKey, label: varData.label });
    }

    // Render grouped dropdown
    for (const groupName in grouped) {
        const optgroup = document.createElement('optgroup');
        optgroup.label = groupName;

        grouped[groupName].forEach(v => {
            const option = document.createElement('option');
            option.value = v.key;
            option.textContent = v.label + ` (${v.key})`;
            optgroup.appendChild(option);
        });

        select.appendChild(optgroup);
    }

    // Populate agg variables select
    const aggSelect = document.getElementById('insertAggVariableSelect');
    aggSelect.innerHTML = '<option value="">Выбрать агрег. переменную...</option>';

    const aggGrouped = {};
    for (const varKey in aggVariables) {
        const varData = aggVariables[varKey];
        const groupName = varData.group;
        if (!aggGrouped[groupName]) aggGrouped[groupName] = [];
        aggGrouped[groupName].push({ key: varKey, label: varData.label });
    }

    for (const groupName in aggGrouped) {
        const optgroup = document.createElement('optgroup');
        optgroup.label = groupName;
        aggGrouped[groupName].forEach(v => {
            const option = document.createElement('option');
            option.value = v.key;
            option.textContent = v.label + ` (${v.key})`;
            optgroup.appendChild(option);
        });
        aggSelect.appendChild(optgroup);
    }
}

/**
 * Inserts selected variable into the last focused text field.
 * Falls back to #editBlockText if no field was focused yet or the focused one is gone (sidebar re-rendered).
 * @param {string} selectId - ID of the <select> element to read value from
 * @param {HTMLElement} [field] - Insert into this field instead of the last focused one
 */
function insertVariableIntoText(selectId = 'insertVariableSelect', field = null) {
    const select = document.getElementById(selectId);
    const target = field || (lastFocusedTextField?.isConnected ? lastFocusedTextField : document.getElementById('editBlockText'));
    const variableToInsert = select.value;

    if (!variableToInsert || !target) return;

    const start = target.selectionStart;
    const end = target.selectionEnd;
    const text = target.value;
    const newText = text.substring(0, start) + variableToInsert + text.substring(end);

    target.value = newText;
    target.focus();
    target.selectionEnd = start + variableToInsert.length;

    select.selectedIndex = 0;
    target.dispatchEvent(new Event('input', { bubbles: true }));
}

// Функция для добавления event listeners к действию setVariables
function initSetVariablesListeners(actionIndex) {
    const container = document.querySelector(`[data-action-index="${actionIndex}"] .variables-container`);
    const addBtn = document.querySelector(`[data-action-index="${actionIndex}"] .add-var-btn`);

    if (!container || !addBtn) return;

    // Add new variable row
    addBtn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'mb-2 variable-row input-group input-group-sm';
        row.innerHTML = `
            <input type="text" class="form-control form-control-sm var-key" placeholder="variable или tag:variable">
            <input type="text" class="form-control form-control-sm var-value" placeholder="значение">
            <button type="button" class="btn btn-outline-danger btn-sm delete-var-btn"><i class="fa-solid fa-times"></i></button>
        `;
        container.appendChild(row);
        updateVariablesParam();
    });

    // Delete variable row
    container.addEventListener('click', (e) => {
        if (e.target.closest('.delete-var-btn')) {
            e.target.closest('.variable-row').remove();
            updateVariablesParam();
        }
    });

    // Update on input change
    container.addEventListener('input', updateVariablesParam);

    // Update action params with current variables
    function updateVariablesParam() {
        const block = blocks.find(b => b.id == currentEditingBlockId);
        if (!block || !block.actions[actionIndex]) return;

        const action = block.actions[actionIndex];
        const rows = container.querySelectorAll('.variable-row');

        // Get old variables (before update)
        const oldVars = action.params.variables || {};

        // Get new variables (from UI)
        const newVars = {};
        rows.forEach(row => {
            const key = row.querySelector('.var-key').value.trim();
            const value = row.querySelector('.var-value').value;
            if (key) newVars[key] = value;
        });

        // Decrement count for removed variables (FLAT!)
        Object.keys(oldVars).forEach(key => {
            if (!newVars[key]) {
                const varName = key.includes(':') ? key.split(':', 2)[1] : key;
                const trimmedName = varName.trim();
                if (trimmedName.includes('{')) return;
                const varKey = '{' + trimmedName + '}';

                if (allVariables[varKey]) {
                    allVariables[varKey].count--;
                    if (allVariables[varKey].count <= 0) {
                        delete allVariables[varKey];
                    }
                }
            }
        });

        // Increment count for added variables (FLAT!)
        Object.keys(newVars).forEach(key => {
            if (!oldVars[key]) {
                const varName = key.includes(':') ? key.split(':', 2)[1] : key;
                const trimmedName = varName.trim();
                if (trimmedName.includes('{')) return;
                const varKey = '{' + trimmedName + '}';

                if (!allVariables[varKey]) {
                    allVariables[varKey] = {
                        label: trimmedName,
                        type: 'string',
                        count: 1,
                        group: 'Переменные из действий'
                    };
                } else {
                    allVariables[varKey].count++;
                }
            }
        });

        // Update action params
        action.params.variables = newVars;
        saveAllBlocks();
    }
}

// Функция для добавления event listeners к действию logToSpreadsheet
function initLogToSpreadsheetColumnsListeners(actionIndex) {
    const container = document.querySelector(`[data-action-index="${actionIndex}"] .columns-container`);
    const addBtn = document.querySelector(`[data-action-index="${actionIndex}"] .add-col-btn`);

    if (!container || !addBtn) return;

    // Add new column row
    addBtn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'mb-2 column-row input-group input-group-sm';
        row.innerHTML = `
            <input type="text" class="form-control form-control-sm col-value" placeholder="Например: {first_name} или статичный текст">
            <button type="button" class="btn btn-outline-danger btn-sm delete-col-btn"><i class="fa-solid fa-times"></i></button>
        `;
        container.appendChild(row);
        updateColumnsParam();
    });

    // Delete column row
    container.addEventListener('click', (e) => {
        if (e.target.closest('.delete-col-btn')) {
            e.target.closest('.column-row').remove();
            updateColumnsParam();
        }
    });

    // Update on input change
    container.addEventListener('input', updateColumnsParam);

    // Update action params with current columns
    function updateColumnsParam() {
        const block = blocks.find(b => b.id == currentEditingBlockId);
        if (!block || !block.actions[actionIndex]) return;

        const action = block.actions[actionIndex];
        action.params.columns = Array.from(container.querySelectorAll('.col-value')).map(input => input.value);
        saveAllBlocks();
    }
}

// Helper function to format file size
function formatFileSize(bytes) {
    if (!bytes || bytes === 0) return '';

    const kb = bytes / 1024;
    if (kb < 1024) return kb.toFixed(1) + ' KB';

    const mb = kb / 1024;
    return mb.toFixed(1) + ' MB';
}

// --- Управление модулями и Emodji (без изменений) ---
function renderSidebarModuleEditor(blockData) {
    const typeSelect = document.getElementById('selectModuleType');
    const instanceSelect = document.getElementById('selectModuleInstance');
    const blockEl = document.getElementById(String(blockData.id));
    typeSelect.innerHTML = '';
    for (const typeKey in availableModules) {
        const option = document.createElement('option');
        option.value = typeKey;
        option.textContent = availableModules[typeKey].name;
        if (typeKey === blockData.moduleType) option.selected = true;
        typeSelect.appendChild(option);
    }

    function populateInstances(selectedType) {
        instanceSelect.innerHTML = '';
        const instances = availableModules[selectedType]?.items || {};
        for (const instanceId in instances) {
            const option = document.createElement('option');
            option.value = instanceId;
            option.textContent = instances[instanceId];
            if (instanceId == blockData.moduleId) option.selected = true;
            instanceSelect.appendChild(option);
        }
    }
    populateInstances(blockData.moduleType);

    typeSelect.onchange = function() {
        const newType = this.value;
        blockData.moduleType = newType;
        blockData.moduleId = Object.keys(availableModules[newType].items)[0];
        blockData.params = newType === 'schedule' ? { ...defaultScheduleTexts, ...defaultScheduleReportTexts } : {};
        if (newType !== 'schedule') {
            blockData.no_slots_target = null;
            blockData.error_target = null;
            blockData.back_target = null;
        }
        populateInstances(newType);
        updateModuleBlockVisuals(blockEl, blockData);
        updateBlockOutputs(blockEl, blockData);
        renderModuleParams(blockData);
        saveAllBlocks();
    };
    instanceSelect.onchange = function() {
        blockData.moduleId = this.value;
        updateModuleBlockVisuals(blockEl, blockData);
        renderModuleParams(blockData);
        saveAllBlocks();
    };

    renderModuleParams(blockData);
}

/**
 * Renders module-specific params section in the sidebar.
 * Currently supports: analytics, schedule, gamification.
 * Called on sidebar open and whenever moduleType or moduleId changes.
 *
 * @param {Object} blockData - The block data object from the blocks array.
 */
function renderModuleParams(blockData) {
    const paramsSection = document.getElementById('moduleParamsSection');
    paramsSection.innerHTML = '';

    // Only analytics, schedule and gamification modules have configurable params
    if (blockData.moduleType !== 'analytics' && blockData.moduleType !== 'schedule' && blockData.moduleType !== 'gamification') return;

    ensureObjectField(blockData, 'params');

    // --- Shared: destination override ---
    // Both analytics and schedule support a per-block destination override.
    // If empty, falls back to scenario settings destinations (schedule: to the schedule's own setting first).
    const destinationFallback = blockData.moduleType === 'schedule'
        ? 'настройки расписания, затем настройки сценария'
        : 'настройки сценария';
    paramsSection.innerHTML = `
        <hr>
        <div class="mb-3">
            <label class="form-label">Назначение (переопределить)</label>
            <input type="text" class="form-control" id="moduleDestination"
                value="${blockData.params.destinations || ''}"
                placeholder="-100123456 или -100123456:42">
            <small class="form-text text-muted">Один или несколько получателей через запятую. Формат: chat_id или chat_id:thread_id. Если пусто — используются ${destinationFallback}.</small>
        </div>`;

    document.getElementById('moduleDestination').addEventListener('input', function() {
        blockData.params.destinations = this.value.trim();
        saveAllBlocks();
    });

    // --- Gamification only: variable to rank by ---
    if (blockData.moduleType === 'gamification') {
        // Block's own name — configs are reusable across placements (even multiple
        // times in one scenario), so this is what distinguishes leaderboards in the
        // report header. Falls back to the config's own name when left blank.
        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="mb-2">
                <label class="form-label">Название отчёта (переопределить)</label>
                <input type="text" class="form-control" id="moduleGamificationName"
                    value="${blockData.params.name || ''}"
                    placeholder="Например: Топ участников недели">
                <small class="form-text text-muted">Если пусто — используется название выбранной конфигурации.</small>
            </div>`);

        document.getElementById('moduleGamificationName').addEventListener('input', function() {
            blockData.params.name = this.value.trim();
            updateModuleBlockVisuals(document.getElementById(String(blockData.id)), blockData);
            saveAllBlocks();
        });

        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="mb-2">
                <label class="form-label">Переменная для ранжирования</label>
            </div>`);

        const variableFieldWrapper = paramsSection.lastElementChild;
        const variableAutocomplete = createVariableAutocomplete(
            blockData.params.variable || '',
            (newVariable) => {
                blockData.params.variable = newVariable;
                saveAllBlocks();
            }
        );
        variableFieldWrapper.appendChild(variableAutocomplete);

        // --- Gamification only: audience override via subscriber group ---
        // Empty/'0' = default (rank subscribers of this block's own scenario).
        let groupOptionsHtml = '';
        for (const [groupId, groupName] of Object.entries(subscriberGroups)) {
            const selected = String(blockData.params.group_id || '0') === String(groupId) ? 'selected' : '';
            groupOptionsHtml += `<option value="${groupId}" ${selected}>${groupName}</option>`;
        }
        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="mb-2">
                <label class="form-label">Группа подписчиков</label>
                <select class="form-select" id="moduleGroup">${groupOptionsHtml}</select>
                <small class="form-text text-muted">Ранжировать участников выбранной группы (счёт берётся из их собственного активного сценария) вместо подписчиков этого сценария.</small>
            </div>`);

        document.getElementById('moduleGroup').addEventListener('change', function() {
            blockData.params.group_id = this.value;
            saveAllBlocks();
        });

        return;
    }

    if (blockData.moduleType === 'schedule') {
        // --- Schedule only: the block's messages and button labels (no rows: one line), first in the section ---
        const scheduleTextFields = [
            { key: 'text', label: 'Текст', rows: 8, hint: 'Показывается над кнопками со слотами.' },
            { key: 'no_slots_text', label: 'Нет свободных дат', rows: 3, hint: 'Если выход «Нет свободных слотов» не подключён.' },
            { key: 'slot_taken_text', label: 'Слот уже заняли', rows: 3, hint: 'Над основным текстом, если выбранный слот только что занял другой пользователь.' },
            { key: 'pick_slot_text', label: 'Пользователь написал текст вместо выбора', rows: 3, hint: 'Над основным текстом.' },
            { key: 'booked_text', label: 'Запись прошла успешно', rows: 3, hint: 'Если выход «Успешная запись» не подключён.' },
            { key: 'prev_label', label: 'Кнопка «Предыдущая дата»', hint: '' },
            { key: 'next_label', label: 'Кнопка «Следующая дата»', hint: '' },
            { key: 'back_label', label: 'Кнопка «Назад»', hint: 'Если выход «Назад (кнопка)» подключён.' },
            { key: 'free_places_label', label: 'Свободные места на кнопке слота', hint: 'После времени, если в слоте больше одного места.' },
            { key: 'free_places_short_label', label: 'Свободные места на кнопке слота (коротко)', hint: 'Вместо предыдущего, если в дне 8 слотов и больше: кнопки идут по две в ряд.' },
            { key: 'date_format', label: 'Формат даты', hint: 'Как выглядит {schedule_date}. Переменные: {day} — число, {month} — месяц, {weekday} — день недели.' },
            { key: 'date_months', label: 'Месяцы', rows: 2, hint: 'Двенадцать названий через запятую, с января.' },
            { key: 'report_weekdays', label: 'Дни недели', hint: 'Семь названий через запятую, с понедельника. Используются и в дате, и в авто-отчёте.' }
        ];
        paramsSection.insertAdjacentHTML('afterbegin', `
            <div class="mb-2">
                <label class="form-label">Вставить переменную</label>
                <div class="input-group">
                    <select class="form-select" id="scheduleVarSelect"></select>
                    <button class="btn btn-outline-secondary" type="button" id="scheduleInsertVarBtn">Вставить</button>
                </div>
                <div class="input-group">
                    <select class="form-select" id="scheduleAggVarSelect"></select>
                    <button class="btn btn-outline-secondary" type="button" id="scheduleInsertAggVarBtn">Вставить</button>
                </div>
            </div>
            ${scheduleTextFields.map(f => `
            <div class="mb-3">
                <label class="form-label" for="schedule_${f.key}">${f.label}</label>
                ${f.rows
                    ? `<textarea class="form-control" id="schedule_${f.key}" rows="${f.rows}"></textarea>`
                    : `<input type="text" class="form-control" id="schedule_${f.key}">`}
                <small class="form-text text-muted">${f.hint} Если пусто — используется стандартный текст.</small>
            </div>`).join('')}`);

        // The same lists as in a text block, plus the variables that exist only in this module's texts
        const scheduleVarSelect = document.getElementById('scheduleVarSelect');
        const scheduleAggVarSelect = document.getElementById('scheduleAggVarSelect');
        scheduleVarSelect.innerHTML = document.getElementById('insertVariableSelect').innerHTML;
        scheduleAggVarSelect.innerHTML = document.getElementById('insertAggVariableSelect').innerHTML;
        scheduleVarSelect.options[0].insertAdjacentHTML('afterend', `
            <optgroup label="Только в сообщениях со слотами">
                <option value="{schedule_date}">Выбранная дата ({schedule_date})</option>
                <option value="{schedule_timezone}">Часовой пояс слотов ({schedule_timezone})</option>
            </optgroup>
            <optgroup label="Только в подписи свободных мест">
                <option value="{free_places}">Свободных мест в слоте ({free_places})</option>
            </optgroup>`);

        // Variables go into the last focused field, the main text by default
        let activeField = document.getElementById('schedule_text');
        scheduleTextFields.forEach(({ key }) => {
            const field = document.getElementById('schedule_' + key);
            field.placeholder = defaultScheduleTexts[key];
            field.value = blockData.params[key] || '';
            field.addEventListener('focus', () => { activeField = field; });
            field.addEventListener('input', () => {
                blockData.params[key] = field.value;
                saveAllBlocks();
            });
        });
        document.getElementById('scheduleInsertVarBtn').addEventListener('click', () => insertVariableIntoText('scheduleVarSelect', activeField));
        document.getElementById('scheduleInsertAggVarBtn').addEventListener('click', () => insertVariableIntoText('scheduleAggVarSelect', activeField));

        // --- Schedule only: «Назад» button visibility ---
        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="moduleHideBackForNew"
                    ${blockData.params.hide_back_for_new ? 'checked' : ''}>
                <label class="form-check-label" for="moduleHideBackForNew">Скрывать кнопку «Назад» для новых подписчиков</label>
                <small class="form-text text-muted d-block">Кнопка появляется, когда подключён выход «Назад (кнопка)». С этой галочкой её видят только те, у кого уже есть запись.</small>
            </div>`);

        document.getElementById('moduleHideBackForNew').addEventListener('change', function() {
            blockData.params.hide_back_for_new = this.checked;
            saveAllBlocks();
        });

        // --- Schedule only: this block's tag in the auto-report ---
        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="moduleShowTagInReport"
                    ${blockData.params.show_tag_in_report ? 'checked' : ''}>
                <label class="form-check-label" for="moduleShowTagInReport">Показать тег блока в отчете</label>
                <small class="form-text text-muted d-block">В авто-отчёте перед именем подписчика выводится первый тег этого блока. В отчёт, который уходит на назначение этого блока, попадают только подписчики с его тегом; блоки с одним назначением объединяют свои теги.</small>
            </div>`);

        document.getElementById('moduleShowTagInReport').addEventListener('change', function() {
            blockData.params.show_tag_in_report = this.checked;
            saveAllBlocks();
        });

        // --- Schedule only: texts of the auto-report (no rows: one line); its weekdays are among the fields above ---
        const reportTextFields = [
            { key: 'report_header', label: 'Заголовок отчёта', rows: 3, hint: 'Работает HTML. Переменные: {schedule_name} — название расписания, {updated_at} — время обновления, {timezone} — часовой пояс.' },
            { key: 'report_no_slots_text', label: 'Нет слотов в отчёте', rows: 2, hint: 'Под заголовком, если на период отчёта нет слотов. Работает HTML.' },
            { key: 'report_no_name_label', label: 'Подписчик без имени в отчёте', hint: '' }
        ];
        paramsSection.insertAdjacentHTML('beforeend', reportTextFields.map(f => `
            <div class="mb-3">
                <label class="form-label" for="schedule_${f.key}">${f.label}</label>
                ${f.rows
                    ? `<textarea class="form-control" id="schedule_${f.key}" rows="${f.rows}"></textarea>`
                    : `<input type="text" class="form-control" id="schedule_${f.key}">`}
                <small class="form-text text-muted">${f.hint} Если пусто — используется стандартный текст.</small>
            </div>`).join(''));
        reportTextFields.forEach(({ key }) => {
            const field = document.getElementById('schedule_' + key);
            field.placeholder = defaultScheduleReportTexts[key];
            field.value = blockData.params[key] || '';
            field.addEventListener('input', () => {
                blockData.params[key] = field.value;
                saveAllBlocks();
            });
        });
        return;
    }

    if (blockData.moduleType !== 'analytics') return;

    // --- Analytics only: inline template (shown only when no template selected) ---
    // When moduleId is '0' (Не выбран), user can enter template text directly
    // instead of linking to a saved template.
    const noTemplate = !blockData.moduleId || blockData.moduleId == '0';

    if (noTemplate) {
        paramsSection.insertAdjacentHTML('beforeend', `
            <div class="mb-2">
                <label class="form-label">Вставить переменную</label>
                <div class="input-group input-group-sm">
                    <select class="form-select" id="analyticsVarSelect">
                        <option value="">Выбрать переменную...</option>
                    </select>
                    <button class="btn btn-outline-secondary" type="button" id="analyticsInsertVarBtn">Вставить</button>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label">Текст шаблона <span class="text-danger">*</span></label>
                <textarea class="form-control font-monospace" id="analyticsTemplateText" rows="6"
                    placeholder="{default:agg.funnel.started}">${blockData.params.template_text || ''}</textarea>
            </div>`);

        // Populate agg var dropdown from registered aggregated variables
        const varSelect = document.getElementById('analyticsVarSelect');
        for (const [key, data] of Object.entries(aggVariables)) {
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = key + ' — ' + data.label;
            varSelect.appendChild(opt);
        }

        // Register textarea as last focused field so the global insert button works
        const templateTextarea = document.getElementById('analyticsTemplateText');
        templateTextarea.addEventListener('focusin', function() {
            lastFocusedTextField = this;
        });
        templateTextarea.addEventListener('input', function() {
            blockData.params.template_text = this.value;
            saveAllBlocks();
        });

        document.getElementById('analyticsInsertVarBtn').addEventListener('click', function() {
            insertVariableIntoText('analyticsVarSelect');
        });
    } else {
        // Template selected — clear any previously stored inline text
        blockData.params.template_text = '';
    }
}

function updateModuleBlockVisuals(blockEl, blockData) {
    if (!blockEl || blockData.type !== 'module') return;
    const typeNameEl = blockEl.querySelector('.module-type');
    const nameEl = blockEl.querySelector('.module-name');
    const moduleTypeName = availableModules[blockData.moduleType]?.name || '...';
    const moduleInstanceName = availableModules[blockData.moduleType]?.items[blockData.moduleId] || '...';
    if (typeNameEl) typeNameEl.textContent = moduleTypeName;
    if (nameEl) nameEl.textContent = moduleInstanceName;

    // Block's own name (e.g. gamification's report title) — distinguishes placements
    // that share the same module instance, right on the canvas face.
    const moduleContent = blockEl.querySelector('.module-content');
    if (moduleContent) {
        let blockNameEl = moduleContent.querySelector('.module-block-name');
        const blockName = blockData.params?.name || '';
        if (blockName) {
            if (!blockNameEl) {
                blockNameEl = document.createElement('div');
                blockNameEl.className = 'module-block-name';
                moduleContent.appendChild(blockNameEl);
            }
            blockNameEl.textContent = blockName;
        } else if (blockNameEl) {
            blockNameEl.remove();
        }
    }
}

function renderEmojiPanel() {
    const panel = document.getElementById('emoji-panel');
    panel.innerHTML = '';
    emojiList.forEach(emoji => {
        const btn = document.createElement('button');
        btn.className = 'emoji-btn';
        btn.textContent = emoji;
        btn.onclick = () => insertEmoji(emoji);
        panel.appendChild(btn);
    });
}

function insertEmoji(emoji) {
    const textarea = document.getElementById('editBlockText');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const newText = text.substring(0, start) + emoji + text.substring(end);
    textarea.value = newText;
    textarea.focus();
    textarea.selectionEnd = start + emoji.length;
    textarea.dispatchEvent(new Event('input', {
        bubbles: true
    }));
}
</script>