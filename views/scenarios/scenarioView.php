<?php
// описание сценария: вид страницы scenarios
// имя файла: scenarioView.php

print ' 
<!DOCTYPE html>
<html lang="ru">
<head>
  <title>Конструктор</title>
        <meta charset="UTF-8">
        <!-- Настройка viewport -->
        <meta name="viewport" content="width=device-width, initial-scale=1"> 

		<!-- Bootstrap 5.3.3 CSS -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
        
		<!-- Font Awesome (по желанию) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

		<!-- Bootstrap JS Bundle (обязательно перед </body>) -->
		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
		
		<script src="https://cdnjs.cloudflare.com/ajax/libs/jsPlumb/2.15.6/js/jsplumb.min.js"></script>
		<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>

		
		<!-- Иконки -->
		<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> 

        <!-- Твой кастомный CSS -->
        <link href="../../css/style1.css" rel="stylesheet" type="text/css">    
<style>
/* --- Ваши базовые стили (без изменений) --- */
#canvasContainer { position: relative; width: 100%; height: 90vh; overflow: auto; border: 1px solid #ccc; }
#canvas { position: relative; width: 48000px; height: 48000px; transform-origin: 0 0; background-color: #f4f7fa; background-image: linear-gradient(to right, #e0e6eb 1px, transparent 1px), linear-gradient(to bottom, #e0e6eb 1px, transparent 1px); background-size: 20px 20px; }
.block { position: absolute; width: 240px; background: #ffffff; border: 1px solid #d0d7de; padding: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); border-radius: 16px; transition: box-shadow 0.2s ease; }
.block:hover { box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08); }

.offcanvas.offcanvas-end {
    top: 3.8rem;
    bottom:0;
}

