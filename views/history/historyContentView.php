<?php
//	historyContentView.php
//	вид истории
//
//
 
 
echo '<div class="container mt-4 maps_table">';  
		
	$objView->viewHistoryTGUser(
			$MassHistoryData, 	// получить из истории взаимодействия пользователя ТГ данные по боту id_bot_history_tg_user и chat_id
			"История, попытка #$NumTry",				// заголовок
			'table-success sticky-top'			// класс шапки таблицы table-success sticky-top
	);	
		 
echo ' </div>';  


 
