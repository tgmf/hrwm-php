<?php

//	userContentView.php
//	вид настроек входа 
//
//

$id_user = $MassUser[0]['id_user'];
$login = $MassUser[0]['login'];
$password = $MassUser[0]['password'];
$ip = $MassUser[0]['ip'];
$rights = $MassUser[0]['rights'];
$id_user_tg = $MassUser[0]['id_user_tg'];

/* echo 'id_user: ' . $id_user . '<br>';
echo 'login: ' . $login . '<br>';
echo 'password: ' . $password . '<br>';
echo 'ip: ' . $ip . '<br>';
echo 'rights: ' . $rights . '<br>';
echo 'id_user_tg: ' . $id_user_tg . '<br><br>'; */

// print_r($MassUserProfile);

/*****************************************************************************************************************
 *
 *  Форма настроеквхода клиента через методы viewInput, viewTextarea и veiw_one_button
 *
 *****************************************************************************************************************/


echo '<form id="userForm" name="userForm" method="POST" action="../../siteRouter.php?page=save_user_settings">';

// Контейнер всей формы
echo '<div class="container mt-4">'; 

	$objView->viewHeader(
			$col, 
			$position, 
			$offset, 
			'Настройки входа', 
			'h3'
	);

	// ошибка из userProc.php, показываем один раз
	if (!empty($_SESSION['user_settings_error'])) {
		echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['user_settings_error']) . '</div>';
		unset($_SESSION['user_settings_error']);
	}
 

			// Поле "id клиента"
			$objView->viewInput(
				'id_user',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'id клиента',     // label
				'',            // small
				'', 		// placeholder
				'',            // position
				'',            // class
				'disabled',            // disabled
				$id_user,            // value (можно сюда подставить данные из БД)
				'text',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'id_user',   	// name
				100            // maxlength
			);


			// Поле "Права"
			$objView->viewInput(
				'rights',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'Права',     // label
				'',            // small
				'', 		// placeholder
				'',            // position
				'',            // class
				'disabled',            // disabled
				$rights,            // value (можно сюда подставить данные из БД)
				'text',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'rights',   	// name
				100            // maxlength  
			);	


			// Поле "Ip-адрес"
			$objView->viewInput(
				'ip',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'Ip-адрес',     // label
				'',            // small
				'', 		// placeholder
				'',            // position
				'',            // class
				'disabled',            // disabled
				$ip,            // value (можно сюда подставить данные из БД)
				'text',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'ip',   	// name
				100            // maxlength  
			); 
	 
			// Строка с login
			$objView->viewInput(
				'login',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'Логин',     // label
				'',            // small
				'', 		// placeholder
				'',            // position
				'',            // class
				'',            // disabled
				$login,            // value (можно сюда подставить данные из БД)
				'text',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'login',   	// name
				100            // maxlength           
			);


		
			// Строка с password
			$objView->viewInput(
				'password',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'Пароль',     // label
				'',            // small
				'Оставьте пустым, чтобы не менять', 		// placeholder
				'',            // position
				'',            // class
				'',            // disabled
				'',            // value — пароль (хеш) в страницу не выводим
				'password',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'password',   	// name
				100            // maxlength           
			);
			
			// Текущий пароль: нужен для смены логина или пароля
			$objView->viewInput(
				'current_password',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'Текущий пароль',     // label
				'',            // small
				'Нужен для смены логина или пароля', 		// placeholder
				'',            // position
				'',            // class
				'',            // disabled
				'',            // value
				'password',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'current_password',   	// name
				64            // maxlength           
			);
			
			// Поле "id_user_tg"
			$objView->viewInput(
				'id_user_tg',   // id_input
				true,
				6,             // col (на половину строки)
				'',            // offset
				'',    // required
				'id в Telegram',     // label
				'',            // small
				'', 		// placeholder
				'',            // position
				'',            // class
				'',            // disabled
				$id_user_tg,            // value (можно сюда подставить данные из БД)
				'text',        // type
				'',            // text
				'view',        // view_or_return
				'userForm', // form
				'id_user_tg',   	// name
				100            // maxlength  
			);
 



// Кнопка "Сохранить"
$objView->veiw_one_button(
    2,              // col (на 4 колонки)
    0,              // offset (чтобы выровнять по центру)
    'Сохранить',    // textBtn
    'btn btn-success btn-lg w-100',  // classBtn
    'saveBtn',      // id
    'submit',       // type
    'view',         // view_or_return
    'userForm',  // formId
    '../../siteRouter.php?page=save_user_settings', // action
    'userForm',  // formName
    'save_user_settings',  // nameBtn
    0 				 // Recaptcha 1 вкл 0 выкл 
);

echo '</div>'; // Закрытие контейнера
echo '</form>';

?>