textarea { width: 100%; height: 160px; padding: 8px; box-sizing: border-box; resize: vertical; border: 1px solid #cfd8dc; border-radius: 6px; font-size: 14px; font-family: inherit; background: #fefefe; }
.offcanvas-body textarea { height: auto; min-height: 60px; }
.delete-block-btn {
    position: absolute; /* Абсолютное позиционирование */
    top: -5px;          /* Немного выше верхнего края */
    right: -5px;        /* Немного правее правого края */
    z-index: 11;        /* Убедимся, что кнопка НАД всем остальным контентом */

    /* Стили для внешнего вида кнопки */
    width: 24px;
    height: 24px;
    line-height: 22px; /* Вертикально центрирует крестик */
    text-align: center;
    background: #ffffff;
    color: #6c757d;
    border: 1px solid #dee2e6;
    border-radius: 50%; /* Делаем ее круглой */
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

.delete-block-btn:hover {
    background-color: #e63946; /* Красный при наведении */
    color: white;
    border-color: #e63946;
}
.buttons-container { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
.bot-button { background: #4a90e2; color: white; border: none; padding: 6px 10px; border-radius: 6px; text-align: center; font-size: 14px; cursor: pointer; transition: background 0.2s ease; }
.link-label { color: #000; background: #fff; padding: 2px 6px; font-size: 12px; border-radius: 4px; border: 1px solid #ccc; }

//#zoom-controls { position: fixed; bottom: 20px; right: 20px; z-index: 100; background: rgba(255, 255, 255, 0.8); padding: 5px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }  
#zoom-controls {
    position: fixed;
    top: 20px;         /* ⬆️ Переносим вверх */
    right: 20px;       /* ➡️ Оставляем справа */
    z-index: 1053;
    background: none;  /* ❌ Убираем фон */
    padding: 0;        /* ❌ Убираем отступы */
    border-radius: 0;
    box-shadow: none;  /* ❌ Убираем тень */
    display: flex;
    gap: 6px;
}
/* Общий стиль для всех скроллбаров */
::-webkit-scrollbar {
    width: 6px;      /* Вертикальный */
    height: 6px;     /* Горизонтальный */
}

/* Фон трека */
::-webkit-scrollbar-track {
    background: transparent; /* или #f1f1f1 — как тебе нравится */
}

/* Ползунок */
::-webkit-scrollbar-thumb {
    background-color: #c0c0c0;
    border-radius: 4px;
}

/* При наведении */
::-webkit-scrollbar-thumb:hover {
    background-color: #999;
}

#add-block-btn { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); width: max-content; max-width: 100vw; z-index: 100; padding: 12px 24px; font-size: 16px; font-weight: bold; color: white; background-color: #0d6efd; border: none; border-radius: 50px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); cursor: pointer; transition: all 0.2s ease-in-out; }
#add-block-btn:hover { background-color: #0b5ed7; transform: translateX(-50%) scale(1.05); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25); }
#add-block-btn:active { transform: translateX(-50%) scale(1.0); box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2); }
.block-source-point { position: absolute; right: -6px; top: 50%; transform: translateY(-50%); width: 12px; height: 12px; background-color: #6c757d; border: 2px solid white; border-radius: 50%; cursor: pointer; z-index: 10; box-shadow: 0 0 5px rgba(0,0,0,0.2); }
.block-source-point:hover { background-color: #0d6efd; }
.block.module-block { background-color: #e0f7fa; border-color: #00bcd4; }

/* Block color marking states */
.block.marked-red {
    background-color: #fee2e2 !important; /* Light red */
    border-color: #ef4444 !important;
}

.block.marked-green {
    background-color: #dcfce7 !important; /* Light green */
    border-color: #22c55e !important;
}

.block.marked-blue {
    background-color: #c1dafa !important; /* Light blue */
    border-color: #3b82f6 !important;
}

/* Smooth transition for color changes */
.block {
    transition: background-color 0.2s ease, border-color 0.2s ease;
}
    
.module-content { padding: 10px; text-align: center; }
.module-content .module-icon { font-size: 24px; color: #00838f; margin-bottom: 8px; }
.module-content .module-type { font-weight: bold; color: #006064; font-size: 14px; }
.module-content .module-name { font-style: italic; color: #455a64; font-size: 12px; margin-top: 4px; word-break: break-word; }
.module-content .module-block-name { font-weight: 600; color: #263238; font-size: 12px; margin-top: 4px; word-break: break-word; }
.start-block { border: 2px solid #198754; box-shadow: 0 0 10px rgba(25, 135, 84, 0.5); }
.start-block .block-id { font-weight: bold; color: #198754; }
.offcanvas-wide { 
    --bs-offcanvas-width: 85vw; /* Ширина - 85% от ширины видимой области экрана */
    max-width: 1400px;         /* Но не более 1400px на очень больших мониторах */
}

/* Шапка блока - простой контейнер */
.block .block-id {
    position: relative; /* Важно для позиционирования крестика внутри */
    padding-right: 25px; /* Оставляем справа место, чтобы текст не заезжал под крестик */
    font-size: 12px;
    color: #57606a;
    margin-bottom: 8px;
    border-bottom: 1px solid #f0f0f0;
    padding-bottom: 8px;
}

.timer-indicator {
    display: inline-block; /* Необходимо для фона и отступов */
    font-size: 12px;
    color: white; /* Белый цвет для контраста */
    background-color: #0d6efd; /* Синий цвет, как у коннекторов */
    border-radius: 50%; /* Делаем фон круглым */
    width: 20px; /* Задаем ширину */
    height: 20px; /* Задаем высоту */
    line-height: 20px; /* Вертикально центрируем иконку */
    text-align: center; /* Горизонтально центрируем иконку */
    margin-left: 8px;
    vertical-align: middle;
    cursor: help;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2); /* Тень для объема */
}

#mediaPreview {
    width: 100%; /* Занимать всю доступную ширину колонки */
    height: auto; /* Высота будет подстраиваться автоматически, сохраняя пропорции */
    max-width: 400px; /* Можно задать максимальную ширину на всякий случай */
    object-fit: cover; /* Это свойство красиво обрежет изображение, если оно не вписывается */
}
.block-inner-container {
    position: relative; /* Это ключ к абсолютному позиционированию дочерних элементов */
}

.points-label { min-width: 45px; justify-content: center; }
#emoji-panel { display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 8px; padding: 8px 10px; background-color: #f8f9fa; border-radius: 5px; border: 1px solid #dee2e6; }
.emoji-btn { font-size: 20px; cursor: pointer; background: none; border: none; padding: 0 4px; transition: background-color 0.2s ease; }
.emoji-btn:hover { background-color: #e9ecef; border-radius: 4px; }
#emoji-panel::-webkit-scrollbar { height: 6px; }
#emoji-panel::-webkit-scrollbar-track { background: transparent; }
#emoji-panel::-webkit-scrollbar-thumb { background-color: #ced4da; border-radius: 10px; }
#emoji-panel { scrollbar-width: thin; scrollbar-color: #ced4da transparent; }
.offcanvas-body::-webkit-scrollbar { width: 8px; }
.offcanvas-body::-webkit-scrollbar-track { background: #f8f9fa; border-radius: 10px; }
.offcanvas-body::-webkit-scrollbar-thumb { background-color: #ced4da; border-radius: 10px; border: 2px solid #f8f9fa; }
.offcanvas-body::-webkit-scrollbar-thumb:hover { background-color: #adb5bd; }
.offcanvas-body { scrollbar-width: thin; scrollbar-color: #ced4da #f8f9fa; }




============================================================
ОКОНЧАТЕЛЬНОЕ ИСПРАВЛЕНИЕ ШИРИНЫ ПОЛЯ С БАЛЛАМИ
============================================================
*/
.points-input {
    /* НЕ расти, НЕ сжиматься, базовый размер 60px. !important решает конфликт. */
    flex: 0 0 70px !important; 
    text-align: center;
}

.buttons-layout-container.layout-stack .buttons-row {
    flex-direction: column;
}

.buttons-layout-container.layout-adaptive .buttons-row {
    flex-direction: row;
}

/* Общие стили для ряда кнопок */
.buttons-row {
    display: flex;
    gap: 4px;
    margin-top: 4px;
}

/* Сначала добавим стиль для нашего нового контейнера */
.block-content-wrapper {
    padding: 8px; /* Внутренние отступы для всего контента */
    padding-top: 0; /* Убираем верхний отступ, чтобы превью прижалось к шапке */
}

/* ЗАМЕНИТЕ СТАРЫЕ СТИЛИ НА ЭТИ */
.block-media-preview {
    height: 100px; /* Можно сделать чуть повыше */
    background-color: #e9ecef;
    background-size: cover;
    background-position: center center;
    
    /* Убираем отрицательные отступы, теперь они не нужны */
    margin-bottom: 8px; /* Просто делаем отступ до textarea */
    
    /* Скругляем углы, теперь можно все */
    border-radius: 4px;
    
    /* Стили для иконки оставляем без изменений */
    display: flex;
    align-items: center;
    justify-content: center;
    color: #adb5bd;
    font-size: 24px;
    overflow: hidden;
}

/* И нужно немного поправить textarea, чтобы он не имел своих отступов */
.block .block-content-wrapper textarea {
    margin: 0; /* Убираем все внешние отступы у textarea */
    /* остальные стили для textarea остаются */
}

/* Прокручиваемый textarea получает в Chrome отдельный GPU-слой, и все линии поверх него — тоже.
   На больших сценариях это съедало видеопамять, поэтому прокрутка включается только под курсором. */
.block textarea { overflow: hidden; }
.block:not(.comment-block):hover textarea { overflow: auto; }

/* Элементы холста вне экрана не рисуем. Не display:none — jsPlumb нужны их размеры. */
#canvas > [data-offscreen] { visibility: hidden; }

/* Стили для иконки-подсказки в сайдбаре */
.form-label .fa-regular.fa-circle-question {
    cursor: help;
    color: #6c757d;
}

#canvas-context-menu {
    position: absolute; /* Позволяет точно позиционировать меню */
    display: none;      /* Скрыто по умолчанию */
    z-index: 1050;      /* Должно быть поверх холста */
}
.dropdown-item {
    cursor: pointer;
}

/*
======================================================================
  Стили для Процессора и Триггера
======================================================================
*/

/* --- СТРУКТУРА (одинаковая для обоих) --- */
.router-content, .trigger-content { text-align: center; padding: 12px 5px; flex-grow: 1; }
.router-icon, .trigger-icon { font-size: 12px; margin-bottom: 8px; }
.router-title, .trigger-title { font-weight: bold; font-size: 1.1rem; }
.router-ports-container { margin-top: auto; }
.router-port {
    font-size: 11px !important; /* Жестко задаем маленький шрифт */
    font-weight: normal !important; /* Убираем жирность, если она наследуется */
    color: #334155 !important; /* !!! ГАРАНТИРУЕМ, ЧТО ТЕКСТ ВИДИМЫЙ !!! */
    
    padding: 5px 25px 5px 8px;
    margin-top: 2px;
    text-align: left;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    position: relative;
}
.port-target-input { width: 100%; box-sizing: border-box; font-size: 11px; padding: 0 4px; border: 1px solid #cbd5e1; border-radius: 4px; background: rgba(255,255,255,0.9); color: #334155; }
.port-target-input.is-invalid { border-color: #dc3545; }
.router-port .port-target-input { float: right; width: 48px; }
.router-port-else { font-weight: bold !important; }
.router-port-handle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 10px; height: 10px; border: 2px solid white; border-radius: 50%; cursor: pointer; }

/* --- ЦВЕТОВАЯ СХЕМА ДЛЯ РОУТЕРА (ЖЕЛТЫЙ) --- */
.router-block { 
    /* !!! МЕНЯЙТЕ ШИРИНУ ТРИГГЕРА ЗДЕСЬ !!! */
    width: 180px !important;
border-color: #facc15; 
background-color: #fefce8; 
}
.router-block .block-id { color: #78350f; background-color: #fde68a; }
.router-icon { color: #ca8a04; }
.router-title { color: #854d0e; }
.router-block .router-port { border-top: 1px solid #fef08a; }
.router-block .router-port-else { background-color: rgba(254, 240, 138, 0.3); }
.router-block .router-port-handle { background-color: #0d6efd; }

/* --- ЦВЕТОВАЯ СХЕМА ДЛЯ ТРИГГЕРА (СИНИЙ/ИНДИГО) --- */
.trigger-block { 
    /* !!! МЕНЯЙТЕ ШИРИНУ ТРИГГЕРА ЗДЕСЬ !!! */
    width: 180px !important;
border-color: #6366f1; 
background-color: #eef2ff; 
}
.trigger-block .block-id { color: #312e81; background-color: #c7d2fe; }
.trigger-icon { color: #4f46e5; }
.trigger-title { color: #3730a3; }
.trigger-block .router-port { border-top: 1px solid #e0e7ff; }
.trigger-block .router-port-else { background-color: rgba(199, 210, 254, 0.3); }
.trigger-block .router-port-handle { background-color: #0d6efd; }

/* --- ПИНЫ БЛОКА МОДУЛЯ (ГОЛУБОЙ, В ТОН РАСПИСАНИЮ) --- */
.module-block .router-port { border-top: 1px solid #b2ebf2; }
.module-block .router-port-handle { background-color: #0d6efd; }

/* Нацеливаемся на кнопку по её уникальной функции onclick */
button[onclick="addTriggerBlock()"] {
    /* !!! ЦВЕТА, ВЗЯТЫЕ ИЗ БЛОКА ТРИГГЕР !!! */
    background-color: #6366f1 !important; /* Основной сиреневый/индиго цвет */
    border-color: #6366f1 !important;     /* Рамка того же цвета */
    color: white !important;              /* Белый текст для контраста */
}

/* Эффект при наведении курсора (делаем цвет чуть темнее) */
button[onclick="addTriggerBlock()"]:hover {
    background-color: #4f46e5 !important;
    border-color: #4f46e5 !important;
}

/* Comment block styles */
.block.comment-block {
    width: 180px;
    background: #fef9c3;
    border: 1px solid #fde047;
    border-radius: 4px 16px 16px 16px;
    box-shadow: 2px 3px 8px rgba(0,0,0,0.12);
    padding: 4px;
    border-top-width: 16px;
}
.block.comment-block .comment-textarea {
    width: 100%;
    border: none;
    background: transparent;
    resize: none;
    font-size: 16px;
    color: #713f12;
    overflow: hidden;
    min-height: 48px;
    outline: none;
    font-family: inherit;
    cursor: text;
    display: block;
}

/*
=====================================================
  СТИЛИ ДЛЯ КНОПОК "+ УСЛОВИЕ" В САЙДБАРЕ
=====================================================
*/

/* Создаем контейнер для кнопок, чтобы управлять ими */
#addSidebarCondition,
#addAbsoluteCondition {
    display: block;  /* Каждая кнопка занимает всю ширину */
    width: 100%;     /* Растягиваем на всю доступную ширину */
}

/* Добавляем отступ для второй кнопки */
#addAbsoluteCondition {
    margin-top: 8px; /* !!! ГЛАВНОЕ ПРАВИЛО: добавляет отступ сверху !!! */
}

/* Selection box */
#selection-box {
    position: absolute;
    border: 2px dashed #0d6efd;
    background-color: rgba(13, 110, 253, 0.1);
    pointer-events: none;
    display: none;
    z-index: 1000;
}

/* Selected block highlight */
.block.selected {
    box-shadow: 0 0 0 3px #0d6efd !important;
    z-index: 10;
}

.custom-toast-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    pointer-events: none;
}

.custom-toast {
    min-width: 300px;
    max-width: 500px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    padding: 16px;
    gap: 12px;
    margin-top: 10px;
    opacity: 0;
    transform: translateX(400px);
    transition: all 0.3s ease;
    pointer-events: auto;
}

.custom-toast-show {
    opacity: 1;
    transform: translateX(0);
}

.custom-toast-success {
    border-left: 4px solid #0d6efd;
}

.custom-toast-warning {
    border-left: 4px solid #ffc107;
}

.custom-toast-error {
    border-left: 4px solid #dc3545;
}

.custom-toast-icon {
    font-size: 24px;
    font-weight: bold;
    flex-shrink: 0;
}

.custom-toast-success .custom-toast-icon {
    color: #0d6efd;
}

.custom-toast-warning .custom-toast-icon {
    color: #ffc107;
}

.custom-toast-error .custom-toast-icon {
    color: #dc3545;
}

.custom-toast-message {
    flex: 1;
    color: #333;
    font-size: 14px;
    line-height: 1.4;
}

.custom-toast-close {
    background: none;
    border: none;
    font-size: 24px;
    color: #999;
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    flex-shrink: 0;
    line-height: 1;
    transition: color 0.2s;
}

.custom-toast-close:hover {
    color: #333;
}

/* --- Режим просмотра: сценарий редактирует кто-то другой --- */
#view-only-bar {
    position: sticky;
    top: var(--admin-header-h);
    z-index: 1019; /* под шапкой и ее выпадающими меню */
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px 12px;
    padding: 10px 16px;
    background: #ffc107;
    color: #212529;
}
.view-only #canvasContainer { border: 4px solid #ffc107; }
.view-only #canvas { background-color: #fff8e1; }
.view-only #add-block-btn,
.view-only .delete-block-btn,
.view-only #block-context-menu li:not(:first-child),
body:not(.view-only) .view-only-badge { display: none; }
.view-only .block { cursor: default; }
.view-only .router-port-handle, .view-only .block-source-point { pointer-events: none; }

</style>

</head>
<body>
';

require_once '../../views/menuView.php';
require_once '../../views/scenarios/scenarioContentView.php';

print ' 

    </body>
</html>';
