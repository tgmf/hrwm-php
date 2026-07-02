<?
	// описание сценария: вид страниы тестов
	// имя файла: formView.php
	// 
//echo 'Это вид страницы входа!'.'<br>';

// Инициализация переменных
$id_input = '';
$placeholder = '';
$position = '';
$disabled = '';
$type = 'text';
$id = '';

// если не disabled 
if( $StatusViewBtnLogin != "disabled" )
{


	
$objView -> viewHeader(
							'0',  			// количество столбцов которое занимает контейнер с заголовком
							'card-title text-center mb-4',		// позиция контейнера с заголовоком на экране (центр container text-center, слева, справа)
							'0',   		// количество столбцов которое отступает слева контейнер с заголовком
							'Вход на сайт',   		// текст самого заголовка
							'h3'  	// размер заголовка от h1 до h6
						);
						
$labelLogin = 'Введите ваш логин';
$labelPass = 'Введите ваш пароль';

if( $getError == 'errorValidationLogin' )
{
	$labelLogin = 'Неверный логин';
}

if( $getError == 'errorCheckLogin' )
{
	$labelLogin = '<div class = "text-danger">Неверный логин</div>';
}

if( $getError == 'errorValidationPassword' )
{
	$labelPass = '<div class = "text-danger">Неверный пароль</div>';
}

if( $getError == 'errorCheckPassword' )
{
	$labelPass = '<div class = "text-danger">Неверный пароль</div>';
}


print '<div class="mb-2">';

	// вид инпута логин
$objView -> viewInput(
						$id_input,			//  id элемента для опознования js
						true,
						'12', 				// 
						'0',			// 
						'required', 			// 
						'Логин', 			// надпись для инпута
						$labelLogin, 			// текст надписи под инпутом текст подсказки
						$placeholder, 		// подсказка внутри
						$position, 			// позиция всего блока по центру
						'form-control', 			// класс для js на инпуте 
						$disabled, 			// закрыто к заполнению или нет
						$Login,				// что внутри
						$type, 				// тип инпута текст номер имейл и т.д.
						'text-muted',  			// text-muted text-danger
						'view',	// свойство которые возвращает или показывает элемент retutn view
						'login',				// имя формы которой принадлежит инпут
						'log',				// имя самого инпута для метода POST 
						'32'			// длина вводимых символов в инпут 
						);

print '</div>';	

print '<div class="mb-2">';
	// вид инпута пароль
$objView -> viewInput(
						$id_input,			//  id элемента для опознования js
						true,
						'12', 				// 
						'0',				// 
						'required', 		// 
						'Пароль', 			// надпись для инпута
						$labelPass, 			// текст надписи под инпутом текст подсказки
						$placeholder, 		// подсказка внутри
						'', 			// позиция всего блока по центру
						'form-control', 			// класс для js на инпуте 
						$disabled, 			// закрыто к заполнению или нет
						$Password,				// что внутри
						'password', 				// тип инпута текст номер имейл и т.д.
						'text-muted',  			// text-muted text-danger
						'view',				// свойство которые возвращает или показывает элемент retutn view
						'login',			// имя формы которой принадлежит инпут
						'pass',				// имя самого инпута для метода POST 
						'32'				// длина вводимых символов в инпут 
						);
	
print '</div>';					


	
print '<div class="offset-md-0 d-grid">'; 
$objView -> veiw_one_button(
							'12',						// длина в блоках
							'0',						// отступ слева
							'Войти',					// имя кнопки на самой кнопке
							'btn btn-success btn-lg',			// класс кнопки btn btn-primary btn-lg
							$id,						// id кнопки
							'submit',					// сабмит или буттон
							'view', 					// показывать или возвращать
							'login',					// id формы
							$config['baseDomain'] . '/processing/loginProc.php',	// ссылка на обработчик
							'login',					// форма к которой привязана кнопка
							'btnLogin', 					// имя для предеачи по POST
							1 					// имя для предеачи по POST
	);
}
print '</div>';			

if (!empty($_SESSION['error_message'])) {
    echo '<div style="color: red;">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']); // удаляем после показа
}


if( $StatusViewBtnLogin == "disabled" )
{
	$objView -> viewHeader(
								'8',  			// количество столбцов которое занимает контейнер с заголовком
								'',		// позиция контейнера с заголовоком на экране (центр container text-center, слева, справа)
								'4',   		// количество столбцов которое отступает слева контейнер с заголовком
								'<div class="mb-2 text-danger">Доступ временно ограничен. Попробуйте зайти позже.</div>',   		// текст самого заголовка
								'h6'  	// размер заголовка от h1 до h6
							);
							
	$objView -> viewHeader(
								'8',  			// количество столбцов которое занимает контейнер с заголовком
								$position,		// позиция контейнера с заголовоком на экране (центр container text-center, слева, справа)
								'4',   		// количество столбцов которое отступает слева контейнер с заголовком
								'<div class="mb-5">Ваш IP-адрес: '.$ip.'</div>',   		// текст самого заголовка
								'h7'  	// размер заголовка от h1 до h6
							);							
}



						
?> 