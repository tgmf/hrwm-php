<?php
    // описание сценария: вид страницы тестов
    // имя файла: loginView.php

print' 
<!DOCTYPE html>
<html lang="ru">
    <head> 

        <title>Вход</title>
 
        <meta charset="UTF-8">
        <link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
        <!-- Настройка viewport -->
        <meta name="viewport" content="width=device-width, initial-scale=1"> 

		<!-- Bootstrap 5.3.3 CSS -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <!-- Font Awesome (по желанию) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

        <!-- Твой кастомный CSS -->
        <link href="css/style.css" rel="stylesheet" type="text/css">

        <!-- Bootstrap JS + Popper -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-Qz1T1c5UKzz7ZJKmYtlfhxyj+f8j9ebsl6UJZRJbepmH/bewAxX8HvjA9nE5w7dx" crossorigin="anonymous"></script>

<!-- Скрипт Google -->
<script src="https://www.google.com/recaptcha/api.js" async defer></script>

    </head> 
    <body>


    <div class="container d-flex justify-content-center align-items-center" style="min-height: 55vh;">
        <div class="card shadow rounded" style="width: 100%; max-width: 350px;">
            <div class="card-body">


';

require_once 'formView.php';

print' 
             </div>
        </div>
    </div>

    </body>
</html>';