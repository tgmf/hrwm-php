<?php

//	modulesContentView.php
//	вид модулей и их настроек подключения 
//
//

// Контейнер всей формы
echo '<div class="mt-4">'; 
	echo '<div class="row">'; 
	
		echo '<div class="offset-md-1 col-md-1">'; 
			$objView -> viewList();
		echo '</div>'; 
		
	echo '</div>';
echo '</div>'; // Закрытие контейнера	

 
?>

