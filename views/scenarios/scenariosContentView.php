<?php
// scenariosContentView.php

/* echo '<pre>';
print_r($AllScenarios); 
echo '<pre>'; */

// Инициализация переменных
$typeTable = '';

// Контейнер всей формы
echo '<div class="container mb-5 pb-5">'; 
	
$objView-> viewScenariosTable(
		$AllScenarios, 			// массив СО СЦЕНАРИЯМИ
		$MassBots, 			// массив с ботами
		'Сценарии',				// заголовок
		'table-success sticky-top',			// класс шапки таблицы table-success sticky-top
		$typeTable,				//
		$ScenarioTabs			// вкладки пользователя
);

echo '</div>'; // Закрытие контейнера	