<?php

// botsButtonView.php
// футер 


// создаём кнопку Корзина слева снизу
$objView->viewBasket(
    '90px',         // отступ снизу (например, '90px')
    '90px',           // отступ слева (например, '90px')
    'Список действующих ботов',             // подсказка при наведении
    '../../siteRouter.php',             // путь до siteRouter.php (без параметров)
    'work_bots',            // значение для page (например, 'basket_delete_bots')
    $id_user,              // ID пользователя
    1,        // статус (1 — удалённый)
    'btn btn-success shadow',   // CSS классы кнопки
    'bi bi-check2-square',                    // CSS классы иконки
    $extraStyle = ''                               // Дополнительные inline-стили (необязательно)
);



