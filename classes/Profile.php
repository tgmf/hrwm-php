<?php
/*
Profile.php

*/
 
class Profile extends Base
{
    protected $tableprofiles;
    public $URLprofile;

    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableprofiles = $this->getFromConfig('tables.users_profiles'); 
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLprofile = $this->getFromConfig('redirects.profile_controller_redirect_url');  
		 
    } 
 
  
		// получить масиив с данными о пользователе (клиенте сайта) по id_user 
	public function getUserProfile(
		$id_user,	// id_user на сайте из Users (клиенты сайта)
		$ViewAll	// 1 показать, 0 не показывать
	)
	{ 
		// проверка id_user 
		if( $id_user != '' )
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableprofiles}  
					WHERE 
						id_user = :id_user
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user
							];
					 
			// получаем данные о пользователе 
			$resUserProfile = $this -> objDatabase -> Query($query, $params , 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resUserProfile) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resUserProfile); 
					echo '<br><br>'; 
				}
	
				// возвращаем ошибку
				return $resUserProfile;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					echo '<b>Ошибка! Массив пуст! (Profile, getUserProfile)</b><br><br>';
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
				echo '<b>Ошибка! id_user пуст! (в сессии нет данных)</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		}
	

	}	


	// Обновить или создать запись профайла пользователя на сайте 
	public function insertUpdateUserProfile(
		$id_user,
		$first_name_user,
		$last_name_user,
		$email,
		$phone,
		$company_name_user,
		$company_field_of_activity	
	)
	{
		// проверим есть ли запись по id_user  
		$MassCheck = $this -> getUserProfile(
				$id_user,	// id_user на сайте из Users (клиенты сайта)
				0	// 1 показать, 0 не показывать		
		);
		
		// если массив не пустой, значит есть запись, значит ее нужно обновить 
		if( !empty($MassCheck) )
		{
			// запрос в бд
			$query = "
					UPDATE 
						{$this->tableprofiles}   
					SET 
						first_name_user = :first_name_user,
						last_name_user = :last_name_user,
						email = :email,
						phone = :phone,
						company_name_user = :company_name_user,
						company_field_of_activity = :company_field_of_activity   
					WHERE 
						id_user = :id_user
					";
			// массив с переменными
			$params = 	[ 
								'first_name_user' => $first_name_user,
								'last_name_user' => $last_name_user,
								'email' => $email,
								'phone' => $phone,
								'company_name_user' => $company_name_user,
								'id_user' => $id_user,
								'company_field_of_activity' => $company_field_of_activity  
							];
					 
			// получаем данные о пользователе 
			$resUserProfile = $this -> objDatabase -> Query($query, $params , 0, 0);				
		}
		else
		{
			// массив пустой, значит нужно вставить новую запись 			
			// запрос в бд
			$query = "
					INSERT INTO 
						{$this->tableprofiles} 
							( 
							id_user, 
							first_name_user, 
							last_name_user, 
							company_name_user, 
							email, 
							phone, 
							company_field_of_activity
							) 
					VALUES 
							( 
							:id_user, 
							:first_name_user, 
							:last_name_user, 
							:company_name_user, 
							:email, 
							:phone, 
							:company_field_of_activity
							) 
					";
			// массив с переменными
			$params = 	[ 
								'first_name_user' => $first_name_user,
								'last_name_user' => $last_name_user,
								'email' => $email,
								'phone' => $phone,
								'company_name_user' => $company_name_user,
								'id_user' => $id_user,
								'company_field_of_activity' => $company_field_of_activity  
							];
					 
			// получаем данные о пользователе 
			$resUserProfile = $this -> objDatabase -> Query($query, $params , 0, 0);	
			
		}
	} 
}	
	
	
	