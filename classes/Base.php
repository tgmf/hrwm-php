<?php
/*
	абстрактный класс
*/

abstract class Base
{
    protected $config;
    protected $objDatabase;
    
    // Common dependencies injected via getter methods
    protected $objToasts;
    protected $objTGbot;
    protected $objHistory;
    protected $objVariableManager;
    protected $objScheduleModule;
    protected $objBots;
    protected $objData;

    // Базовый конструктор принимает конфиг
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    // Метод для редиректа
	public function redirect($url) 
	{
		// Очищаем буфер вывода если он есть
		while (ob_get_level()) {
			ob_end_clean();
		}
		
		// Принудительно сбрасываем любые оставшиеся буферы
		if (function_exists('ob_flush')) {
			@ob_flush();
		}
		if (function_exists('flush')) {
			@flush();
		}
		
		// Пробуем использовать HTTP заголовок
		if (!headers_sent()) {
			header('Location: ' . $url);
			exit();
		}
		
		// Если заголовки уже отправлены, используем JavaScript
		echo "<script> window.setTimeout(function() { window.location = '{$url}'; }, 1); </script>";
		exit();
	}	
	
		// получаем  из конфига 
	public function getFromConfig(
			$key	// 'apiUrl.apiUrlTG', 'tables.users' ... 
	)
	{
		$keys = explode('.', $key); // разбиваем ключ типа 'tables.users' на ['tables', 'users']
		$value = $this->config;

		foreach ($keys as $k) {
			if (isset($value[$k])) {
				$value = $value[$k];
			} else {
				throw new Exception("Ключ '{$key}' не найден в конфиге.");
			}
		}
		return $value;
	}
	
		// получаем доступ к объекту с соединением с БД objDatabase
	public function getObjDatabase(Data $objDatabase)
	{
		$this -> objDatabase = $objDatabase;
	}
	// CSRF: one per-session token for all admin forms that edit the public site (blog, pages, settings) and for the
	// image upload endpoint. The session must be started by the caller.
	public function getCsrfToken()
	{
		if (empty($_SESSION['blog_csrf'])) {
			$_SESSION['blog_csrf'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['blog_csrf'];
	}

	public function checkCsrf($token)
	{
		return !empty($_SESSION['blog_csrf']) && is_string($token) && hash_equals($_SESSION['blog_csrf'], $token);
	}

	// Cyrillic -> Latin with an explicit map (no iconv), lowercase, [a-z0-9-], max 190
	public function slugify($text)
	{
		static $map = [
			'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh',
			'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
			'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
			'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
			'я' => 'ya', 'і' => 'i', 'ї' => 'yi', 'є' => 'ye', 'ґ' => 'g',
		];

		$text = strtr(mb_strtolower((string) $text, 'UTF-8'), $map);
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		$text = trim($text, '-');
		$text = trim(substr($text, 0, 190), '-');
		return $text === '' ? 'post' : $text;
	}
}