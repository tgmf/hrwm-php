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
		$ScenarioTabs,			// вкладки пользователя
		[						// остальное человеку с доступом к сценариям можно
			'connect_bot' => $objAccess->can('bots'),
			'owner_settings' => $objAccess->isOwner(),
			'delete' => !$objAccess->isLimited(),
			'tabs' => !$objAccess->isLimited(),
		]
);

echo '</div>'; // Закрытие контейнера	