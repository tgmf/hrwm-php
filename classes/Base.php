<?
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
			$key	// 'tokens.BOT_TOKEN', 'apiUrl.apiUrlTG', 'tables.users' ... 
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
}