<?php
	// helpContentView.php
	// справка для редактора/администратора: синтаксис и элементы управления
	// Контент статический — при изменении синтаксиса в коде обновляйте и этот файл.
?>
<style>
	@media (min-width: 992px) {
		.help-sidebar { position: sticky; top: var(--admin-header-h, 0px); height: calc(100vh - var(--admin-header-h, 0px)); overflow-y: auto; }
	}
	/* выезжающая панель должна быть выше меню (.navbar z-index 1052 в style1.css) */
	@media (max-width: 991.98px) {
		.help-sidebar { z-index: 1055; }
	}
	.help-toc .nav-link { padding: .2rem .75rem; font-size: .9rem; color: #495057; border-left: 2px solid transparent; }
	.help-toc .nav-link.active { color: #198754; border-left-color: #198754; font-weight: 600; background: none; }
	.help-content section { scroll-margin-top: 1rem; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid #dee2e6; }
	.help-content h2 { font-size: 1.5rem; margin-bottom: 1rem; }
	.help-content h3 { font-size: 1.15rem; margin-top: 1.5rem; }
	.help-content h4 { font-size: 1rem; margin-top: 1.25rem; font-weight: 600; }
	.help-anchor { margin-left: .4rem; color: #adb5bd; text-decoration: none; opacity: 0; }
	.help-anchor::before { content: "#"; } /* через CSS, чтобы не попадал в текст для поиска */
	.help-anchor.copied::before { content: "✓ Скопировано"; font-size: .8rem; }
	.help-anchor:hover, .help-anchor.copied { color: #198754; }
	:is(h1, h2, h3):hover > .help-anchor, .help-anchor:focus-visible, .help-anchor.copied { opacity: 1; }
	@media (hover: none) { .help-anchor { opacity: 1; } }
	.help-content pre { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: .375rem; padding: .75rem; font-size: .85rem; white-space: pre-wrap; word-break: break-word; }
	.help-content code { word-break: break-word; }
	.help-content .table { font-size: .9rem; }
	.help-content kbd { font-size: .8rem; }
	.action-card { border: 1px solid #dee2e6; border-radius: .375rem; padding: .75rem 1rem; margin-bottom: .75rem; }
	.action-card h4 { margin-top: 0; }
	.action-card .fn { font-size: .8rem; color: #6c757d; font-weight: normal; }
	.help-search { position: sticky; top: 0; z-index: 1; }
	.help-result { display: block; width: 100%; padding: .4rem .75rem; border: 0; border-bottom: 1px solid #dee2e6; background: none; text-align: left; font-size: .85rem; overflow-wrap: anywhere; }
	.help-result:hover, .help-result:focus-visible { background: #e9ecef; }
	.help-result mark { padding: 0; }
	@keyframes help-hit { from, 60% { background-color: #fff3cd; } }
	.help-hit, tr.help-hit > * { animation: help-hit 3s; }
</style>

<div class="container-fluid">
<div class="row">

<!-- Сайдбар: оглавление (на мобильных — выезжающая панель) -->
<aside class="col-lg-3 col-xl-2 p-0 bg-light border-end">
<div class="offcanvas-lg offcanvas-start bg-light help-sidebar" tabindex="-1" id="helpSidebar" aria-labelledby="helpSidebarLabel">
	<div class="offcanvas-header border-bottom">
		<h5 class="offcanvas-title" id="helpSidebarLabel">Содержание</h5>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#helpSidebar" aria-label="Закрыть"></button>
	</div>
	<div class="offcanvas-body d-block py-3">
	<div class="help-search bg-light px-2 pb-2">
		<input type="search" id="helpSearch" class="form-control form-control-sm" placeholder="Поиск по справке" aria-label="Поиск по справке" autocomplete="off">
	</div>
	<div id="helpResults" aria-live="polite" hidden></div>
	<nav id="helpToc" class="help-toc">
		<h6 class="text-uppercase text-muted px-3 d-none d-lg-block">Содержание</h6>
		<nav class="nav flex-column">
			<a class="nav-link" href="#quickstart">Быстрый старт</a>
			<a class="nav-link" href="#bots">Боты</a>
			<a class="nav-link" href="#scenarios">Сценарии и настройки</a>
			<a class="nav-link" href="#editor">Редактор: холст</a>
			<a class="nav-link" href="#block">Редактор: панель блока</a>
			<a class="nav-link" href="#formatting">Оформление сообщений</a>
			<a class="nav-link" href="#variables">Переменные</a>
			<a class="nav-link" href="#math">Арифметика {= }</a>
			<a class="nav-link" href="#aggregates">Агрегаты {agg.*}</a>
			<a class="nav-link" href="#actions">Действия</a>
			<a class="nav-link" href="#validation">Валидация ответов</a>
			<a class="nav-link" href="#router">Роутер</a>
			<a class="nav-link" href="#triggers">Триггеры</a>
			<a class="nav-link" href="#modules">Модули</a>
			<a class="nav-link" href="#subscribers">Подписчики</a>
			<a class="nav-link" href="#subscribers-json">JSON-фильтры</a>
			<a class="nav-link" href="#google-ai">Google Sheets и ИИ</a>
			<a class="nav-link" href="#commands">Команды в боте</a>
		</nav>
	</nav>
	</div>
</div>
</aside>

<main class="col-lg-9 col-xl-10 help-content">
<div class="container py-3">

<div class="d-flex align-items-center justify-content-between mb-3">
	<h1 id="top" class="h3 mb-0">Справка</h1>
	<button class="btn btn-outline-success btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#helpSidebar" aria-controls="helpSidebar">
		<i class="fa-solid fa-list"></i> Содержание и поиск
	</button>
</div>

<!-- ============================================================ -->
<section id="quickstart">
<h2>Быстрый старт</h2>
<ol>
	<li><b>Боты → «Создать»</b> — вставьте токен бота от <code>@BotFather</code> (формат <code>7853611061:AAE…</code>).</li>
	<li>Нажмите <b>▶ «Подключить бота»</b> и выберите часовой пояс. Он обязателен для триггеров и влияет на <code>{date}</code>, <code>{time}</code>, время слотов.</li>
	<li><b>Сценарии → «Создать»</b> — задайте имя.</li>
	<li>Иконка <b>🔗 «Связать с ботом»</b> — выберите бота. Один бот — один сценарий.</li>
	<li>Иконка <b>⚙ «Настройки сценария»</b> — администраторы, группы для уведомлений, Google-ключ, свои переменные.</li>
	<li>Иконка <b>✎ «Редактировать сценарий»</b> — соберите блоки. Первый блок всегда <code>start</code> — с него начинается <code>/start</code>.</li>
	<li>Нажмите <b>«Опубликовать»</b>. Черновик сохраняется автоматически, но бот видит изменения только после публикации.</li>
</ol>
</section>

<!-- ============================================================ -->
<section id="bots">
<h2>Боты</h2>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Кнопка</th><th>Что делает</th></tr></thead>
<tbody>
<tr><td>«Создать»</td><td>Добавляет бота по токену («Ключ бота в ТГ»).</td></tr>
<tr><td>▶ «Подключить бота»</td><td>Регистрирует webhook. Поле «Часовой пояс» обязательно для триггеров; по умолчанию UTC.</td></tr>
<tr><td>⟳ «Обновить бота»</td><td>Обновляет данные бота из Telegram и показывает WebhookInfo / BotInfo (наведите курсор для пояснений). Удобно для проверки, что бот на связи.</td></tr>
<tr><td>■ «Отключить бота»</td><td>Снимает webhook — бот перестаёт отвечать.</td></tr>
<tr><td>🗑 «Удалить бота»</td><td>Перемещает бота в «Корзину».</td></tr>
<tr><td>Красная кнопка внизу слева</td><td>«Посмотреть удалённые боты» — корзина, где бота можно <b>«Восстановить»</b>. Зелёная кнопка «Список действующих ботов» возвращает назад.</td></tr>
</tbody></table></div>
</section>

<!-- ============================================================ -->
<section id="scenarios">
<h2>Сценарии и настройки</h2>
<p>Столбцы списка: «Связанный бот», «Название сценария» (наведите — комментарий), «Статус» (наведите — дата создания), «Действия».</p>
<ul>
	<li><b>Клик по названию</b> — переименовать и задать комментарий.</li>
	<li><b>🔗 Связать с ботом</b> — выбрать бота или «Отвязать от всех ботов». Боты, уже связанные с другим сценарием, недоступны.</li>
	<li><b>✎ Редактировать</b> — открыть редактор.</li>
	<li><b>Клонировать</b> — копия получает статус «Не связан».</li>
	<li><b>Удалить</b>.</li>
</ul>

<h3 id="settings">⚙ Настройки сценария</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Поле</th><th>Формат</th><th>Зачем</th></tr></thead>
<tbody>
<tr><td>Администраторы</td><td><code>-100123</code> (группа), <code>-100123:42</code> (группа + тема), <code>123456</code> (личный чат); через запятую</td><td>Кто может выполнять админ-команды в боте (<a href="#commands">см. ниже</a>). Доступно как <code>{administrators}</code>.</td></tr>
<tr><td>Группы для уведомлений</td><td>тот же формат, например <code>-100123,-100456:42,789012</code></td><td>Получатели по умолчанию для отчётов модулей и действия «Отправить сообщение». Доступно как <code>{destinations}</code>.</td></tr>
<tr><td>Google Service Account Credentials (JSON)</td><td>полный JSON-ключ сервисного аккаунта</td><td>Для Google Sheets и ИИ (<a href="#google-ai">см. ниже</a>).</td></tr>
<tr><td>Google API Location</td><td><code>global</code> (по умолчанию), <code>europe-west3</code>…</td><td>Регион Vertex AI. Gemini 3.5 Flash доступна в <code>global</code>, <code>europe-west3</code>, <code>europe-west2</code>.</td></tr>
<tr><td>Сохранять все шаги в историю</td><td>флажок</td><td>Вкл — в историю пишется каждый шаг. Выкл — только блоки с действием «Сохранить ответ пользователя».</td></tr>
<tr><td>Пересылать все сообщения пользователей в группу</td><td>флажок</td><td>Вкл — сообщения в личке боту, которые не принял ни один блок (блок с кнопками, расписание, последний блок), пересылаются с именем, username, chat_id и блоком пользователя. Неверные ответы на проверку ввода и сообщения из групп не пересылаются. Для отдельных блоков — действие «Переслать сообщение пользователя в группу».</td></tr>
<tr><td>Куда пересылать сообщения пользователей</td><td>тот же формат, что у «Групп для уведомлений»</td><td>Пусто — пересылается в «Группы для уведомлений». Используется и действием «Переслать сообщение пользователя в группу», если у него не задано «Кому».</td></tr>
<tr><td>Пользовательские переменные</td><td><code>имя_переменной</code> = значение; «Комментарий»; «Скрыть из /list_settings»</td><td>Константы сценария, доступные везде как <code>{имя_переменной}</code> (группа «Настройки сценария» в списке переменных). Меняются в боте командой <code>/set</code>. Много переменных сразу можно загрузить кнопками <b>«Импорт из CSV»</b> и <b>«Импорт из Google Sheets»</b> (<a href="#settings-import">см. ниже</a>).</td></tr>
</tbody></table></div>
<div class="alert alert-info small mb-0">Зарезервированные имена нельзя использовать для своих переменных: <code>administrators</code>, <code>destinations</code>, <code>google_credentials</code>, <code>google_location</code>, <code>save_all_steps_to_history</code>, <code>forward_user_messages</code>, <code>forward_user_messages_destinations</code>, <code>_var_meta</code>.</div>

<h3 id="settings-import">Массовая загрузка переменных (CSV / Google Sheets)</h3>
<p>В блоке «Пользовательские переменные» кнопки <b>«Импорт из CSV»</b> (выберите файл) и <b>«Импорт из Google Sheets»</b> (ID или ссылка на таблицу и название листа) добавляют строки в список. Данные <b>не сохраняются сразу</b>: проверьте строки и нажмите «Выполнить».</p>
<pre>имя;значение;комментарий;скрыть
promo_code;SPRING25;Промокод весны;
manager_email;boss@example.com;Для уведомлений;да</pre>
<ul>
	<li>Колонки по порядку: <b>имя, значение, комментарий, скрыть</b> (<code>1</code>, <code>да</code>, <code>yes</code>, <code>true</code>, <code>x</code>). Нужны только первые две.</li>
	<li>Первая строка может быть заголовком (<code>name</code>/<code>имя</code>, <code>value</code>/<code>значение</code>, <code>comment</code>/<code>комментарий</code>, <code>hidden</code>/<code>скрыть</code>) — тогда колонки можно располагать в любом порядке.</li>
	<li>CSV: UTF-8, разделитель <code>;</code> или <code>,</code> (определяется автоматически), до 1 МБ.</li>
	<li>Переменная с таким же именем <b>обновляется</b>, новая — <b>добавляется</b>, остальные не меняются. Если имя повторяется в файле, берётся последняя строка.</li>
	<li>Пропускаются строки с пустым или недопустимым именем (латиница, цифры, <code>_</code>, не с цифры) и с зарезервированными именами. Номера пропущенных строк показываются под кнопками.</li>
	<li>Google Sheets: используется Google-ключ, <b>уже сохранённый</b> в настройках сценария. Откройте таблицу для email сервисного аккаунта (поле <code>client_email</code> в ключе). Лист по умолчанию — <code>Sheet1</code>.</li>
</ul>
</section>

<!-- ============================================================ -->
<section id="editor">
<h2>Редактор: холст</h2>

<h3 id="editor-toolbar">Нижняя панель</h3>
<ul>
	<li><b>+ Блок</b> — обычный шаг: сообщение, кнопки, медиа, действия. Первый блок всегда <code>start</code> (зелёный, не удаляется).</li>
	<li><b>+ Модуль</b> — Массовая рассылка / Расписание / Аналитика / Геймификация (<a href="#modules">см. «Модули»</a>).</li>
	<li><b>+ Роутер</b> — ветвление по условиям (<a href="#router">см. «Роутер»</a>).</li>
	<li><b>+ Триггер</b> — отложенные сообщения и напоминания (<a href="#triggers">см. «Триггеры»</a>).</li>
	<li><b>Копировать</b> — копирует весь сценарий в буфер обмена в формате JSON. Его можно сохранить в файл для «Заменить», вставить в <b>Сценарии → «Создать» → Создать из: JSON</b> или на холст другого сценария (<kbd>Ctrl+V</kbd>, блоки получат новые ID).</li>
	<li><b>Заменить</b> — меняет все блоки сценария на блоки из файла <code>.json</code>, ID блоков остаются как в файле. Меняется только черновик; отменить замену нельзя, поэтому в окне можно сначала скачать текущую версию.</li>
	<li><b>Опубликовать</b> — выкладывает черновик боту.</li>
</ul>
<div class="alert alert-warning small"><b>Автосохранение:</b> черновик сохраняется через 1 секунду после любого изменения, кнопки «Сохранить» нет. Если сценарий открыт в другой вкладке или у другого человека, появится ошибка сохранения — обновите страницу. <b>Бот работает по опубликованной версии.</b></div>

<h3 id="editor-mouse">Мышь</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td>Перетаскивание по пустому холсту (ЛКМ)</td><td>Рамка выделения. С <kbd>Ctrl</kbd>/<kbd>⌘</kbd> — добавить к выделению.</td></tr>
<tr><td>Перетаскивание средней или правой кнопкой</td><td>Сдвиг холста.</td></tr>
<tr><td>Правый клик по холсту</td><td>Меню: Добавить Блок / Триггер / Роутер / Модуль / Заметку, Вставить. Блок появится в точке клика.</td></tr>
<tr><td>Правый клик по блоку</td><td>Копировать, Дублировать, Удалить.</td></tr>
<tr><td><kbd>Ctrl</kbd>/<kbd>⌘</kbd> + клик по блоку</td><td>Добавить блок в выделение или убрать из него.</td></tr>
<tr><td>Перетаскивание блока</td><td>Привязка к сетке 20 px. Если блок выделен, двигается всё выделение.</td></tr>
<tr><td>Клик по пустому месту блока</td><td>Цветовая метка: нет → красный → зелёный → синий → нет. Только для вашего удобства.</td></tr>
<tr><td>Клик по тексту блока / телу роутера, триггера, модуля</td><td>Открыть боковую панель редактирования.</td></tr>
<tr><td>× на блоке</td><td>Удалить блок (с подтверждением).</td></tr>
<tr><td>«−» / «1:1» / «+» (справа вверху)</td><td>Масштаб 20–200 %. Колесо мыши не масштабирует.</td></tr>
</tbody></table></div>

<h3 id="editor-links">Связи</h3>
<ul>
	<li>Тяните от точки выхода (справа) к левому краю другого блока. Из одного выхода — одна связь.</li>
	<li><b>Двойной клик по линии</b> — удалить связь.</li>
	<li>Выходы: у блока без кнопок — одна серая точка; у блока с кнопками — по выходу на каждую кнопку; у роутера и триггера — «По умолчанию» + по выходу на правило; у модуля «Расписание» — «Успешная запись», «Нет свободных слотов», «Ошибка».</li>
</ul>

<h3 id="editor-hotkeys">Горячие клавиши</h3>
<p class="small text-muted">Не работают, пока курсор в поле ввода.</p>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><kbd>Ctrl</kbd>+<kbd>C</kbd></td><td>Копировать выделенные блоки</td></tr>
<tr><td><kbd>Ctrl</kbd>+<kbd>V</kbd></td><td>Вставить в центр экрана (новые ID; сохраняются только связи между вставленными блоками)</td></tr>
<tr><td><kbd>Ctrl</kbd>+<kbd>D</kbd></td><td>Дублировать выделенные блоки</td></tr>
<tr><td><kbd>Delete</kbd></td><td>Удалить выделенные блоки (кроме <code>start</code>)</td></tr>
<tr><td><kbd>Esc</kbd></td><td>Закрыть список подсказок переменных</td></tr>
</tbody></table></div>

<h3 id="editor-notes">Заметки</h3>
<p>«Добавить Заметку» в меню холста — жёлтый стикер для комментариев. Текст правится прямо на холсте; на бота не влияет, связей нет.</p>
</section>

<!-- ============================================================ -->
<section id="block">
<h2>Редактор: панель блока</h2>
<p>Панель «Редактирование блока (ID: N)» — три колонки: <b>Действия</b> | <b>Текст и кнопки</b> | <b>Медиа</b>. У роутера и триггера — только действия и правила, у модуля — только настройки модуля.</p>

<h3 id="block-tags">Теги</h3>
<p>Через запятую: <code>quiz1, section_a</code>. <b>Первый тег</b> — это пространство имён блока: в нём хранятся переменные, баллы, попытки и анкета. Без тегов используется <code>default</code>. Разные тесты или анкеты в одном сценарии разделяйте разными тегами. Подробнее — в разделе <a href="#variables">«Переменные»</a>.</p>

<h3 id="block-insert-variable">Вставить переменную</h3>
<p>Выпадающие списки «Выбрать переменную…» и «Выбрать агрег. переменную…» + кнопка «Вставить». Переменная вставляется в <b>последнее поле, где стоял курсор</b> (по умолчанию — в «Текст»). В поле переменной роутера работает автоподсказка по мере ввода.</p>

<h3 id="block-text">Текст</h3>
<p>Текст сообщения; поддерживает HTML-разметку (<a href="#formatting">см. ниже</a>), переменные и выражения. Кнопка «Emodji» открывает панель эмодзи.</p>

<h3 id="block-buttons">Кнопки</h3>
<ul>
	<li><b>+ Добавить кнопку</b> — поле «Текст ответа» (можно с переменными) и «Балл».</li>
	<li><b>Балл</b> — целое число или переменная / выражение: <code>{bonus}</code>, <code>{= base * 2}</code>. Значение вычисляется в момент нажатия. Баллы суммирует действие «Посчитать и показать результаты».</li>
	<li><b>«Начать новый ряд»</b> — перенос кнопки на новую строку. Максимум 8 кнопок в ряду: девятая уходит на новый ряд автоматически.</li>
	<li>Каждая кнопка получает свой выход на холсте — соедините его со следующим блоком или впишите ID блока в поле под кнопкой (<a href="#block-targets">см. ниже</a>).</li>
	<li>После нажатия клавиатура убирается из сообщения. Кнопки только inline (под сообщением).</li>
</ul>
<div class="alert alert-info small">Блок с кнопками <b>ждёт нажатия</b>. Блок без кнопок, без валидации и без «Сохранить ответ…» сразу переходит к следующему.</div>

<h3 id="block-targets">Переход вручную: поле ID у выхода</h3>
<p>У каждого выхода блока (обычный блок без кнопок, каждая кнопка, «По умолчанию» и условия роутера и триггера, выходы модуля «Расписание») есть маленькое поле. Вместо протягивания коннектора можно вписать туда ID целевого блока. Если выход уже соединён, в поле показан ID связанного блока; коннектор и поле всегда синхронизированы. Пустое поле убирает связь. Несуществующий ID не принимается. У блока с кнопками общего поля нет — только у кнопок.</p>
<p>В поле работают <code>{переменные}</code> и <code>{= выражения}</code>, как в тексте: <code>{next_step}</code>, <code>{= step + 1}</code>. Переход вычисляется в момент выполнения (для кнопки — в момент нажатия), результат должен быть ID существующего блока. Для такого выхода коннектор на холсте не рисуется. Пустой результат — как отсутствие перехода. Триггер, до которого можно дойти только через переменную, не будет найден проверкой «залипших» пользователей.</p>

<h3 id="block-media">Медиа</h3>
<ul>
	<li>«Ссылка (URL) на медиа» — адрес, начинающийся с <code>http://</code> или <code>https://</code>.</li>
	<li>«Или загрузите с компьютера» — JPEG, PNG, GIF, MP4, WebM, MP3 (mpeg), OGG, а также документы: PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, CSV, ZIP. До 50 МБ.</li>
	<li>Тип определяется автоматически: GIF → анимация, изображение → фото, видео, аудио, остальное → документ. Текст блока становится подписью.</li>
	<li>Один медиафайл на блок; кнопка «Удалить…» убирает его.</li>
</ul>
</section>

<!-- ============================================================ -->
<section id="formatting">
<h2>Оформление сообщений</h2>
<p>Сообщения отправляются в режиме <b>HTML</b>. Поддерживаемые теги:</p>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><code>&lt;b&gt;жирный&lt;/b&gt;</code></td><td><b>жирный</b></td></tr>
<tr><td><code>&lt;i&gt;курсив&lt;/i&gt;</code></td><td><i>курсив</i></td></tr>
<tr><td><code>&lt;u&gt;подчёркнутый&lt;/u&gt;</code></td><td><u>подчёркнутый</u></td></tr>
<tr><td><code>&lt;s&gt;зачёркнутый&lt;/s&gt;</code></td><td><s>зачёркнутый</s></td></tr>
<tr><td><code>&lt;code&gt;моноширинный&lt;/code&gt;</code></td><td><code>моноширинный</code></td></tr>
<tr><td><code>&lt;pre&gt;блок кода&lt;/pre&gt;</code></td><td>блок кода</td></tr>
<tr><td><code>&lt;a href="https://…"&gt;ссылка&lt;/a&gt;</code></td><td>ссылка</td></tr>
</tbody></table></div>
<div class="alert alert-warning small">Символы <code>&lt;</code>, <code>&gt;</code>, <code>&amp;</code> вне тегов Telegram считает ошибкой разметки. Пишите их как <code>&amp;lt;</code>, <code>&amp;gt;</code>, <code>&amp;amp;</code>.</div>
<h3 id="formatting-send-edit">Отправка или редактирование</h3>
<ul>
	<li>После нажатия кнопки (или авто-перехода) бот <b>редактирует</b> предыдущее сообщение, а не шлёт новое: текст → текст и медиа → медиа. При смене текст ↔ медиа старое сообщение удаляется и отправляется новое.</li>
	<li>Цепочка блоков без ожидания ввода «перелистывается» в одном сообщении.</li>
	<li>Блок без текста и без медиа ничего не отправляет — только выполняет действия и идёт дальше.</li>
	<li>Длинные тексты действия «Отправить сообщение» (&gt; 4000 символов) делятся на части «📄 Часть i/n».</li>
</ul>
</section>

<!-- ============================================================ -->
<section id="variables">
<h2>Переменные</h2>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Синтаксис</th><th>Значение</th></tr></thead>
<tbody>
<tr><td><code>{имя}</code></td><td>Переменная из тега текущего блока (или <code>default</code>)</td></tr>
<tr><td><code>{тег:имя}</code></td><td>Переменная из указанного тега, например <code>{quiz_1:total_score}</code></td></tr>
<tr><td><code>{= выражение}</code></td><td>Арифметика (<a href="#math">см. ниже</a>)</td></tr>
<tr><td><code>{agg.…}</code>, <code>{тег:agg.…}</code></td><td>Сводные показатели по всем подписчикам (<a href="#aggregates">см. ниже</a>)</td></tr>
<tr><td><code>{result{x}}</code></td><td>Вложенная переменная: имя собирается из других переменных (<a href="#nested-vars">см. ниже</a>)</td></tr>
</tbody></table></div>
<p><b>Имена:</b> латиница, цифры, <code>_</code>; начинаются с буквы или <code>_</code>. Регистр важен. Кириллические имена не распознаются и остаются в тексте как есть. В имени тега точки и дефисы недопустимы.</p>
<p>Неизвестная переменная заменяется <b>пустой строкой</b>.</p>

<h3 id="variables-lookup">Порядок поиска значения <code>{имя}</code></h3>
<ol>
	<li><code>agg.*</code> — сводные показатели.</li>
	<li>Дата и время: <code>date</code>, <code>datetime</code>, <code>time</code>, <code>weekday</code>, <code>timezone</code>, <code>seconds</code>.</li>
	<li>Системные: <code>first_name</code>, <code>last_name</code>, <code>username</code>, <code>chat_id</code>, <code>current_state</code>, <code>previous_state</code>, <code>last_visit</code> — их нельзя переопределить.</li>
	<li>Переменные пользователя в теге блока.</li>
	<li>Пользовательские переменные из настроек сценария.</li>
	<li>Пустая строка.</li>
</ol>
<p>Для <code>{тег:имя}</code>: переменная пользователя в этом теге → настройки сценария → пустая строка.</p>

<h3 id="nested-vars">Вложенные переменные</h3>
<p>Часть имени можно подставить из другой переменной. Внутренняя переменная вычисляется первой, затем результат читается как обычное имя. Если <code>x = 1</code> и <code>result1 = 10</code>, то <code>{result{x}}</code> → <code>{result1}</code> → <code>10</code>.</p>
<pre>{result{x}}              имя из переменной
{quiz{n}:score}          часть тега: при n = 2 → {quiz2:score}
{quiz_1:score{n}}        часть имени после тега
{= score{n} * 2}         внутри выражения
{result{= x + 1}}        выражение внутри имени
{result{n{x}}}           несколько уровней вложенности</pre>
<ul>
	<li>Глубина — до <b>5</b> вложенных уровней; всё, что глубже, не раскрывается.</li>
	<li>Внутри скобок может быть только допустимая переменная или выражение, иначе текст остаётся как есть (например, JSON <code>{"a": {"b": 1}}</code>).</li>
	<li>Если внутренняя переменная пуста или нет такой переменной, имя собирается без неё (<code>{result{x}}</code> станет <code>{result}</code>), а неизвестная переменная даёт пустую строку.</li>
	<li>Работает везде, где работают обычные <code>{переменные}</code>. В ключах «Установить переменные» то же самое уже было: <code>score{attempt}</code>.</li>
</ul>

<h3 id="variables-system">Системные</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><code>{first_name}</code>, <code>{last_name}</code></td><td>Имя и фамилия из Telegram</td></tr>
<tr><td><code>{username}</code></td><td>Никнейм, <b>@ добавляется автоматически</b></td></tr>
<tr><td><code>{chat_id}</code></td><td>ID пользователя в Telegram</td></tr>
<tr><td><code>{last_visit}</code></td><td>Дата и время последнего действия пользователя (в формате <code>{datetime}</code>, часовой пояс бота). Переходы, которые делают триггеры и рассылки, не считаются. Когда пользователь пишет сам, значение — его активность <b>до</b> этого сообщения, поэтому <code>{= datetime - last_visit}</code> — сколько секунд его не было. Пусто, если активности ещё не было. В напоминаниях триггеров (их проверяет сервер, а не пользователь) — время его последнего действия. Хранится в переменных пользователя (тег <code>default</code>), поэтому доступна из любого тега. Это <a href="#math-dates">дата</a>: ею можно отсчитывать <a href="#triggers">триггер «Напомнить»</a></td></tr>
<tr><td><code>{previous_state}</code></td><td>ID блока перед текущим. Пока выполняется цепочка — блок, на котором пользователь был <b>до</b> этого перехода; когда пользователь стоит на блоке — блок, с которого он сюда пришёл, поэтому кнопка «Назад» может вести на <code>{previous_state}</code>. Чтобы запомнить, откуда пользователя увела цепочка (например, триггер), на целевом блоке действием «Установить переменные» (до отправки) задайте <code>triggered_from = {previous_state}</code>: на следующих блоках цепочки значение уже другое. В условии триггера — блок перед тем, на котором пользователь стоит сейчас. Пусто, пока у пользователя не было переходов</td></tr>
<tr><td><code>{subscribed_days}</code>, <code>{subscribed_seconds}</code></td><td>Сколько человек был подписан: от подписки до последней отписки от бота — в днях (дробное число) и точно в секундах. Хранятся в теге <code>default</code>. Пусто, пока он не отписался, и у тех, кто отписался до появления этой переменной. В аналитике: <code>{agg.avg.subscribed_days}</code>, <code>{agg.median.subscribed_days}</code></td></tr>
<tr><td><code>{current_state}</code></td><td>ID блока, на котором пользователь находится. Во время цепочки — выполняемый блок; в кнопке — блок, в котором она нажата; в напоминании триггера (до отправки) — блок, на котором пользователь стоял. Работает везде, где работают переменные, в т. ч. в <a href="#block-targets">полях перехода</a>: <code>{= current_state + 1}</code> — следующий по номеру блок. <code>{current_state}</code>, <code>{previous_state}</code> и <code>{last_visit}</code> хранятся и в переменных пользователя (тег <code>default</code>) — отсюда они доступны из любого тега (<code>{default:current_state}</code>), в аналитике, рейтингах и фильтрах по переменным</td></tr>
<tr><td><code>{date}</code> / <code>{time}</code></td><td>Сейчас, в часовом поясе бота: <code>27.09.2026</code> / <code>14:05</code>. Формат даты зависит от региона часового пояса: США — <code>09/27/2026</code>, Япония, Китай, Корея, Тайвань — <code>2026-09-27</code>, Великобритания, Ирландия, Франция, Испания, Италия, Португалия, Бельгия, Латинская Америка, Канада, Индия, Австралия, Новая Зеландия — <code>27/09/2026</code>, остальные (в т. ч. Россия) — <code>27.09.2026</code>. Это <a href="#math-dates">дата</a>: с ней работают арифметика и сравнение в роутере</td></tr>
<tr><td><code>{datetime}</code></td><td>Дата и время вместе в формате региона бота: <code>27.09.2026 14:05</code>. В отличие от <code>{date}</code> (она на 00:00) содержит текущее время, поэтому подходит для сравнения с датой со временем: <code>datetime</code> меньше <code>31.12.2026 18:00</code></td></tr>
<tr><td><code>{weekday}</code></td><td>Пн, Вт, Ср, Чт, Пт, Сб, Вс</td></tr>
<tr><td><code>{timezone}</code></td><td>Часовой пояс бота, например <code>Europe/Moscow</code></td></tr>
<tr><td><code>{seconds}</code></td><td>Сейчас в секундах с 01.01.1970 UTC (Unix-время), например <code>1796025900</code>. Не зависит от часового пояса. Это число, а не дата: подходит для замеров времени — сохраните <code>start = {seconds}</code>, а потом <code>{= seconds - start}</code> — сколько секунд прошло</td></tr>
<tr><td><code>{administrators}</code>, <code>{destinations}</code></td><td>Значения из настроек сценария</td></tr>
</tbody></table></div>

<h3 id="variables-generated">Создаются действиями и модулями</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Переменные</th><th>Источник</th></tr></thead>
<tbody>
<tr><td><code>{attempt_count}</code></td><td>«Начать новую попытку»</td></tr>
<tr><td><code>{total_score}</code>, <code>{results}</code></td><td>«Посчитать и показать результаты»</td></tr>
<tr><td><code>{questionnaire}</code></td><td>«Сформировать и показать анкету»</td></tr>
<tr><td><code>{application_passed}</code></td><td>«Анкета успешно пройдена / провалена» (true / false)</td></tr>
<tr><td><code>{q_ID}</code>, <code>{a_ID}</code></td><td>Текст вопроса и ответа блока с ID = <code>ID</code>; сохраняются при уходе с блока, где есть «Сохранить ответ пользователя» (или включено «Сохранять все шаги»)</td></tr>
<tr><td><code>{ai_assessment}</code>, <code>{ai_overall_score}</code>, <code>{ai_verdict}</code>, <code>{ai_strengths}</code>, <code>{ai_weaknesses}</code>, <code>{ai_ID_score}</code>, <code>{ai_ID_comment}</code>, <code>{ai_probability}</code></td><td>«Оценить анкету с помощью ИИ»</td></tr>
<tr><td><code>{ai_dialog_ID_question}</code>, <code>{ai_dialog_ID_answer}</code></td><td>ИИ-диалог</td></tr>
<tr><td><code>{booking_status}</code> (<code>active</code> / <code>none</code>); даты записи <code>{booking_start_at}</code> (начало слота), <code>{booking_end_at}</code> (конец), <code>{booking_created_at}</code> (когда создана запись) — в формате <code>{datetime}</code> и в часовом поясе бота; <code>{booking_date}</code> — дата начала слота в формате <code>{date}</code>; <code>{booking_time_formatted}</code> — текст вида «30.09.2026 в 14:00» во времени бота. Даты хранятся в UTC и пересчитываются в часовой пояс бота при чтении, поэтому в тексте, роутерах, выражениях и напоминаниях одна и та же переменная даёт одно и то же значение: <code>{booking_start_at} &gt; {datetime}</code>, <code>{booking_date} == {date}</code>. Хранятся под тегом блока «Расписание» и есть у каждого подписчика сразу (пусто / <code>none</code> / 0, пока записи нет); в блоке с другим тегом пишите <code>{тег:booking_start_at}</code></td><td>Модуль «Расписание»</td></tr>
<tr><td><code>{booking_cancel_count}</code>, <code>{booking_reschedule_count}</code></td><td>Счётчики отмен и переносов записи (по тегу расписания)</td></tr>
<tr><td><code>{booking_error}</code> (<code>exception</code> / <code>refetch_failed</code>)</td><td>Выход «Ошибка» модуля «Расписание»</td></tr>
<tr><td><code>{booking_places_available}</code> — число свободных мест в расписании; <code>{booking_places_available_ID}</code> — то же число по конкретному расписанию (ID расписания; в списке переменных редактора — «Свободных мест: название»)</td><td>Действие «Проверить свободные места» (под тегами всех блоков «Расписание» этого расписания; <code>_ID</code> — ещё и под <code>default</code>; пока действие не выполнялось — пусто)</td></tr>
<tr><td>любые свои</td><td>«Установить переменные»</td></tr>
</tbody></table></div>

<h3 id="variables-storage">Как хранятся переменные</h3>
<p>У каждого подписчика в каждом сценарии переменные разложены по тегам:</p>
<pre>{
  "default": {"name": "Иван"},
  "quiz_1":  {"total_score": 90, "application_passed": true},
  "quiz_2":  {"total_score": 75}
}</pre>
<p>Поэтому <code>{total_score}</code> на блоке с тегом <code>quiz_2</code> даст 75, а из любого другого места — <code>{quiz_1:total_score}</code> даст 90.</p>
<div class="alert alert-info small mb-0">Если в одном тексте есть <code>{x:…}</code>, то простая <code>{x}</code> в этом же тексте не подставится. Не называйте переменные так же, как теги.</div>
</section>

<!-- ============================================================ -->
<section id="math">
<h2>Арифметика <code>{= выражение}</code></h2>
<pre>Ваш итог: {= score * 2 + quiz_1:bonus}
Средний балл: {= round((q1 + q2 + q3) / 3, 1)}
counter = {= counter + 1}</pre>
<ul>
	<li>Внутри выражения переменные пишутся <b>без фигурных скобок</b>: <code>{= score * 2}</code>, не <code>{= {score} * 2}</code>. Чтобы собрать имя динамически, вложите переменную: <code>{= score{n} * 2}</code> (<a href="#nested-vars">вложенные переменные</a>). Работают все формы имён: <code>score</code>, <code>quiz_1:bonus</code>, <code>agg.sum.score</code>, <code>promo:agg.avg.x</code>.</li>
	<li>Операторы: <code>+ - * / %</code> (остаток от деления), унарный минус, скобки. Сначала <code>* / %</code>, потом <code>+ -</code>.</li>
	<li>Функции: <code>round(x)</code>, <code>round(x, n)</code>, <code>floor(x)</code>, <code>ceil(x)</code>, <code>abs(x)</code>, <code>min(a, b, …)</code>, <code>max(a, b, …)</code>.</li>
	<li>Числа в выражении пишутся через точку: <code>0.5</code>, не <code>.5</code> и не <code>0,5</code>. Значения переменных вида <code>3,5</code> читаются как 3.5.</li>
	<li>Пустое или нечисловое значение переменной считается <b>0</b>.</li>
	<li>Результат: целые числа — без дробной части, дробные — через точку и без лишних нулей (<code>0.1 + 0.2</code> → <code>0.3</code>).</li>
	<li>Ошибка в выражении или деление на ноль → <b>пустая строка</b>.</li>
	<li>Сравнения <code>== != &gt; &gt;= &lt; &lt;=</code> дают 1 или 0 (<a href="#math-compare">см. ниже</a>). Операторов «и», «или», «не» нет — для ветвлений используйте <a href="#router">роутер</a>.</li>
</ul>
<p><b>Где работает:</b> текст сообщения, текст и балл кнопки, условия роутера, значения «Установить переменные», текстовые параметры действий, шаблоны аналитики.</p>
<h3 id="math-text">Склейка текста <code>&amp;</code></h3>
<p>Оператор <code>&amp;</code> склеивает значения в строку, текст в двойных кавычках — строка-литерал. Приоритет у <code>&amp;</code> ниже, чем у арифметики: <code>{= x + 1 &amp; "%"}</code> → <code>6%</code>.</p>
<pre>{= name &amp; " " &amp; last_name}        Иван Петров
{= date &amp; " " &amp; time}             27.09.2026 14:05
{= n &amp; "/" &amp; total}               переменные берутся как текст: 05 остаётся 05</pre>
<ul>
	<li>Результат склейки — текст: его нельзя использовать в арифметике (<code>"a" + 1</code> → пустая строка), но можно сравнивать в <a href="#router">роутере</a>. Если склейка даёт дату (<code>date &amp; " " &amp; time</code>), в роутере она сравнивается как дата.</li>
	<li>В поле переменной роутера пишите без скобок: <code>= date &amp; " " &amp; time</code>.</li>
	<li>В кавычках нет экранирования: внутри литерала нельзя поставить <code>"</code>, <code>{</code> или <code>}</code>.</li>
</ul>
<h3 id="math-compare">Сравнения</h3>
<p>Операторы <code>==</code> (равно), <code>!=</code> (не равно), <code>&gt;</code>, <code>&gt;=</code>, <code>&lt;</code>, <code>&lt;=</code>. Результат — <b>1</b>, если верно, и <b>0</b>, если нет.</p>
<pre>{= var1 == var2}
{= score &gt; 3}
{= city != "Москва"}
{= name == ""}                    1, если имя пустое
{= score + (score &gt; 10) * 5}      бонус 5, если больше 10 баллов</pre>
<ul>
	<li>Приоритет у сравнений самый низкий. Сравнение внутри другого выражения берите в скобки. Цепочки вида <code>1 &lt; x &lt; 5</code> не работают — результат пустая строка.</li>
	<li>Две <a href="#math-dates">даты</a> сравниваются по моменту времени, даже если форматы разные; числа — как числа.</li>
	<li>Если в одной переменной число, а в другой не число, вторая считается нулём. С текстом в кавычках такого нет: <code>x == "abc"</code> при x = 0 даёт 0.</li>
	<li>Текст сравнивается с учётом регистра: <code>"Да"</code> и <code>"да"</code> не равны.</li>
</ul>
<h3 id="math-dates">Даты</h3>
<p>Если значение переменной — дата в одном из форматов <code>ГГГГ-ММ-ДД</code>, <code>ДД.ММ.ГГГГ</code> (с необязательным временем <code>ЧЧ:ММ</code> или <code>ЧЧ:ММ:СС</code>, например <code>2026-09-27 14:05</code>), а также в формате региона бота (<code>ММ/ДД/ГГГГ</code> или <code>ДД/ММ/ГГГГ</code>, см. <code>{date}</code>), она считается датой. Числа в операциях с датами — <b>секунды</b>.</p>
<pre>{= date + 86400}            завтра (формат как у date)
{= deadline - 3600}         на час раньше
{= deadline - date}         секунд до дедлайна (отрицательное — уже прошёл)
{= round((deadline - date) / 86400)}   дней до дедлайна</pre>
<ul>
	<li>дата <code>+</code> число, число <code>+</code> дата, дата <code>-</code> число → <b>дата</b> в том же формате, что исходная. У даты без времени (<code>ГГГГ-ММ-ДД</code>) добавленные секунды меньше суток не меняют результат.</li>
	<li>дата <code>-</code> дата → <b>число секунд</b>.</li>
	<li>Сложить две даты, вычесть дату из числа, умножить/разделить дату, применить к ней функции или унарный минус нельзя — результат пустая строка.</li>
	<li>Все вычисления идут в UTC, без перевода часовых поясов. Несуществующие даты (<code>2026-02-31</code>) датами не считаются — это 0.</li>
	<li>Датами являются <code>{date}</code>, <code>{datetime}</code>, <code>{last_visit}</code> (хранится в UTC, показывается во времени бота), даты записи (<code>{booking_start_at}</code> и др.) и значения переменных пользователя в этих форматах. Такую переменную можно использовать в <a href="#triggers">триггере «Напомнить»</a> как дату, от которой идёт отсчёт.</li>
</ul>
</section>

<!-- ============================================================ -->
<section id="aggregates">
<h2>Агрегаты <code>{agg.*}</code></h2>
<p>Сводные показатели по всем подписчикам сценария. <code>{agg.x}</code> считается по тегу <code>default</code>, <code>{тег:agg.x}</code> — по указанному тегу. Удобно для шаблонов аналитики.</p>
<h3 id="aggregates-funnel">Воронка</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><code>agg.funnel.started</code> (= <code>agg.count</code>, <code>agg.count.subscribers</code>)</td><td>Всего подписчиков</td></tr>
<tr><td><code>agg.funnel.applied</code></td><td>Начали попытку (есть <code>attempt_count</code>)</td></tr>
<tr><td><code>agg.funnel.passed</code></td><td>Анкета пройдена (<code>application_passed</code> = true)</td></tr>
<tr><td><code>agg.funnel.dropped</code></td><td>Анкета провалена</td></tr>
<tr><td><code>agg.funnel.booked</code></td><td>Записались</td></tr>
<tr><td><code>agg.funnel.active_bookings</code></td><td>Активные записи</td></tr>
<tr><td><code>agg.funnel.cancelled</code></td><td>Отменённые записи</td></tr>
<tr><td><code>agg.funnel.stuck</code></td><td>Начали, но застряли</td></tr>
<tr><td><code>agg.funnel.banned</code></td><td>Заблокированы</td></tr>
<tr><td><code>agg.funnel.blocked</code></td><td>Отписались: сами заблокировали бота или удалили аккаунт Telegram. Входят в <code>agg.funnel.started</code></td></tr>
</tbody></table></div>
<h3 id="aggregates-variable">По любой переменной</h3>
<pre>{agg.avg.total_score}      средний балл (1 знак после запятой)
{quiz_1:agg.max.total_score} максимум в теге quiz_1
{agg.sum.x}  {agg.min.x}  {agg.count.x}  {agg.median.x}</pre>
<p><code>count</code> считает подписчиков, у которых значение не пустое, не 0 и не false. Нет данных → пустая строка.</p>
</section>

<!-- ============================================================ -->
<section id="actions">
<h2>Действия</h2>
<p>Добавляются в левой колонке панели блока: «+ Добавить действие…» → «+». Порядок меняется стрелками ↑ ↓, выполняются <b>сверху вниз</b>. Набор действий зависит от типа блока.</p>

<h3 id="actions-timing">Когда выполняются</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><b>При входе в блок</b></td><td>До отправки сообщения. Большинство действий: переменные, подсчёт результатов, запись в таблицу, уведомления. Их результаты уже доступны в тексте этого же блока.</td></tr>
<tr><td><b>После отправки</b></td><td>ИИ-действия («Оценить анкету…», «ИИ диалог…»). Работают в фоне, результат доступен <b>в следующих блоках</b>.</td></tr>
<tr><td><b>Валидация</b></td><td>Когда пользователь отвечает текстом на этом блоке. Если проверка не пройдена, пользователь получает ошибку и остаётся на блоке. Нажатия кнопок не проверяются.</td></tr>
<tr><td><b>При уходе с блока</b></td><td>Если есть «Сохранить ответ пользователя» / «Сохранить вопрос для ИИ диалога», ответ сохраняется, когда пользователь его даёт.</td></tr>
</tbody></table></div>
<p class="small text-muted">Во всех текстовых параметрах действий работают <code>{переменные}</code> и <code>{= выражения}</code>.</p>

<h3 id="actions-general">Общие</h3>
<div class="action-card">
	<h4>Отправить сообщение <span class="fn">notifyAdmins</span></h4>
	<p class="mb-1">Отправляет сообщение в указанные чаты — например, уведомление HR о новом кандидате.</p>
	<ul class="mb-1">
		<li><b>Кому</b> — <code>-100123</code>, <code>-100123:42</code> (тема), <code>123456</code>, через запятую; можно <code>{destinations}</code>.</li>
		<li><b>Текст сообщения</b> — HTML и любые переменные.</li>
	</ul>
	<pre>Новый кандидат: {first_name} {username}
Балл: {total_score}
{questionnaire}</pre>
</div>
<div class="action-card">
	<h4>Записать в Google Spreadsheet <span class="fn">logToSpreadsheet</span></h4>
	<p class="mb-1">Добавляет строку в таблицу. Столбцы строки: дата и время, затем ваши колонки по порядку.</p>
	<ul class="mb-0">
		<li><b>Spreadsheet ID или URL</b> — ID или ссылка вида <code>…/spreadsheets/d/ID/edit</code>.</li>
		<li><b>Sheet ID или Название листа</b> — например <code>Лист1</code> (по умолчанию <code>Sheet1</code>).</li>
		<li><b>Колонки</b> — «+ Добавить колонку»; в каждой значение, например <code>{quiz_1:total_score}</code>.</li>
	</ul>
</div>
<div class="action-card">
	<h4>Заблокировать пользователя <span class="fn">banTGUser</span></h4>
	<p class="mb-0">Блокирует подписчика. Дальше на любой шаг он получает «К сожалению, ваше участие в этом диалоге ограничено.» Снять блокировку можно на странице «Подписчики» или командой <code>/unban</code>.</p>
</div>
<div class="action-card">
	<h4>Вход по команде <span class="fn">commandEntry</span></h4>
	<p class="mb-0">Команда, отправленная боту в личном чате, переводит пользователя на этот блок с любого места сценария. Команду выберите из зарегистрированных в BotFather или впишите сами. Если блок открыт обычным переходом, действие ничего не делает. Подробнее — <a href="#commands-scenario">Команды сценария</a>.</p>
</div>

<h3 id="actions-variables">Переменные</h3>
<div class="action-card">
	<h4>Установить переменные <span class="fn">setVariables</span></h4>
	<p class="mb-1">Пары «ключ — значение», кнопка «Добавить переменную».</p>
	<ul class="mb-1">
		<li><b>Ключ</b> <code>имя</code> — в тег блока (или <code>default</code>); <code>тег:имя</code> — в указанный тег.</li>
		<li><b>Ключ</b> может содержать <code>{переменные}</code> — имя собирается при выполнении: <code>score{attempt}</code> при <code>attempt = 2</code> сохранится как <code>score2</code>. Работает и в части с тегом: <code>quiz_{n}:score</code>.</li>
		<li><b>Значение</b> — текст, <code>{переменные}</code>, <code>{= выражения}</code>.</li>
	</ul>
	<pre>counter        = {= counter + 1}
score{attempt} = {= quiz_1:total_score}
quiz_1:score   = 5
manager_email  = {admin_mail}
vip:discount   = {= quiz_1:total_score * 0.1}</pre>
	<p class="small text-muted mb-0">Все значения в одном действии вычисляются до сохранения: второй ключ не видит нового значения первого. Если нужна цепочка — используйте два действия подряд. На блоке с тегом ссылайтесь на переменные явно, через <code>{тег:имя}</code>.</p>
	<p class="small text-muted mb-0">Если переменная в ключе не найдена, она подставится пустой строкой (<code>score{attempt}</code> станет <code>score</code>). Динамические ключи не попадают в список переменных редактора — в текстах и условиях вводите их вручную, например <code>{score2}</code>. В настройках сценария имена ключей динамическими быть не могут.</p>
</div>

<h3 id="actions-attempts">Попытки и анкеты</h3>
<div class="action-card">
	<h4>Начать новую попытку <span class="fn">incrementAttemptCounter</span></h4>
	<p class="mb-0">Ставьте на первый блок теста или анкеты. Увеличивает номер попытки в теге блока (<code>{attempt_count}</code>). Баллы, анкета и оценка ИИ считаются по <b>последней</b> попытке, поэтому без этого действия ответы не попадут в итоги.</p>
</div>
<div class="action-card">
	<h4>Анкета успешно пройдена / Анкета провалена <span class="fn">applicationPassed / applicationFailed</span></h4>
	<p class="mb-0">Ставит <code>application_passed</code> = true / false. Поле «Тег» — необязательно, по умолчанию тег блока. Используется в воронке аналитики (<code>agg.funnel.passed</code> / <code>dropped</code>).</p>
</div>

<h3 id="actions-answer">Обработка ответа</h3>
<div class="action-card">
	<h4>Сохранить ответ пользователя <span class="fn">saveUserAnswer</span></h4>
	<p class="mb-1">Блок ждёт ответа (текстом или кнопкой), затем ответ сохраняется в историю с баллом кнопки и становится доступен как <code>{a_ID}</code>.</p>
	<ul class="mb-0">
		<li><b>Включить в AI оценку</b> — ответ попадёт в «Оценить анкету с помощью ИИ».</li>
		<li><b>Индивидуальный промпт для AI</b> — что оценивать именно в этом ответе.</li>
	</ul>
</div>
<div class="action-card">
	<h4>Сохранить вопрос для ИИ диалога <span class="fn">saveDialogQuestion</span></h4>
	<p class="mb-0">Блок ждёт вопроса пользователя и сохраняет его в <code>{ai_dialog_ID_question}</code>, где ID — ID этого блока. Команды (текст с <code>/</code>) не сохраняются.</p>
</div>
<div class="action-card">
	<h4>Переслать сообщение пользователя в группу <span class="fn">forwardUserMessage</span></h4>
	<p class="mb-1">Блок ждёт сообщения пользователя. Сообщение, отправленное в личку боту на этом блоке, пересылается с именем, username, chat_id и ID блока — даже если флажок «Пересылать все сообщения пользователей в группу» выключен. Если флажок включён, действие добавляет своих получателей, а не заменяет их (в один и тот же чат сообщение приходит один раз). Неверные ответы на проверку ввода и сообщения из групп не пересылаются.</p>
	<ul class="mb-0">
		<li><b>Кому</b> — <code>-100123</code> или <code>-100123:42</code>, через запятую. Пусто — «Куда пересылать сообщения пользователей» из настроек сценария, если и там пусто — «Группы для уведомлений».</li>
	</ul>
</div>
<div class="action-card">
	<h4>ИИ диалог: ответить на вопрос <span class="fn">askAiDialog</span></h4>
	<p class="mb-1">Ставится на <b>следующий</b> блок. Отвечает на вопрос с помощью ИИ и сохраняет ответ в <code>{ai_dialog_ID_answer}</code>, где ID — ID <b>этого</b> блока. История диалога учитывается автоматически.</p>
	<ul class="mb-1">
		<li><b>AI Model</b> — см. <a href="#google-ai">Google и ИИ</a>.</li>
		<li><b>Промпт</b> — знания + обязательно переменная вопроса (<code>{ai_dialog_ID_question}</code> или <code>{тег:ai_dialog_ID_question}</code>). Переменная только указывает, на какой вопрос отвечать: в промпт вопрос не подставляется, ИИ получает его отдельным сообщением «Текущий вопрос» вместе с историей диалога. Так промпт не меняется от вопроса к вопросу и обрабатывается быстрее.</li>
		<li>Строка, в которой нет ничего, кроме переменной, удаляется целиком. Переменная внутри текста заменяется на «(см. «Текущий вопрос» в сообщении пользователя)». Не пишите заголовок над переменной («Вопрос кандидата:», «=== ВОПРОС ===») — после удаления строки он останется пустым. Проще всего поставить переменную отдельной строкой в конце промпта.</li>
	</ul>
	<pre>Ты — HR-ассистент компании. Отвечай кратко.
{ai_dialog_12_question}</pre>
	<p class="small text-muted mb-0">Если вопрос сохраняет блок 12 (<code>ai_dialog_12_question</code>), а это действие стоит на блоке 13, ответ в следуюших блоках выводите так: <code>{ai_dialog_13_answer}</code>.</p>
</div>
<div class="action-card">
	<h4>Не заменять сообщение <span class="fn">keepMessage</span></h4>
	<p class="mb-0">Сообщение блока остаётся в чате, следующие блоки отправляются новыми сообщениями. При нажатии его кнопки сообщение не меняется, убираются только кнопки. Поставьте на блок с ответом ИИ (<code>{ai_dialog_ID_answer}</code>), чтобы в чате сохранялась вся переписка: вопрос, ответ, вопрос, ответ.</p>
</div>

<h3 id="actions-results">Подсчёт и результаты</h3>
<div class="action-card">
	<h4>Посчитать и показать результаты <span class="fn">calculateAndShowResults</span></h4>
	<p class="mb-1">Суммирует баллы кнопок последней попытки в теге блока → <code>{total_score}</code>. Выбирает вердикт с наибольшим «От», не превышающим балл → <code>{results}</code>.</p>
	<p class="mb-0">«Настройка вердиктов»: строки <b>От</b> (число) + <b>Текст</b>. Например: От 0 — «Попробуйте ещё», От 10 — «Отлично!». Без вердиктов: «Ваш результат: N баллов.»</p>
</div>
<div class="action-card">
	<h4>Сформировать и показать анкету <span class="fn">generateAndShowQuestionnaire</span></h4>
	<p class="mb-1">Собирает вопросы и ответы последней попытки в <code>{questionnaire}</code> (и <code>{total_score}</code>). Перед ответом кнопкой ставится ✅, если за него начислены баллы, и ❌, если нет. Ответы, введённые текстом, выводятся без отметки.</p>
	<p class="mb-0"><b>Сохранить в Google Spreadsheets</b> — плюс ID таблицы и лист: пишет строку с ФИО, контактами, баллом, оценкой ИИ и всеми ответами.</p>
</div>
<div class="action-card">
	<h4>Оценить анкету с помощью ИИ <span class="fn">assessQuestionnaireWithAi</span></h4>
	<p class="mb-1">Оценивает ответы, отмеченные «Включить в AI оценку». Выполняется после отправки сообщения, поэтому результат показывайте в следующих блоках.</p>
	<ul class="mb-0">
		<li><b>AI Model</b>, <b>Системные инструкции</b> (можно с переменными).</li>
		<li><b>Определять AI-сгенерированные ответы</b> — для свободных ответов от 15 слов; результат в <code>{ai_probability}</code> (0–100 %).</li>
		<li><b>Посчитать токены</b> — только для журнала.</li>
		<li>Результаты: <code>{ai_assessment}</code> (готовый текст), <code>{ai_overall_score}</code>, <code>{ai_verdict}</code>, <code>{ai_strengths}</code>, <code>{ai_weaknesses}</code>, по каждому вопросу — <code>{ai_ID_score}</code>, <code>{ai_ID_comment}</code>.</li>
	</ul>
</div>

<h3 id="actions-bookings">Управление записями <small class="text-muted">(модуль «Расписание»)</small></h3>
<p>У действий этой группы параметр <b>«Целевое расписание»</b> («Расписание» у «Проверить свободные места»).</p>
<div class="action-card">
	<h4>Обновить данные записи <span class="fn">injectBookingStatus</span> — роутер/триггер</h4>
	<p class="mb-0">Ручная пересинхронизация: заново записывает <code>{booking_*}</code> из актуальной записи (или «нет записи»). В обычной работе не нужна: модуль «Расписание» сам держит переменные актуальными, роутер можно ставить прямо на <code>{booking_status}</code>. Пригодится для подписчиков, появившихся до добавления расписания в сценарий.</p>
</div>
<div class="action-card">
	<h4>Проверить счетчики отмен <span class="fn">injectUserCounters</span> — роутер/триггер</h4>
	<p class="mb-0">Добавляет недостающие переменные записи (в том числе <code>{booking_cancel_count}</code> и <code>{booking_reschedule_count}</code> = 0), не трогая существующие значения. Обычно не нужно: они создаются вместе с подписчиком.</p>
</div>
<div class="action-card">
	<h4>Отменить запись (счетчик) <span class="fn">cancelBookingAction</span></h4>
	<p class="mb-0">Отменяет активную запись, увеличивает <code>{booking_cancel_count}</code>, очищает переменные записи и снимает запланированные напоминания.</p>
</div>
<div class="action-card">
	<h4>Перенести запись (счетчик) <span class="fn">rescheduleBookingAction</span> <span class="badge bg-warning text-dark">устарело</span></h4>
	<p class="mb-0">Не нужно: когда пользователь с активной записью выбирает новый слот в модуле «Расписание», запись переносится сама (новый слот занимается, старый освобождается, <code>{booking_reschedule_count}</code> растёт). Действие оставлено для старых сценариев: освобождает слот, увеличивает <code>{booking_reschedule_count}</code> и очищает переменные записи (старое время больше не сохраняется).</p>
</div>
<div class="action-card">
	<h4>Проверить свободные места <span class="fn">checkScheduleSlots</span></h4>
	<p class="mb-0">Считает, сколько мест ещё можно занять в выбранном расписании (в списке только расписания, привязанные к этому сценарию), и записывает число автоматически, ничего настраивать не нужно: в <code>{booking_places_available}</code> под тегами всех блоков «Расписание», которые указывают на это расписание (блок без тега — <code>default</code>), и в <code>{booking_places_available_ID}</code> (ID расписания) под теми же тегами и под <code>default</code>. Общее сообщение для нескольких взаимоисключающих расписаний с одним тегом пишите через <code>{booking_places_available}</code> — в нём число расписания, проверенного последним. Чтобы сравнить два расписания в одном роутере, используйте <code>{booking_places_available_ID}</code> каждого (<code>{booking_places_available_3} &gt; {booking_places_available_4}</code>); другой тег читается как <code>{тег:booking_places_available_ID}</code>. Считаются свободные места (лимит записей минус занятые) в слотах, которые видит пользователь в модуле «Расписание»: видимые, с учётом запрета брони «менее чем за N минут» и окна «Показывать слоты на (дней) вперёд». Слот с лимитом 5 и 2 записями даёт 3 места. Ставьте действие прямо перед роутером, который проверяет число (<code>{booking_places_available} &gt; 0</code>): значение актуально на момент выполнения. Если расписание не выбрано или не привязано к сценарию, действие ничего не записывает.</p>
</div>
</section>

<!-- ============================================================ -->
<section id="validation">
<h2>Валидация ответов</h2>
<p>Действия группы «Валидация» проверяют <b>текстовый</b> ответ. Если ответ не подходит, пользователь получает сообщение об ошибке и остаётся на блоке. Блок с валидацией всегда ждёт ответа.</p>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Действие</th><th>Принимает</th></tr></thead>
<tbody>
<tr><td>ФИО</td><td>2–3 слова из букв (кириллица/латиница) и дефиса</td></tr>
<tr><td>Телефон</td><td>10–12 цифр, можно с <code>+</code>; пробелы, скобки и дефисы игнорируются</td></tr>
<tr><td>Email</td><td>Корректный адрес почты</td></tr>
<tr><td>Ссылка (URL)</td><td>Полный URL с <code>http(s)://</code></td></tr>
<tr><td>Ссылка на hh.ru</td><td>URL на домене <code>hh.ru</code></td></tr>
<tr><td>Целое число</td><td>Целое число, например <code>42</code>, <code>-3</code></td></tr>
<tr><td>Только текст</td><td>Буквы, пробелы и дефис — без цифр и символов</td></tr>
</tbody></table></div>
</section>

<!-- ============================================================ -->
<section id="router">
<h2>Роутер</h2>
<p>Невидимый для пользователя блок, который выбирает следующий шаг по условиям. Правила проверяются <b>сверху вниз, срабатывает первое подходящее</b>. Если не подошло ни одно — выход <b>«По умолчанию»</b>. Действия роутера (например, «Проверить статус записи») выполняются <b>до</b> проверки условий.</p>
<h3 id="router-rule">Правило</h3>
<p><code>{ переменная }</code> — <i>оператор</i> — <code>значение</code></p>
<ul>
	<li><b>Переменная:</b> <code>total_score</code>, <code>quiz_1:total_score</code>, <code>agg.funnel.booked</code>, или выражение <code>= a + b</code>. Работает автоподсказка.</li>
	<li><b>Значение:</b> текст, число или тоже переменная: <code>{min_score}</code>, <code>{= max_score / 2}</code>.</li>
	<li>Если обе стороны — <a href="#math-dates">даты</a>, они сравниваются по моменту времени (операторы «равно», «не равно», «больше», «меньше» и т. д.), даже если форматы разные: <code>{deadline}</code> меньше <code>{date}</code>, <code>{deadline}</code> больше <code>{= date + 86400}</code>.</li>
	<li>Иначе, если одна из сторон — число, сравнение числовое; иначе — строковое.</li>
</ul>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Оператор</th><th>Как работает</th></tr></thead>
<tbody>
<tr><td>равно / не равно</td><td>Точное совпадение</td></tr>
<tr><td>больше, больше или равно, меньше, меньше или равно</td><td>Для чисел; строки сравниваются по алфавиту</td></tr>
<tr><td>диапазон [от..до]</td><td>От ≤ x ≤ До, включительно. Пустая граница — без ограничения</td></tr>
<tr><td>содержит / не содержит</td><td>Подстрока, без учёта регистра</td></tr>
<tr><td>начинается с / заканчивается на</td><td>Без учёта регистра</td></tr>
<tr><td>входит в список / не входит в список</td><td>Значение — список через запятую: <code>да, yes, ок</code></td></tr>
<tr><td>пусто / не пусто</td><td>Переменная пуста или не существует / имеет значение</td></tr>
</tbody></table></div>
<h3 id="router-and-groups">Группы «И»</h3>
<p>Кнопка <b>«+ AND»</b> между правилами объединяет их в группу: срабатывает, только если выполнены <b>все</b> условия группы. У группы один выход, подписанный как <code>score &gt;= "10" AND …</code>. Разные группы и одиночные правила между собой работают как «ИЛИ».</p>
<pre>{booking_status} равно active                → «Вы уже записаны…»
{booking_cancel_count} больше или равно 2    → «Лимит отмен»
По умолчанию                                 → модуль «Расписание»</pre>
</section>

<!-- ============================================================ -->
<section id="triggers">
<h2>Триггеры</h2>
<p>Триггер отправляет сообщения по времени. Требует часового пояса у бота. Проверка идёт по расписанию сервера (примерно раз в минуту).</p>
<p>В одном триггере — условия только одного типа: «Ожидание» или «Напомнить». Тип задаёт первое добавленное условие; для второго типа создайте отдельный триггер.</p>
<h3 id="triggers-wait">+ Ожидание — «Отправить через N минут / часов / дней»</h3>
<ul>
	<li>Отсчёт — от <b>последнего действия пользователя</b>. Если пользователь ответил, отсчёт сбрасывается.</li>
	<li>Триггер срабатывает для тех, кто застрял на блоке, который ведёт в триггер (обычным выходом или кнопкой).</li>
	<li>Можно добавить несколько ожиданий (например, 1 час → 1 день → 3 дня): они сработают по очереди, каждое один раз.</li>
	<li>Предыдущее сообщение бота удаляется, пользователь переходит на цель правила. Стандартный пример — «Вы не закончили анкету, продолжим?».</li>
</ul>
<h3 id="triggers-remind">+ Напомнить — «Напомнить за N минут / часов / дней ДО / ПОСЛЕ даты из переменной»</h3>
<ul>
	<li>Даты: пресеты «Начало слота», «Конец слота», «Дата создания брони» — или любая переменная / выражение с датой, как в <a href="#router">роутере</a>: <code>deadline</code>, <code>= date + 86400</code>. Поле работает как поле переменной роутера (автоподсказка, в списке есть и пресеты, и существующие переменные).</li>
	<li>Все якоря устроены одинаково: переменная читается из переменных пользователя (в теге триггера) и пересчитывается при каждом изменении, поэтому значение можно менять после записи. Это <a href="#math-dates">дата</a> в часовом поясе бота; если значение не дата, напоминание ждёт. Даты записи — такие же переменные, никаких особых правил. Нельзя брать в качестве якоря <code>{date}</code>, <code>{datetime}</code>, <code>{time}</code>, <code>{weekday}</code> (это «сейчас»).</li>
	<li>Каждое условие срабатывает <b>один раз для каждой даты-якоря</b> и никогда не повторяется для той же даты. Новая дата (перенос записи) или новое значение переменной — новый якорь, и условие сработает снова: «за 1 день ДО начала слота» придёт заново после переноса на другой день, а «через 1 день ПОСЛЕ <code>last_visit</code>» — после каждого нового визита. Перенос на ту же дату ничего не повторит. Отмена записи очищает даты, и ничего не отправляется.</li>
	<li>Для каждого подписчика и каждого триггера есть одна строка очереди; её время ближайшего срабатывания считает крон, а изменение переменных, настроек сценария, публикация или смена часового пояса бота лишь помечают строку на пересчёт. Новое напоминание, добавленное в сценарий позже, сразу распространяется на существующие записи.</li>
	<li>Если время уже прошло больше чем на 10 минут, напоминание не отправляется. Если в одном прогоне подошли несколько условий, они отправляются по порядку времени.</li>
</ul>
<pre>Напомнить за 1 час ДО «Начало слота»  → «Ждём вас в {booking_time_formatted}!»
Напомнить через 1 день ПОСЛЕ «Конец слота» → «Как прошла встреча?»
Напомнить через 1 день ПОСЛЕ last_visit → «Вы давно не заходили»  (повторится после каждого нового визита)</pre>
<h3 id="triggers-target">Куда попадает пользователь</h3>
<ul>
	<li>Когда правило срабатывает, пользователь переходит на <b>цель правила</b>, а не на сам блок триггера: состояние (<code>{current_state}</code>) становится ID целевого блока. Его прежняя позиция остаётся в <code>{previous_state}</code> — сохраните её действием «Установить переменные» на целевом блоке.</li>
	<li>Цель правила — как и любой выход, может быть <code>{переменной}</code> или <code>{= выражением}</code> (<a href="#block-targets">см. выше</a>); внутри доступны <code>{current_state}</code> (где пользователь стоит сейчас) и <code>{previous_state}</code>.</li>
</ul>
<p>Выход «По умолчанию» у триггера — куда идёт пользователь, если попал на триггер обычным переходом.</p>
</section>

<!-- ============================================================ -->
<section id="modules">
<h2>Модули</h2>
<p>Модули настраиваются в меню <b>Модули</b> и подключаются к сценарию блоком <b>«+ Модуль»</b>: «Тип модуля» → «Выбрать модуль». Поле <b>«Назначение (переопределить)»</b> (<code>-100123</code> или <code>-100123:42</code>, через запятую) задаёт чаты для отчёта; пусто — берутся «Группы для уведомлений» сценария. Отчёты модулей публикуются одним сообщением на чат, которое затем обновляется.</p>

<h3 id="modules-analytics">Аналитика</h3>
<ul>
	<li><b>Модули → Аналитика → «Создать шаблон»:</b> «Название», «Описание», «Текст шаблона». «Вставить переменную» и «📖 Справка по переменным» — прямо в окне.</li>
	<li>Системные шаблоны можно только клонировать; свои — редактировать и удалять.</li>
	<li>В шаблоне работают <a href="#aggregates"><code>{agg.*}</code></a>, <a href="#math"><code>{= }</code></a> и переменные настроек сценария.</li>
	<li>В блоке модуля можно не выбирать шаблон («Не выбран») и написать «Текст шаблона» прямо в блоке.</li>
	<li>Отчёт обновляется ежедневно.</li>
</ul>
<pre>&lt;b&gt;Воронка {date}&lt;/b&gt;
Начали: {quiz_1:agg.funnel.started}
Прошли: {quiz_1:agg.funnel.passed}
Конверсия: {= round(quiz_1:agg.funnel.passed / quiz_1:agg.funnel.started * 100, 1)}%
Средний балл: {quiz_1:agg.avg.total_score}</pre>

<h3 id="modules-gamification">Геймификация</h3>
<ul>
	<li><b>Модули → Геймификация → «Создать конфигурацию»:</b> «Название», «Описание», «Направление сортировки» (по убыванию / по возрастанию), «Кол-во позиций в рейтинге» (по умолчанию 10), «Период».</li>
	<li>Период (по дате регистрации подписчика): Все время, Заданный период (Начало / Конец), Текущая / Прошлая неделя, Последние 7 дней, Текущий / Прошлый месяц, Последние 30 дней, С начала года, Последний год.</li>
	<li>В блоке модуля: «Название отчёта (переопределить)», <b>«Переменная для ранжирования»</b> (<code>{total_score}</code> или <code>{quiz_1:total_score}</code>), «Группа подписчиков» (необязательно — рейтинг только среди группы).</li>
	<li>Одинаковые результаты делят место. Имена в рейтинге — ссылки на профили.</li>
</ul>

<h3 id="modules-broadcasts">Рассылки</h3>
<ol>
	<li><b>Модули → Рассылки → «Создать рассылку»:</b> «Название рассылки», «Группа подписчиков» (сохранённый фильтр со страницы «Подписчики»), «Тип отправки» — немедленно или по расписанию (дата + время <b>по часовому поясу бота</b>).</li>
	<li>В сценарии добавьте блок <b>«+ Модуль» → Массовая рассылка</b>, выберите рассылку и <b>соедините выход модуля с блоком-сообщением</b>. Именно этот блок (с кнопками, действиями, переменными) получат подписчики, и их сценарий продолжится с него.</li>
	<li>Опубликуйте сценарий, затем нажмите <b>«Активировать»</b> у рассылки. Повторная отправка — «Повторить».</li>
</ol>
<ul>
	<li>Статусы: ⏳ Ожидают отправки, 📤 Отправляются, ✅ Завершено, ❌ Ошибки.</li>
	<li>«Деактивировать» отменяет ещё не начатую отправку. Идущую отправку не остановить; пока она идёт, рассылку нельзя изменить.</li>
	<li>После изменения рассылки активируйте её снова.</li>
</ul>

<h3 id="modules-schedule">Расписание</h3>
<ul>
	<li><b>Модули → Расписание:</b> «Создать новое расписание», привязка к сценарию в столбце «Привязан к сценарию».</li>
	<li><b>⚙ Настройки:</b> «Название», «Запретить бронь менее чем за (минут)», «Показывать слоты на (дней) вперёд» (считаются дни, в которых есть свободные слоты), «Горизонт авто-отчёта (дней)», «ID групп для авто-отчетов» (получатели для блоков расписания без своего назначения).</li>
	<li><b>«Настроить слоты»</b> → панель «Генерация»: период, рабочие дни, рабочее время, длительность слота и перерыв, лимит записей на слот → «Сгенерировать / Расширить расписание». Генерация заполняет только даты, где слотов ещё нет.</li>
	<li>Ручная правка: время, «Лимит записей», видимость слота в боте, удаление; по дню — скрыть/показать, изменить дату, копировать на следующий день, удалить. Меню «Действия»: удалить прошедшие даты, очистить всё. «Фильтр периода» — что показывать на экране.</li>
	<li><b>Все правки применяются только после «Сохранить ручные правки».</b></li>
	<li>Клик по занятому слоту — кто записан, когда и его ответы анкеты.</li>
</ul>
<p><b>В сценарии</b> блок «Расписание» показывает пользователю свободные слоты и имеет четыре выхода: <b>«Успешная запись»</b>, <b>«Нет свободных слотов»</b>, <b>«Ошибка»</b> (код в <code>{booking_error}</code>) и необязательный <b>«Назад (кнопка)»</b>. Все сообщения блока задаются в его панели: «Текст» (над слотами), «Нет свободных дат», «Слот уже заняли», «Пользователь написал текст вместо выбора» и «Запись прошла успешно». В них работают HTML и переменные, как в обычном блоке; в сообщениях со слотами доступны ещё <code>{schedule_date}</code> — выбранная дата и <code>{schedule_timezone}</code> — часовой пояс слотов (вместо него можно написать <code>{timezone}</code>: выводится только название пояса, без русских слов). Вид даты задают поля «Формат даты» (<code>{day}</code>, <code>{month}</code>, <code>{weekday}</code>), «Месяцы» (двенадцать названий через запятую, с января) и «Дни недели» (семь названий через запятую, с понедельника; они же используются в отчёте). Там же задаются подписи кнопок «Предыдущая дата», «Следующая дата», «Назад» и свободных мест на кнопке слота (<code>{free_places}</code> — их число): в них работают переменные, но не HTML. Если поле пустое, показывается стандартный текст. «Нет свободных дат» и «Запись прошла успешно» видны, только когда соответствующий выход не подключён. Если подключить «Назад», под слотами появится кнопка «◀️ Назад»: она уводит по этому выходу, ничего не меняя в записи, — так пользователь с записью может посмотреть другие даты и не переносить её. Галочка в панели блока «Скрывать кнопку «Назад» для новых подписчиков» показывает кнопку только тем, у кого уже есть запись. Повторная запись при активной считается переносом (новый слот занимается, старый освобождается). Время слота, на который уже есть записи, изменить нельзя. После записи доступны переменные <code>{booking_*}</code> и планируются напоминания <a href="#triggers">«+ Напомнить»</a>. Отчёт с записями на ближайшие дни публикуется в назначенные чаты. Каждый блок «Расписание» отправляет в свои чаты только подписчиков со своим тегом (назначение блока → «ID групп для авто-отчетов» расписания → «Группы для уведомлений» сценария); если несколько блоков с разными тегами указывают на один чат, в отчёте этого чата будут подписчики всех их тегов. Галочка «Показать тег блока в отчете» выводит тег перед именем подписчика. Тексты отчёта задаются там же, в панели блока: «Заголовок отчёта» (<code>{schedule_name}</code> — название расписания, <code>{updated_at}</code> — время обновления, <code>{timezone}</code> — часовой пояс; другие переменные в отчёте не работают), «Дни недели», «Нет слотов в отчёте» и «Подписчик без имени в отчёте». Если поле пустое, используется стандартный текст. Если несколько блоков указывают на один чат, берётся текст первого блока, в котором он изменён.</p>
</section>

<!-- ============================================================ -->
<section id="subscribers">
<h2>Подписчики</h2>
<h3 id="subscribers-filters">Фильтры</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td>Бот / Сценарий</td><td>Выбор бота отключает выбор сценария</td></tr>
<tr><td>На шаге</td><td>Текущий блок подписчика</td></tr>
<tr><td>Застрявшие</td><td>Все / Застрявшие / Не застрявшие (сработал триггер ожидания)</td></tr>
<tr><td>Зарегистрирован с / до</td><td>Дата подписки</td></tr>
<tr><td>Не заходили (дней)</td><td>Не менее N дней без активности</td></tr>
<tr><td>Блокировка вами</td><td>Не заблокированы (в том числе отписавшиеся) / Заблокированы. Только активные — «Не заблокированы» и «Не отписались» вместе</td></tr>
<tr><td>Отписка от бота</td><td>Отписались — сами заблокировали бота / Не отписались. Отмечается автоматически, дата — в колонке «Статус». Отписавшиеся остаются в списке и в общем числе подписчиков; если человек вернулся, отметка снимается</td></tr>
<tr><td>Активная бронь, Отмен ≥, Переносов ≥, Тег брони</td><td>По записям модуля «Расписание»</td></tr>
</tbody></table></div>
<p>«Применить» / «Сбросить» / «✖ Очистить фильтр». Для сложных условий — <b>«🔧 Расширенный JSON-запрос»</b> (<a href="#subscribers-json">см. ниже</a>). Форма и JSON синхронизируются; при <code>$or</code> или списках форма отключается.</p>

<h3 id="subscribers-groups">Группы</h3>
<ul>
	<li><b>💾 Сохранить группу</b> — сохраняет текущий фильтр (сначала примените его) под именем. Группа — это <b>фильтр</b>, а не список: состав обновляется сам.</li>
	<li><b>📂 Загрузить группу</b> — применить сохранённый фильтр; свои группы можно удалить. «Системная» — общая, «Моя» — ваша.</li>
	<li>Группы используются в рассылках и геймификации.</li>
</ul>

<h3 id="subscribers-bulk">Выделение и массовые действия</h3>
<ul>
	<li>Флажки строк, «Выбрать все (N)» (все по фильтру, не только на странице), «Снять выделение».</li>
	<li><b>📤 Экспорт CSV</b> — chat_id, Имя, Фамилия, Никнейм, Дата подписки, Статус, ID бота, Отписался (дата).</li>
	<li><b>✉️ Отправить сообщение</b> — выбранным (или всем по фильтру, если ничего не выбрано). В тексте работают переменные.</li>
	<li>«Строк на странице»: 25–500.</li>
</ul>

<h3 id="subscribers-row-actions">Действия в строке</h3>
<ul>
	<li><b>Очистить</b> — удаляет подписчика и всю его историю, переменные, записи и напоминания. Необратимо.</li>
	<li><b>Блокировка</b> — заблокировать / разблокировать (переключатель).</li>
	<li><b>Карточка подписчика</b> (кнопка или клик по строке) — всё, что известно о подписчике: бот, дата подписки, текущий блок, последний визит, попытки, записи, оценки ИИ, история ответов, переменные по тегам и полученные рассылки. Если у подписчика есть данные в других ваших сценариях, они показаны отдельными разделами.</li>
</ul>

<h3 id="subscribers-json">JSON-фильтры</h3>
<ul>
	<li>Поля верхнего уровня объединяются через <b>И</b>.</li>
	<li>Список значений — <b>ИЛИ</b> внутри поля: <code>{"id_bot": [5, 7]}</code>.</li>
	<li><code>{"$or": [{…}, {…}]}</code> — ИЛИ между группами условий (до 5 уровней вложенности).</li>
	<li><code>!</code> перед полем — отрицание: <code>{"!var_exists": "booking_status"}</code>.</li>
</ul>
<div class="table-responsive"><table class="table table-sm table-bordered">
<thead class="table-light"><tr><th>Группа</th><th>Поля</th></tr></thead>
<tbody>
<tr><td>Подписчик</td><td><code>id_bot</code>, <code>chat_id</code>, <code>first_name</code> / <code>last_name</code> / <code>user_name</code> (поиск по подстроке), <code>is_banned</code> (<code>"0"</code>/<code>"1"</code>), <code>bot_blocked</code> (<code>"1"</code> — отписались, <code>"0"</code> — остальные),<code>date_time_created</code>, <code>date_time_created_from</code> / <code>_to</code>, <code>days_since_created</code>, <code>cancellation_count_min</code> / <code>_max</code>, <code>reschedule_count_min</code> / <code>_max</code></td></tr>
<tr><td>Сценарий</td><td><code>id_scenario</code>, <code>current_state</code>, <code>module_key</code>, <code>stuck_on_step</code> (<code>"any"</code> / <code>"none"</code> / ID блока), <code>days_since_last_visit</code> / <code>_max</code>, <code>date_last_visit_from</code> / <code>_to</code></td></tr>
<tr><td>Переменные</td><td><code>var_exists</code> (имя или список), <code>var_equal</code>, <code>var_greater</code>, <code>var_less</code>, <code>var_contains</code> — <code>{"имя": значение}</code> или список таких объектов (ИЛИ). Имя может быть <code>тег:имя</code>.</td></tr>
<tr><td>Записи</td><td><code>has_active_booking</code> (<code>"1"</code>/<code>"0"</code>), <code>booking_status</code> (<code>active</code>/<code>completed</code>/<code>cancelled</code>), <code>booking_id_slot</code>, <code>booking_date</code>, <code>booking_date_from</code> / <code>_to</code></td></tr>
<tr><td>История</td><td><code>history_state_key</code>, <code>history_answer_contains</code>, <code>history_score_min</code> / <code>_max</code>, <code>history_date_from</code> / <code>_to</code>, <code>history_try_count_min</code></td></tr>
<tr><td>Теги</td><td><code>tag</code> — тег по умолчанию для переменных, записей и истории; <code>booking_tag</code>, <code>history_tag</code> — переопределяют его для записей и истории. Без других полей тег сам по себе — фильтр «есть данные в теге».</td></tr>
</tbody></table></div>
<p class="mb-1">Активные, в тесте quiz_1 набрали больше 10, без записи:</p>
<pre>{"is_banned": "0",
 "tag": "quiz_1",
 "var_greater": {"total_score": 10},
 "has_active_booking": "0"}</pre>
<p class="mb-1">Застряли и не заходят 3+ дня ИЛИ отменили запись 2+ раза:</p>
<pre>{"$or": [
  {"stuck_on_step": "any", "days_since_last_visit": 3},
  {"cancellation_count_min": 2}
]}</pre>
</section>

<!-- ============================================================ -->
<section id="google-ai">
<h2>Google Sheets и ИИ</h2>
<h3 id="google-setup">Подключение Google</h3>
<ol>
	<li>В Google Cloud Console создайте сервисный аккаунт и JSON-ключ. Для ИИ включите Vertex AI API в проекте.</li>
	<li>Вставьте ключ целиком в <b>Настройки сценария → Google Service Account Credentials (JSON)</b>. Укажите «Google API Location» (например <code>global</code>; пусто — тоже <code>global</code>).</li>
	<li>Для таблиц: откройте доступ к таблице на редактирование для <code>client_email</code> из ключа.</li>
</ol>
<p>Запись в таблицы — действия «<a href="#actions">Записать в Google Spreadsheet</a>» и «Сформировать и показать анкету» с флажком «Сохранить в Google Spreadsheets». Строки добавляются после существующих данных.</p>
<h3 id="ai">ИИ</h3>
<ul>
	<li>Модели: <code>gemini-3.8-flash</code>, <code>gemini-3.5-flash</code>.</li>
	<li><b>Оценка анкеты:</b> на блоках-вопросах — «Сохранить ответ пользователя» + «Включить в AI оценку»; на финальном блоке — «Оценить анкету с помощью ИИ»; результат выводите в следующем блоке через <code>{ai_assessment}</code>.</li>
	<li><b>ИИ-диалог:</b> блок A — «Сохранить вопрос для ИИ диалога»; блок B (после A) — «ИИ диалог: ответить на вопрос» с <code>{ai_dialog_A_question}</code> в промпте; блок C — выводит <code>{ai_dialog_B_answer}</code>. Можно зациклить C → A для продолжения диалога.</li>
	<li>При перегрузке сервис автоматически повторяет запрос и переключает регион.</li>
</ul>
</section>

<!-- ============================================================ -->
<section id="commands">
<h2>Команды в боте</h2>
<h3 id="commands-all">Для всех</h3>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><code>/start</code></td><td>Начать сценарий с блока <code>start</code>. Параметр ссылки <code>https://t.me/бот?start=ref_42</code> сохраняется в переменную <code>{start_param}</code> (тег <code>default</code>, из блоков с другим тегом — <code>{default:start_param}</code>). Хранится параметр последней ссылки, обычный <code>/start</code> его не стирает. JSON-фильтр подписчиков: <code>{"var_equal": {"default:start_param": "ref_42"}}</code></td></tr>
<tr><td><code>/myid</code></td><td>Показать свой chat_id и данные</td></tr>
<tr><td><code>/deleteme</code></td><td>Удалить все свои данные</td></tr>
</tbody></table></div>
<h3 id="commands-admin">Для администраторов</h3>
<p>Администратор — чат, указанный в поле «Администраторы» настроек сценария. В личном чате — ваш chat_id должен быть в списке. В группе — группа должна быть в списке, а вы — администратором группы в Telegram.</p>
<div class="table-responsive"><table class="table table-sm table-bordered">
<tbody>
<tr><td><code>/delete 123456</code> или <code>/delete @username</code></td><td>Удалить данные подписчика</td></tr>
<tr><td><code>/ban …</code>, <code>/unban …</code></td><td>Заблокировать / разблокировать подписчика (chat_id или @username)</td></tr>
<tr><td><code>/set имя значение</code></td><td>Задать пользовательскую переменную сценария, например <code>/set promo_code SPRING25</code>. Системные имена менять нельзя.</td></tr>
<tr><td><code>/list_settings</code></td><td>Список переменных сценария с комментариями (кроме скрытых)</td></tr>
</tbody></table></div>
<h3 id="commands-scenario">Команды сценария</h3>
<p>Любую другую команду (<code>/help</code>, <code>/faq</code> …) можно обработать в сценарии: зарегистрируйте её в BotFather (<code>/setcommands</code>), чтобы она появилась в меню бота, и поставьте на нужный блок действие «Вход по команде». После публикации сценария команда ведёт на этот блок.</p>
<ul>
	<li>Работает только в личном чате с ботом. Команда не считается ответом на текущий блок и не проверяется его валидацией.</li>
	<li><code>{command}</code> — последняя команда сценария, без <code>/</code>. Хранится в теге <code>default</code>, из блоков с другим тегом — <code>{default:command}</code>.</li>
	<li>На блоке с этим действием <code>{previous_state}</code> — блок, на котором пользователь был до команды, как и в цепочке триггера.</li>
	<li>Если блока для команды нет, пользователь остаётся на месте и ответа не получает.</li>
	<li>Если одна команда стоит на нескольких блоках, сработает первый.</li>
</ul>
<p>Чтобы вернуть пользователя туда, где он был, стройте цепочку команды так же, как цепочку триггера, и с теми же переменными. Тогда команда посреди цепочки триггера (или другой команды) не потеряет исходное место:</p>
<ol>
	<li><b>Роутер</b> с действиями «Вход по команде» и «Установить переменные» <code>trigger_buffer = {previous_state}</code>. Правило: <code>{triggered}</code> не равно <code>0</code> → первое сообщение цепочки. По умолчанию → блок 2.</li>
	<li><b>Блок без текста</b>: <code>triggered_from = {trigger_buffer}</code>, <code>triggered = 1</code>, переход на первое сообщение цепочки.</li>
	<li>Сообщения цепочки. Кнопка «Вернуться» ведёт на блок 4.</li>
	<li><b>Блок без текста</b>: <code>triggered = 0</code>, переход на <code>{triggered_from}</code>.</li>
</ol>
<p>Все эти блоки должны быть с одним тегом (или без тега). Если пользователь может уйти из цепочки другим путём, например командой <code>/start</code>, ставьте <code>triggered = 0</code> и там, иначе следующая цепочка вернёт его на старое место.</p>
</section>

</div>
</main>
</div>
</div>

<script>
// ссылка-якорь у каждого заголовка h1–h3, клик копирует её адрес; у h2 якорь — id раздела
document.querySelectorAll('.help-content :is(h1, h2, h3)').forEach(function (h) {
	var link = document.createElement('a');
	link.className = 'help-anchor';
	link.href = '#' + (h.id || h.parentElement.id);
	link.title = 'Скопировать ссылку';
	link.setAttribute('aria-label', 'Скопировать ссылку на этот раздел');
	link.addEventListener('click', function () {
		if (!navigator.clipboard) return; // без HTTPS недоступен — остаётся обычная ссылка
		navigator.clipboard.writeText(link.href).then(function () {
			link.classList.add('copied');
			setTimeout(function () { link.classList.remove('copied'); }, 1500);
		}, function () {}); // браузер запретил копирование — остаётся обычная ссылка
	});
	h.append(link);
});

// на мобильных: клик по пункту оглавления закрывает панель, затем прокручивает к разделу
(function () {
	var sidebar = document.getElementById('helpSidebar');
	sidebar.addEventListener('click', function (e) {
		var link = e.target.closest('a[href^="#"]');
		var offcanvas = bootstrap.Offcanvas.getInstance(sidebar);
		if (!link || !offcanvas || !sidebar.classList.contains('show')) return;
		e.preventDefault();
		sidebar.addEventListener('hidden.bs.offcanvas', function () {
			document.querySelector(link.getAttribute('href')).scrollIntoView();
			history.replaceState(null, '', link.getAttribute('href'));
		}, { once: true });
		offcanvas.hide();
	});
})();

// быстрый поиск: индекс строится из самой страницы, один результат на заголовок
(function () {
	var sidebar = document.getElementById('helpSidebar');
	var input = document.getElementById('helpSearch');
	var results = document.getElementById('helpResults');
	var toc = document.getElementById('helpToc');

	// длина строки не меняется, поэтому позиции совпадают с исходным текстом
	function normalize(s) { return s.toLowerCase().replace(/ё/g, 'е'); }

	function textOf(el) {
		var parts = el.matches('tr') ? Array.from(el.cells) : [el];
		return parts.map(function (p) { return p.textContent.replace(/\s+/g, ' ').trim(); }).join(' — ');
	}

	var topics = [];
	document.querySelectorAll('.help-content section').forEach(function (section) {
		var sectionTitle = textOf(section.querySelector('h2'));
		section.querySelectorAll('h2, h3, h4, p, li, tr, pre, .alert').forEach(function (el) {
			var text = textOf(el);
			if (el.matches('h2, h3, h4')) {
				topics.push({ el: el, title: text, section: el.matches('h2') ? '' : sectionTitle, items: [] });
			} else {
				topics[topics.length - 1].items.push({ el: el, text: text, norm: normalize(text) });
			}
		});
	});
	topics.forEach(function (t) {
		t.normTitle = normalize(t.title);
		t.normSection = normalize(t.section || t.title);
		t.norm = t.normTitle + ' ' + t.items.map(function (i) { return i.norm; }).join(' ');
	});

	function countWords(norm, words) {
		return words.filter(function (w) { return norm.includes(w); }).length;
	}

	// добавляет текст в узел, оборачивая найденные слова в <mark>
	function appendMarked(node, text, words) {
		var norm = normalize(text), pos = 0;
		while (pos < text.length) {
			var start = -1, len = 0;
			words.forEach(function (w) {
				var i = norm.indexOf(w, pos);
				if (i !== -1 && (start === -1 || i < start || (i === start && w.length > len))) { start = i; len = w.length; }
			});
			if (start === -1) break;
			var mark = document.createElement('mark');
			mark.textContent = text.slice(start, start + len);
			node.append(text.slice(pos, start), mark);
			pos = start + len;
		}
		node.append(text.slice(pos));
	}

	function snippet(item, words) {
		var first = Math.min.apply(null, words.map(function (w) { return item.norm.indexOf(w); }).filter(function (i) { return i !== -1; }));
		var from = Math.max(0, first - 40), to = first + 100;
		return (from ? '…' : '') + item.text.slice(from, to) + (to < item.text.length ? '…' : '');
	}

	function goTo(el) {
		function show() {
			el.scrollIntoView({ block: 'center' });
			el.classList.remove('help-hit');
			void el.offsetWidth; // перезапуск анимации при повторном клике
			el.classList.add('help-hit');
		}
		var offcanvas = bootstrap.Offcanvas.getInstance(sidebar);
		if (offcanvas && sidebar.classList.contains('show')) {
			sidebar.addEventListener('hidden.bs.offcanvas', show, { once: true });
			offcanvas.hide();
		} else {
			show();
		}
	}

	function search() {
		var words = normalize(input.value).split(/\s+/).filter(Boolean);
		toc.hidden = words.length > 0;
		results.hidden = !words.length;
		results.replaceChildren();
		if (!words.length) return;

		var found = topics.filter(function (t) {
			return countWords(t.norm, words) && countWords(t.normSection + ' ' + t.norm, words) === words.length;
		});
		// сначала темы, у которых слова есть в заголовке, затем — в названии раздела
		function rank(t) { return countWords(t.normTitle, words) * 2 + countWords(t.normSection, words); }
		found.sort(function (a, b) { return rank(b) - rank(a); });

		found.forEach(function (t) {
			var best = null, bestCount = 0;
			t.items.forEach(function (i) {
				var n = countWords(i.norm, words);
				if (n > bestCount) { best = i; bestCount = n; }
			});
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'help-result';
			if (t.section) {
				var section = document.createElement('div');
				section.className = 'small text-muted';
				section.textContent = t.section;
				btn.append(section);
			}
			var title = document.createElement('div');
			title.className = 'fw-semibold';
			appendMarked(title, t.title, words);
			btn.append(title);
			if (best) {
				var text = document.createElement('div');
				appendMarked(text, snippet(best, words), words);
				btn.append(text);
			}
			// слово в заголовке — ведём к заголовку, иначе к найденному абзацу
			var target = best && countWords(t.normTitle, words) < bestCount ? best.el : t.el;
			btn.addEventListener('click', function () { goTo(target); });
			results.append(btn);
		});
		if (!found.length) {
			var empty = document.createElement('p');
			empty.className = 'text-muted small px-3';
			empty.textContent = 'Ничего не найдено';
			results.append(empty);
		}
	}

	input.addEventListener('input', search);
	search(); // браузер мог восстановить текст в поле после перезагрузки
})();
</script>
