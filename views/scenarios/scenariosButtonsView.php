<?php

// scenariosButtonsView.php
// футер 

// СОЗДАТЬ СЦЕНАРИЙ 

// Инициализация переменных для viewInput
$position = '';
$class = '';
$disabled = '';
$value = '';

// создать кнопки модальные 
$objView->view_modal_buttons(
    ['Создать'],        // Текст на кнопках
    ['success'],        // Цвета кнопок
    ['modalCreate'] 	// ID модальных окон
);

// id модальных окон 
$ids = ['modalCreate'];

// заголовки внутри модальных окон 
$titles = ['Создать сценарий'];
	
// имя сценария
$scenario_name = $objView-> viewInput(
    'scenario_name',      	// ID элемента
    true,
    12,           			// Сколько колонок Bootstrap будет занимать контейнер
    0,        				// Сколько колонок пропустить слева (отступ)
    'required',      		// Атрибут required (обязательно к заполнению или нет)
    'Имя сценария',     	// Название над полем (Label)
    'Напишите название сценария',         // Маленький текст под полем (описание)
    '',   					// Подсказка внутри поля
    $position,      		// Позиционирование (например, text-center)
    $class,        			// Дополнительные классы для input
    $disabled,      		// Атрибут disabled (отключено или нет)
    $value,         		// Значение input
    'text',          		// Тип поля (text, password, email и т.д.)
    'text-muted',           // Класс для описания (например, text-muted)
    'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
    'formCreate',           // Название формы (атрибут form)
    'scenario_name',    	// Название поля (атрибут name)
    100      				// Максимальная длина ввода
);

// «Создать из»: шаблоны — сценарии системной вкладки «Шаблоны»
$id_templates_tab = array_search('templates', array_column($ScenarioTabs, 'system_key', 'id_tab'), true);
$template_options = '';
foreach ($AllScenarios ?: [] as $row) {
    if ($id_templates_tab !== false && (int)$row['id_tab'] === (int)$id_templates_tab) {
        $template_options .= '<option value="' . (int)$row['id_scenario'] . '">' . htmlspecialchars($row['name']) . '</option>';
    }
}
$template_select = $template_options !== ''
    ? '<select class="form-select" id="create-template" name="template_id" form="formCreate">' . $template_options . '</select>'
    : '<select class="form-select" id="create-template" disabled><option value="">Во вкладке «Шаблоны» пока нет сценариев</option></select>';

// поля file/json не отправляются: скрипт ниже проверяет текст и кладет его в scenario_json
$create_from_fields = <<<HTML
<div class="mb-3">
    <label for="create-from" class="form-label fw-semibold">Создать из</label>
    <select class="form-select" id="create-from" name="create_from" form="formCreate">
        <option value="">Пустой сценарий</option>
        <option value="template">Шаблон</option>
        <option value="file">Файл</option>
        <option value="json">JSON</option>
    </select>
    <small class="text-muted">Необязательно. Блоки копируются как есть, вместе с их id</small>
</div>
<div class="mb-3 d-none" data-create-from="template">
    {$template_select}
    <div class="invalid-feedback">Переместите сценарий во вкладку «Шаблоны», чтобы создавать из него</div>
</div>
<div class="mb-3 d-none" data-create-from="file">
    <input type="file" class="form-control" id="create-file" accept=".json,.txt,.js">
    <div class="invalid-feedback"></div>
    <div class="valid-feedback"></div>
</div>
<div class="mb-3 d-none" data-create-from="json">
    <textarea class="form-control font-monospace" id="create-json" rows="10" spellcheck="false" placeholder='{"blocks": [...]}'></textarea>
    <div class="invalid-feedback"></div>
    <div class="valid-feedback"></div>
</div>
<input type="hidden" name="scenario_json" form="formCreate" id="create-scenario-json">
HTML;

// контент внутри диалоговых окон
// открытая вкладка: заполняется скриптом вкладок в viewScenariosTable
$contents = [$scenario_name . $create_from_fields . '<input type="hidden" name="id_tab" form="formCreate" id="create-scenario-tab" value="">'];

// кнопки внутри модальных окон 
$buttons = [
				$objView->btn_into_modal(
						'Создать', 
						'submit', 
						'outline-success', 
						'formCreate', 
						'create_scenario', 
						'../../siteRouter.php?page=create_scenario', 
						'formCreate'
				)
			];

// построить панель с кнопками и диалоговыми окнами
$objView->view_modal_windows($ids, $titles, $contents, $buttons);

// «Создать из»: показать поле выбранного источника, проверить JSON (файл — при выборе, textarea — при вводе)
// и при отправке положить проверенный текст в scenario_json
echo <<<'HTML'
<script>
(function () {
    const form = document.getElementById('formCreate');
    const mode = document.getElementById('create-from');
    const template = document.getElementById('create-template');
    const file = document.getElementById('create-file');
    const json = document.getElementById('create-json');
    const scenarioJson = document.getElementById('create-scenario-json');
    let fileText = null;

    // формат тот же, что принимает scenariosProc.php: {"blocks": [...]} или просто [...]
    function check(el, text, emptyError) {
        let error = null, count = 0;
        if (!text || !text.trim()) {
            error = emptyError;
        } else {
            try {
                const data = JSON.parse(text);
                const blocks = Array.isArray(data) ? data : data && data.blocks;
                if (Array.isArray(blocks)) count = blocks.length;
                else error = 'В JSON нет массива blocks: ожидается {"blocks": [...]}';
            } catch (e) {
                error = 'Ошибка в JSON: ' + e.message;
            }
        }
        el.classList.toggle('is-invalid', !!error);
        el.classList.toggle('is-valid', !error);
        el.parentElement.querySelector('.invalid-feedback').textContent = error || '';
        el.parentElement.querySelector('.valid-feedback').textContent = error ? '' : 'JSON в порядке, блоков: ' + count;
        return !error;
    }

    mode.addEventListener('change', () => {
        document.querySelectorAll('[data-create-from]').forEach(el => el.classList.toggle('d-none', el.dataset.createFrom !== mode.value));
    });

    file.addEventListener('change', async () => {
        fileText = file.files.length ? await file.files[0].text() : null;
        check(file, fileText, 'Выберите файл');
    });

    let timer;
    json.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => check(json, json.value, 'Вставьте JSON сценария'), 300);
    });

    form.addEventListener('submit', e => {
        let ok = true;
        scenarioJson.value = '';
        if (mode.value === 'template') {
            ok = !!template.value;
            template.classList.toggle('is-invalid', !ok);
        } else if (mode.value === 'file') {
            ok = check(file, fileText, 'Выберите файл');
            scenarioJson.value = fileText || '';
        } else if (mode.value === 'json') {
            ok = check(json, json.value, 'Вставьте JSON сценария');
            scenarioJson.value = json.value;
        }
        if (!ok) e.preventDefault();
    });
})();
</script>
HTML;
