<?

//	testsContentView.php
//	вид модулей и их настроек подключения 
//
//

// Контейнер всей формы
echo '<div class="container mt-4">'; 
	 
			$objView -> viewTestsListTable(
					$TestsForView, 			//массив всех тестов по id_user
					$AllFromTest, 			//массив всех тестов из таблицы test
					$AllGetScenarios, 		// массив с о всеми сценариями
					'Тесты',			// заголовок
					'table-success sticky-top',		// класс шапки таблицы table-success sticky-top
					$typeTable					// 
			);
		
echo '</div>'; // Закрытие контейнера	

 
?>

