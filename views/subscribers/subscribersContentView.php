<?

//	subscribersContentView.php
//	вид списка подписчиков 
//
//

// echo 'CountAllSubscribersByFiltStatus '.$CountAllSubscribersByFiltStatus;
// Контейнер всей формы
echo '<div class="container mt-4">'; 

/* echo '<pre>';
print_r($AllIdUserIdFilterSubscribers);
echo '<pre>'; */

		// покажем ошибку 
		$objView->viewSubscribersTable( 
			 
			$AllIdUserIdFilterSubscribers, 		// массив с подписчиками
			$AllGetBots, 				// массив с ботами
			'Подписчики: '.$CountAllSubscribersByFiltStatus,				// заголовок
			'table-success sticky-top',	// класс шапки таблицы table-success sticky-top
			''							// basket or work
		); 		




	 
echo '</div>'; // Закрытие контейнера	

 
?>

