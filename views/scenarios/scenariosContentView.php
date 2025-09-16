<?
// scenariosContentView.php

/* echo '<pre>';
print_r($AllScenarios); 
echo '<pre>'; */
// Контейнер всей формы
echo '<div class="container mt-4">'; 
	
$objView-> viewScenariosTable(
		$AllScenarios, 			// массив СО СЦЕНАРИЯМИ
		$MassBots, 			// массив с ботами
		'Сценарии',				// заголовок
		'table-success sticky-top',			// класс шапки таблицы table-success sticky-top
		$typeTable				// 
);

echo '</div>'; // Закрытие контейнера	