<?

//	testsContentView.php
//	вид модулей и их настроек подключения 
//
//


// Контейнер всей формы
echo '<div class="row mt-4">'; 
echo '  <div class="col-6 offset-3">'; 
$objView->viewHeader($col, $position, 6, $InfoTest[0]['name'].' '.$InfoTest[0]['comment'], 'h5');
echo '  </div>';
echo '</div>';

// <<< ДОБАВЛЯЕМ ЭТУ СТРОКУ ЗДЕСЬ >>>
echo '<input type="hidden" id="current-user-id" value="' . htmlspecialchars($_SESSION['id_user']) . '">';

echo 	'<div class="container mt-4"> ';
echo '
<div class="maps_table position-relative"> <!-- фиксированный контейнер -->
  <div class="scrollable-questions pe-2">
    ';
	
    $objView->viewInfoBlock(
		$DataTestByChoiceStatus, 
		$options, 
		0
	);
	
echo '
  </div>

  <div class="page-nav-fixed">'; 
  
    $objView->viewPageNav($DataTest, 0);
	
echo '  </div>
</div>
</div>

';  
  

 
?>
