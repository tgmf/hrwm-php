<?php

//	botsContentView.php
//	вид списка ботов и их настроек подключения 
//
//

// Контейнер всей формы
echo '<div class="container mt-4">'; 
	
	if($toast != '')
	{ 
		// покажем ошибку 
		$objToasts->viewToast(
			$toast,
			$type_toast
		); 		
	}
	
	// print_r($MassBots);
	$objView->viewBotsTable(
		$MassBots, 	// массив с ботами
		'Корзина',	// заголовок
		'table-danger sticky-top',// класс шапки таблицы table-success sticky-top
		'basket'	// basket or workBots 
	);
   
echo '</div>'; // Закрытие контейнера	

 
?>

