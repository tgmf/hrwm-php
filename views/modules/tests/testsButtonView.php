<?php
// testsButtonView.php
// футер 

// --- Сначала готовим контент для модальных окон ---

// 1. Контент для модального окна "Создать тест"
$test_name_input = $objView->viewInput(
    'test_name',					// ID элемента (атрибут id)
    true,
    12,								// Количество колонок Bootstrap (от 1 до 12), занимаемое input'ом		
    0,								// Сдвиг колонки вправо (Bootstrap offset)
    'required',						// Обязательно ли заполнение поля (true/false)
    'Название теста',				// Название поля сверху (Label)
    'Напишите название теста',		// Маленький поясняющий текст под input'ом
    '', 							// Подсказка внутри input'а
	'', 							// Дополнительный класс позиционирования (например, text-center)
	'', 							// Дополнительные классы для самого input'а
	'', 							// disabled Отключённое поле или нет (true/false)
	'', 							// Значение по умолчанию
	'text', 						// Тип поля (text, email, password и т.д.)
	'text-muted',					// Класс для описания (например, text-muted)
    'return',						// Как обрабатывать: 'view' = сразу вывести, 'return' = вернуть как строку
    'formCreate',					// ID формы, к которой относится поле
    'test_name',					// Название input'а (атрибут name)
    100								// Максимальная длина ввода
);    

// 2. Контент для модального окна "Отфильтровать"
// --- НАЧАЛО БЛОКА ПОДГОТОВКИ ДАННЫХ ДЛЯ ФИЛЬТРА ---

// 2.1 Готовим данные для нашего ЕДИНСТВЕННОГО селекта
$scenarios_for_filter = [];
$unique_scenarios = [];

// Добавляем специальную опцию "Не связан со сценарием"
$scenarios_for_filter[] = [
    'id_scenario' => '0', // Уникальное значение для "Не связан"
    'name_scenario' => 'Не связан со сценарием' 
];

// Добавляем реальные, привязанные сценарии из полного списка тестов
if (is_array($AllTestsForFilter)) { // Используем полный, нефильтрованный массив $AllTestsForFilter
    foreach ($AllTestsForFilter as $test) {
        if (!empty($test['id_scenario']) && !in_array($test['id_scenario'], $unique_scenarios)) {
            $scenarios_for_filter[] = $test;
            $unique_scenarios[] = $test['id_scenario'];
        }
    }
}

// 2.2 Формируем HTML-код формы фильтра
// action указывает на ваш главный роутер siteRouter.php
$filter_content = '<form id="formFilter" method="POST" action="https://helpseller.ru/__HR/siteRouter.php">';
// Добавляем скрытое поле для идентификации действия
$filter_content .= '<input type="hidden" name="action" value="filter_test">';

// Создаем единственный селект для выбора сценария (или его отсутствия)
$filter_content .= $objView->generateSelect(
    'id_scenario', // Имя поля, которое уйдет в $_POST
    $scenarios_for_filter,
    'id_scenario', // `value` для <option>
    function ($row) { // Функция для форматирования текста <option>
        // Если это наша служебная запись "Не связан"
        if ($row['id_scenario'] == '0') {
            return htmlspecialchars($row['name_scenario']);
        }
        
        // "Чистим" имя реального сценария от [ID] в начале
        $clean_scenario_name = preg_replace('/^\[\d+\]\s*/', '', $row['name_scenario']);

        // Собираем красивую строку для реальных сценариев
        return sprintf('[%s] %s',
            htmlspecialchars($row['id_scenario']),
            htmlspecialchars($clean_scenario_name)
        );
    },
    'Показать тесты:', // Текст label над селектом
    null, // selected_value (не нужно)
    'formFilter', // form_id
    'Все тесты' // "Пустая" опция для сброса фильтра (отправит value="")
);

// СЕЛЕКТ ПО СТАТУСУ ПОЛНОСТЬЮ УДАЛЕН.

$filter_content .= '</form>'; // Закрываем форму

// --- КОНЕЦ БЛОКА ПОДГОТОВКИ ---


// --- Теперь собираем все для финального вывода ---

// 3. Создаем главные кнопки "Создать" и "Отфильтровать"
$objView->view_modal_buttons(
    ['Создать', 'Отфильтровать'],
    ['success', 'success'],
    ['modalCreate', 'modalFilter']
);

// 4. Параметры для модальных окон
$ids = ['modalCreate', 'modalFilter'];
$titles = ['Создать тест', 'Отфильтровать тесты'];
// Подставляем наш сгенерированный контент
$contents = [$test_name_input, $filter_content]; 

// 5. Кнопки внутри модальных окон
$buttons = [
    // Кнопка для формы "Создать"
    $objView->btn_into_modal('Создать', 'submit', 'outline-success', 'formCreate', 'create_test', "https://helpseller.ru/__HR/siteRouter.php?page=create_test", 'formCreate'),
    // Кнопка для формы "Фильтр"
    $objView->btn_into_modal('Применить', 'submit', 'outline-success', 'formFilter', 'filter_test', '', 'formFilter'),
];

// 6. Собираем и выводим модальные окна
$objView->view_modal_windows($ids, $titles, $contents, $buttons);
?>