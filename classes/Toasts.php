<?php
/*
Toasts.php
класс для вывода уведомлений пользоватеелю на экран по завершению какого-то действия об его результате


*/
 
class Toasts extends Base
{
    protected $tableToasts;
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableToasts = $this->getFromConfig('tables.toasts');  
		 
    }  
		// получаем доступ к объекту objView
	public function getobjView(View $objView)
	{
		$this -> objView = $objView;
	}


	// вывести сообщение 
// Метод для отображения тоста с указанием типа уведомления
public function viewToast($Toast, $type_toast = 'success')
{
    // Определяем параметры в зависимости от типа уведомления
    switch ($type_toast) {
        case 'success':
            $icon = '✅'; // Иконка успеха
            $ariaRole = 'status';
            $ariaLive = 'polite';
            break;
        case 'warning':
            $icon = '⚠️'; // Иконка предупреждения
            $ariaRole = 'status';
            $ariaLive = 'polite';
            break;
        case 'error':
            $icon = '❌'; // Иконка ошибки
            $ariaRole = 'alert';
            $ariaLive = 'assertive';
            break;
        default:
            $icon = 'ℹ️'; // Иконка по умолчанию
            $ariaRole = 'status';
            $ariaLive = 'polite';
            break;
    }

    echo '
    <!-- Контейнер для тостов -->
    <div class="position-fixed top-50 start-50 translate-middle p-3" style="z-index: 1055">
        <div class="toast show" role="' . $ariaRole . '" aria-live="' . $ariaLive . '" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto">Уведомление</strong>
                <small>только что</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Закрыть"></button>
            </div>
            <div class="toast-body d-flex align-items-center">
                <span class="me-2">' . $icon . '</span>
                <span>' . $Toast . '</span>
            </div>
        </div>
    </div>';
}






	// Кому показывать уведомление: человеку, который вошёл. Вызовы передают и id_user, и номер аккаунта, а в одном
	// аккаунте может работать несколько человек
	private function recipient($id_user)
	{
		return $_SESSION['id_user'] ?? $id_user;
	}

	// получить последнее сообщение из таблицы 
	public function takeToast(
			$id_user	// id пользователя на сайте ,
	)
	{
			$id_user = $this->recipient($id_user);
			//  
			$query = "
				SELECT 
					* 
				FROM 
					{$this->tableToasts}  
				WHERE 
					id_user = :id_user   
				AND
					status != :status
				ORDER BY 
					toasts.id_toast DESC	
				LIMIT 
					1
			";

			// Параметры для подстановки в SQL-запрос (вместо :token и т.д.)
			$params = [ 
						'id_user' => $id_user,
						'status' => 1
			];

			// Выполняем запрос к базе данных
			$res = $this->objDatabase->Query($query, $params, 1, 1); 
			
			
			// сразу же ставим статус что показали уже 1 раз сообщение и хватит  
			$query = "
				UPDATE
					{$this->tableToasts}  
				SET 
					status = :status   
				WHERE
					id_user = :id_user  
			";

			// Параметры для подстановки в SQL-запрос (вместо :token и т.д.)
			$params = [ 
						'status' => 1,
						'id_user' => $id_user
			];

			// Выполняем запрос к базе данных
			$this->objDatabase->Query($query, $params, 0, 0); 	
			
			
			return [$res[0]['toast'] ?? '', $res[0]['type_toast'] ?? ''];
	}

	// внести сообщение в таблицу 
	public function insertToast(
			$id_user,		// id пользователя на сайте 
			$toast,			// текст самого сообщение
			$type_toast		// 	тип (предупреждение, объявление и т.п.)	
	)
	{
		$id_user = $this->recipient($id_user);

		// делаем проверку есть ли id_user 
		if( isset($id_user) )
		{
			// сначала проверяем есть ли такой бот по токену 
			$query = "
				INSERT INTO 
					{$this->tableToasts}  
						(
							id_user, 
							date_time_toast, 
							toast, 
							type_toast, 
							status
						) 
				VALUES 	
						(
							:id_user, 
							:date_time_toast, 
							:toast, 
							:type_toast, 
							:status
						) 		
			             
			";

			// Параметры для подстановки в SQL-запрос (вместо :token и т.д.)
			$params = [ 
						'id_user' => $id_user,
						'date_time_toast' => date('Y-m-d H:i:s'),
						'toast' => $toast,
						'type_toast' => $type_toast,
						'status' => 0
			];

			// Выполняем запрос к базе данных
			$this->objDatabase->Query($query, $params, 0, 0);   			
		}
  		
	}






	
} 
 