<?
    // описание сценария: вид страницы testsView 
    // имя файла: testsView.php

print' 
<!DOCTYPE html>
<html lang="ru">
    <head> 

        <title>Тесты</title>
 
        <meta charset="UTF-8">
        <!-- Настройка viewport -->
        <meta name="viewport" content="width=device-width, initial-scale=1"> 

		<!-- Bootstrap 5.3.3 CSS -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
        
		<!-- Font Awesome (по желанию) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

        <!-- Твой кастомный CSS -->
        <link href="../../../css/style1.css" rel="stylesheet" type="text/css">

		<!-- Bootstrap JS Bundle (обязательно перед </body>) -->
		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
		<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
		
		<!-- Иконки -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">


    </head> 
    <body>

';

require_once '../../../views/menuView.php';
require_once '../../../views/modules/tests/testsContentView.php';
require_once '../../../views/modules/tests/testsButtonView.php';

print' 

    </body>
</html>';