<?php
    // описание сценария: вид страницы справки
    // имя файла: helpView.php

print'
<!DOCTYPE html>
<html lang="ru">
    <head>

        <title>Справка</title>

        <meta charset="UTF-8">
        <!-- Настройка viewport -->
        <meta name="viewport" content="width=device-width, initial-scale=1">

		<!-- Bootstrap 5.3.3 CSS -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">

		<!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

        <!-- Твой кастомный CSS -->
        <link href="../../css/style1.css" rel="stylesheet" type="text/css">

		<!-- Bootstrap JS Bundle -->
		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    </head>
    <body data-bs-spy="scroll" data-bs-target="#helpToc" data-bs-offset="80" tabindex="0">

';

require_once '../../views/menuView.php';
require_once '../../views/help/helpContentView.php';

print'

    </body>
</html>';
