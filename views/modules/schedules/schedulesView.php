<?php
    // описание сценария: вид страницы schedulesView 
    // имя файла: schedulesView.php

print' 
<!DOCTYPE html>
<html lang="ru">
    <head> 

        <title>Расписания</title>
 
        <meta charset="UTF-8">
        <!-- Настройка viewport -->
        <meta name="viewport" content="width=device-width, initial-scale=1"> 

		<!-- Bootstrap 5.3.3 CSS -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
        
		<!-- Font Awesome (по желанию) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

		<!-- Bootstrap JS Bundle (обязательно перед </body>) -->
		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
		
		<!-- Иконки -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

        <!-- Твой кастомный CSS -->
        <link href="../../../css/style1.css" rel="stylesheet" type="text/css">

<style>
    /* Основной контейнер */
    .card {
        border-radius: 0.75rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
        font-weight: 500;
    }

    /* Левая колонка с настройками */
    .form-label {
        font-weight: 500;
        margin-bottom: 0.5rem;
        color: #495057;
    }
    .input-group-text {
        background-color: #e9ecef;
        border: 1px solid #ced4da;
    }

    /* Чекбоксы дней недели */
    .form-check-label {
        font-weight: normal;
    }
    .form-check-inline {
        margin-right: 1rem;
    }

    /* Правая колонка со слотами */
    #slots-container {
        background-color: #f8f9fa !important; /* Убедимся, что фон применяется */
    }

    /* Карточка одного дня */
    #slots-container h6 {
        font-size: 1.1rem;
        color: #343a40;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e0e0e0;
        margin-bottom: 1rem;
    }

    /* Карточка одного слота */
    .slot-card {
        background-color: #ffffff;
        font-size: 0.9rem;
        flex-grow: 1; /* Чтобы карточки занимали доступное место */
        transition: box-shadow 0.2s ease-in-out;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }
    .slot-card:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .slot-card .badge {
        font-size: 0.75rem;
        padding: 0.3em 0.6em;
    }
    .slot-card .btn-outline-danger {
        --bs-btn-padding-y: .1rem;
        --bs-btn-padding-x: .4rem;
        --bs-btn-font-size: .75rem;
        opacity: 0.5;
        transition: opacity 0.2s;
    }
    .slot-card:hover .btn-outline-danger {
        opacity: 1;
    }

    /* Цвета статусов */
    .badge.bg-success { /* Свободно */
        background-color: #d1e7dd !important;
        color: #0f5132 !important;
        border: 1px solid #a3cfbb;
    }
    .badge.bg-warning { /* Занято */
        background-color: #fff3cd !important;
        color: #664d03 !important;
        border: 1px solid #ffecb5;
    }

    /* Стили для редактируемого слота */
    .slot-card .slot-start-time,
    .slot-card .slot-end-time {
        border: 1px solid transparent;
        border-radius: 0.25rem;
        padding: 0.1rem 0.3rem;
        font-size: 0.9rem;
        background-color: transparent;
        width: 80px; /* Чтобы поле не растягивалось */
        transition: border-color 0.2s, background-color 0.2s;
    }
    .slot-card .slot-time-picker-btn {
        color: inherit;
        border: 0;
    }
    .slot-card .slot-time-picker {
        position: absolute;
        left: 0;
        bottom: 0;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    .slot-card .slot-start-time:focus,
    .slot-card .slot-start-time:hover,
    .slot-card .slot-end-time:focus,
    .slot-card .slot-end-time:hover {
        border-color: #86b7fe;
        background-color: #fff;
    }

    .slots-wrapper {
        display: flex;
        flex-direction: column; /* <-- Отображение в столбик */
        gap: 0.5rem; /* Вертикальный отступ между слотами */
    }

    /* Кнопка добавления слота */
    .add-slot-btn {
        margin-top: 0.5rem;
        border-style: dashed !important;
    }
    .slot-card {
        background-color: #ffffff;
    }
/* Стиль для затемнения заблокированного слота */
.slot-card.slot-blocked {
    opacity: 0.5;
    background-color: #f8f9fa; /* Светло-серый фон */
    transition: opacity 0.3s ease, background-color 0.3s ease;
}

/* Увеличим немного тумблер для удобства */
.slot-card .form-check-input {
    width: 2.5em;
    height: 1.25em;
    cursor: pointer;
}

/* Убираем лишние отступы, если они есть */
.slot-card .form-check {
    padding-left: 0;
    display: flex;
    align-items: center;
}

        .details-panel-sticky {
            position: sticky;
            top: calc(var(--admin-header-h, 0px) + 20px); /* под липкой шапкой */
        }
        /* >>> НОВЫЙ КЛАСС <<< */
        .details-card-body {
            max-height: 80vh; /* Максимальная высота = 80% от высоты экрана */
            overflow-y: auto; /* Добавить вертикальный скролл, если контент не помещается */
        }

    
</style>
    </head> 
    <body>

';

require_once '../../../views/menuView.php';
require_once '../../../views/modules/schedules/schedulesContentView.php';
require_once '../../../views/modules/schedules/schedulesButtonView.php';

print' 

    </body>
</html>';