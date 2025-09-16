<?php
header('Content-Type: text/html; charset=utf-8');

// testsController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/modules/tests/testsController.php

//echo 'Контроллер сайта подключен.' . '<br>';

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../../config.php');

// подгружаем классы
require_once '../../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);
 
$id_user = $_SESSION['id_user'];
$login = $_SESSION['login'];
$password = $_SESSION['password'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

// echo 'id_user: ' . $id_user . '<br>';
// echo 'login: ' . $login . '<br>';
// echo 'password: ' . $password . '<br>';
// echo 'ip: ' . $ip . '<br>';
// echo 'rights: ' . $rights . '<br>';
// echo 'id_user_tg: ' . $id_user_tg . '<br>';
 

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}
 

$objTests->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objScenario->getObjDatabase($objData);
//var_dump($objTests);

// --- НАЧАЛО ИСПРАВЛЕНИЙ ---

// 1. ПОЛУЧАЕМ ПОЛНЫЙ, НЕФИЛЬТРОВАННЫЙ СПИСОК ТЕСТОВ
// Эти данные пойдут в селекты для фильтрации.
$AllTestsForFilter = $objTests->getTests(
    $id_user,
    0
);

// 2. ПОЛУЧАЕМ ОТФИЛЬТРОВАННЫЙ СПИСОК ТЕСТОВ ДЛЯ ОТОБРАЖЕНИЯ В ТАБЛИЦЕ
// Ваш существующий метод, который использует 'view_status_by_filter' = 'On'
$TestsForView = $objTests->getTestsByViewStatusByFilter(
    $id_user,
    'On',
    0
);

// 3. ПРОВЕРКА: Если после фильтрации ничего не найдено,
// но пользователь ХОТЕЛ что-то отфильтровать (т.е. была отправка формы),
// то мы все равно должны показать ему ВСЕ тесты, чтобы он мог выбрать новый фильтр.
// Для этого мы должны знать, была ли применена фильтрация.
// Ваш router.php после обработки редиректит, так что мы можем просто проверить,
// есть ли записи со статусом 'On' в принципе.
$filterHasBeenApplied = $objTests->checkIfAnyTestHasFilterOn($id_user); // <<< Нужно будет создать этот простой метод

if (!$TestsForView && $filterHasBeenApplied) {
    // Если отфильтрованных нет, но фильтр был применен,
    // показываем все, чтобы пользователь не оказался в тупике.
    $TestsForView = $AllTestsForFilter;
    // Можно еще вывести сообщение: "По вашему запросу ничего не найдено. Показаны все тесты."
}


// --- КОНЕЦ ИСПРАВЛЕНИЙ ---



// получим список всех сценариев по id_user 
$AllGetScenarios = $objScenarios->getAllScenarios(
			$id_user	// пользователя сайта (админ бота) 
);	

// получить все данные из таблицы test 
$AllFromTest = $objTests->getAllFromTest();
// echo '<pre>';
// print_r($AllFromTest);
// echo '<pre>';





// подключаем вид modules
require_once '../../../views/modules/tests/testsView.php';

?>
<!-- Это должно быть в самом конце файла testsController.php -->

<script src="../../../js/Progress.js"></script>
<!-- УБЕДИТЕСЬ, ЧТО ЭТА БИБЛИОТЕКА ПОДКЛЮЧЕНА! -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script> 

<script>
// Весь ваш JavaScript будет внутри ОДНОГО обработчика DOMContentLoaded
document.addEventListener('DOMContentLoaded', function () {
    
    // --- ОБЪЯВЛЕНИЕ ФУНКЦИИ ---
    // Эту функцию мы сможем вызывать из любого места внутри DOMContentLoaded
    function saveOrder(listElement) {
        // Убедитесь, что у ваших <li> есть атрибут data-id с ID шага
        const items = listElement.querySelectorAll('li');
        const order_ids = Array.from(items).map(el => el.dataset.id); 

        console.log('Собран новый порядок ID для отправки:', order_ids);

        // 1. Создаем объект FormData.
        const formData = new FormData();

        // 2. Добавляем 'action', чтобы наш PHP-обработчик понял, что делать.
        formData.append('action', 'update_order');

        // 3. Добавляем массив ID.
        order_ids.forEach(id => {
            formData.append('order[]', id);
        });

        // 4. Отправляем запрос на наш универсальный обработчик.
        fetch('https://helpseller.ru/__HR/processing/tests/testProc.php', {
          method: 'POST',
          body: formData
        })
        .then(response => {
            if (!response.ok) {
                // Если сервер вернул ошибку (статус 4xx или 5xx)
                return response.text().then(text => { throw new Error(text) });
            }
            return response.text();
        })
        .then(data => {
            console.log('Ответ от testProc.php:', data);
            // Здесь можно показать "зеленое" уведомление об успехе
        })
        .catch(error => {
            console.error('Ошибка при сохранении порядка:', error);
            // Здесь можно показать "красное" уведомление об ошибке
        });
    }


    // --- БЛОК 1: ИНИЦИАЛИЗАЦИЯ SORTABLE.JS ---
    document.querySelectorAll('.sortable-list').forEach(function (listElement) {
      new Sortable(listElement, {
        animation: 150,
        // После завершения перетаскивания ВЫЗЫВАЕМ нашу функцию
        onEnd: function () {
          console.log('Завершено перетаскивание для списка:', listElement.id);
          saveOrder(listElement); // Вызываем функцию и передаем ей элемент списка
        }
      });
    });


    // --- БЛОК 2: ИНИЦИАЛИЗАЦИЯ BOOTSTRAP TOOLTIPS ---
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });


    // --- БЛОК 3: ЛОГИКА ДЛЯ ЧЕКБОКСОВ СЦЕНАРИЕВ ---
	const checkboxes = document.querySelectorAll('input[name="id_scenario[]"]');
	checkboxes.forEach(function (checkbox) {
		checkbox.addEventListener('change', function () {
			if (this.checked) {
				checkboxes.forEach(function (other) {
					if (other !== checkbox) {
						other.checked = false;
					}
				});
			}
		});
	});

}); // --- Конец главного обработчика DOMContentLoaded ---
</script>