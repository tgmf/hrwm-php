<?

//	profileContentView.php
//	вид профайла 
//
//


// echo 'id_user: ' . $id_user . '<br>';
// echo 'login: ' . $login . '<br>';
// echo 'password: ' . $password . '<br>';
// echo 'ip: ' . $ip . '<br>';
// echo 'rights: ' . $rights . '<br>';
// echo 'id_user_tg: ' . $id_user_tg . '<br>';

// print_r($MassUserProfile);

/*****************************************************************************************************************
 *
 *  Форма профиля клиента через методы viewInput, viewTextarea и veiw_one_button
 *
 *****************************************************************************************************************/


echo '<form id="profileForm" name="profileForm" method="POST" action="../../siteRouter.php?page=save_profile">';

// Контейнер всей формы
echo '<div class="container mt-4">'; 

	// Строка 
	echo '<div class="row">';
		echo '<div class="col-md-6">';
		
		$objView->viewHeader(
				$col, 
				$position, 
				$offset, 
				'Клиент', 
				'h3'
		);

		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">'; 
		
		$objView->viewHeader(
				$col, 
				$position, 
				$offset, 
				'Компания', 
				'h3'
		);

		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 
	
	
	// Строка 
	echo '<div class="row">';
		echo '<div class="col-md-6">';

			// Поле "Имя"
			$objView->viewInput(
				'first_name_user',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'Имя',          // label
				'',             // small
				'Введите ваше имя',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['first_name_user'],             // value (можно сюда подставить данные из БД)
				'text',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'first_name_user',   // name
				100             // maxlength
			);

		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">';
		
			// Поле "Название компании"
			$objView->viewInput(
				'company_name_user',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'Название компании',          // label
				'',             // small
				'Введите название компании',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['company_name_user'],             // value (можно сюда подставить данные из БД)
				'tel',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'company_name_user',   // name
				100             // maxlength
			);

		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 

	// Строка с полями 
	echo '<div class="row">';
		echo '<div class="col-md-6">';

			// Поле "Фамилия"
			$objView->viewInput(
				'last_name_user',    // id_input
				12,              // col (вторая половина строки)
				'',             // offset
				'',     // required
				'Фамилия',      // label
				'',             // small
				'Введите вашу фамилию',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['last_name_user'],             // value
				'text',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'last_name_user',    // name
				100             // maxlength
			);

		echo '</div>'; // Конец строки $login
		echo '<div class="col-md-6">';

			// Поле "Сфера деятельности"
			$objView->viewInput(
				'company_field_of_activity',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'Сфера деятельности',          // label
				'',             // small
				'Введите сферу деятельности',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['company_field_of_activity'],             // value (можно сюда подставить данные из БД)
				'tel',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'company_field_of_activity',   // name
				100             // maxlength
			);

		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 
	
	
	// Строка с полями 
	echo '<div class="row">';
		echo '<div class="col-md-6">';

			// Поле "Email"
			$objView->viewInput(
				'email',        
				12,              
				'',             
				'',     
				'Email',        
				'',             
				'example@mail.com', 
				'',             
				'',             
				'',             
				$MassUserProfile[0]['email'],             
				'email',        
				'',             
				'view',         
				'profileForm',  
				'email',        
				150  
			);

		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">';
		


		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 

	// Строка с полями 
	echo '<div class="row">';
		echo '<div class="col-md-6">';

			// Поле "Мобильный"
			$objView->viewInput(
				'phone',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'Мобильный',          // label
				'',             // small
				'Введите ваше номер телефона',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['phone'],             // value (можно сюда подставить данные из БД)
				'tel',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'phone',   // name
				100             // maxlength
			);

		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">';

		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 


	// Строка с полями 
	echo '<div class="row">';
		echo '<div class="col-md-6">';

/* 			// Поле "user_tg_chat_id" 
			$objView->viewInput(
				'user_tg_chat_id',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'ЛС chat_ids',          // label
				'',             // small
				'Введите ваши ЛС chat_id для уведомлений через ,',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['user_tg_chat_id'],             // value (можно сюда подставить данные из БД)
				'text',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'user_tg_chat_id',   // name
				100             // maxlength
			); */
			
		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">';
		
		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 


	// Строка с полями 
	echo '<div class="row">';
		echo '<div class="col-md-6">';
/* 
			// Поле "group_tg_chat_id" 
			$objView->viewInput(
				'group_tg_chat_id',   // id_input
				12,              // col (на половину строки)
				'',             // offset
				'',     // required
				'Групповой chat_id',          // label
				'',             // small
				'Введите ваш групповой chat_id для уведомлений',  // placeholder
				'',             // position
				'',             // class
				'',             // disabled
				$MassUserProfile[0]['group_tg_chat_id'],             // value (можно сюда подставить данные из БД)
				'text',         // type
				'',             // text
				'view',         // view_or_return
				'profileForm',  // form
				'group_tg_chat_id',   // name
				100             // maxlength
			); */
		echo '</div>'; // Конец строки 
		echo '<div class="col-md-6">';

		echo '</div>'; // Конец строки 
	echo '</div>'; // Конец строки 


// Кнопка "Сохранить"
$objView->veiw_one_button(
    2,              // col (на 4 колонки)
    0,              // offset (чтобы выровнять по центру)
    'Сохранить',    // textBtn
    'btn btn-success btn-lg w-100',  // classBtn
    'saveBtn',      // id
    'submit',       // type
    'view',         // view_or_return
    'profileForm',  // formId
    '../../siteRouter.php?page=save_profile', // action
    'profileForm',  // formName
    'save_profile',  // nameBtn
    0 				 // Recaptcha 1 вкл 0 выкл 
);

echo '</div>'; // Закрытие контейнера
echo '</form>';

?>


