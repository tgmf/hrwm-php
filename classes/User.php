<?
/*
User.php

*/
 
class User extends Base
{
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableUsers = $this->getFromConfig('tables.users'); 
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLuser = $this->getFromConfig('redirects.users_controller_redirect_url');  
		 
    } 
 
		// получить масиив с данными о пользователе (клиенте сайта) по login 
	public function getUser(
		$login,	// login на сайте из Users (клиенты сайта)
		$ViewAll	// 1 показать, 0 не показывать
	)
	{ 
		// проверка id_user 
		if( $login != '' )
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableUsers}  
					WHERE 
						login = :login
					";
			// массив с переменными
			$params = 	[ 
								'login' => $login
							];
					 
			// получаем данные о пользователе 
			$resUser = $this -> objDatabase -> Query($query, $params , 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resUser) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resUser); 
					echo '<br><br>'; 
				}
	
				// возвращаем ошибку
				return $resUser;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					echo '<b>Ошибка! Массив пуст! (User, getUser)</b><br><br>';
				}
				
				// возвращаем ошибку 
				return false; 
			}						
		}
		else
		{	
			// Отладка если надо показать 
			if( $ViewAll == 1 )
			{
				echo '<b>Ошибка! login пуст! (в сессии нет данных)</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		}
	

	}	  



	// Обновить запись в Users пользователя на сайте 
	public function UpdateUsersByIdUser(
		$id_user,
		$login,
		$password,
		$id_user_tg
	)
	{
		echo 'id_user_tg ёба '.$id_user_tg.'<br>';
		echo 'login ёба '.$login.'<br>';
		echo 'password ёба '.$password.'<br>';
		echo 'id_user ёба '.$id_user.'<br>';
		
			// запрос в бд
			$query = "
					UPDATE 
						{$this->tableUsers}   
					SET 
						login = :login,
						password = :password,
						id_user_tg = :id_user_tg
					WHERE 
						id_user = :id_user
					";
			// массив с переменными
			$params = 	[ 
								'login' => $login,
								'password' => $password,
								'id_user_tg' => $id_user_tg,
								'id_user' => $id_user 
							];
					 
			// получаем данные о пользователе 
			$this -> objDatabase -> Query($query, $params , 0, 0);				

	} 
	
	
}	
	
	
	