<?
/*
	analyticsContentView.php
	вид страницы аналитики 
	
*/

echo'<div class="col-12 px-3">';

// И выводим
//echo "Анкет провалено: " . $failed_count . " Анкет пройдено: " . $done_count ."<br>";


$objView->viewAnketsTable(
		$AllAnketsByIdBot
);
echo'</div>';