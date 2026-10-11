<?php
// classes/Data.php 
// Класс Data — отвечает за работу с базой данных (подключение + все действия)
class Data 
{
    public $pdo; // подключение к БД через PDO
    private $config; // файл конфикурации
    private $lastError = ''; // текст последней ошибки Query()

    // Конструктор
    public function __construct(
				array $config, // файл конфикурации 
				$dieOnError = true // false: при ошибке подключения бросить PDOException вместо die() (публичный сайт)
	) 
	{
		// файл конфикурации 
        $this->config = $config;

        try 
		{
			// Достаём параметры подключения из конфига
			$host = $this->config['db']['host'];
			$dbname = $this->config['db']['database'];
			$user = $this->config['db']['user'];
			$pass = $this->config['db']['password'];

			// Формируем DSN строку
			$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

			// Создаём подключение
				$this->pdo = new PDO($dsn, $user, $pass, $dieOnError ? [] : [PDO::ATTR_TIMEOUT => 3]);
				$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
				
				// Устанавливаем кодировку соединения на utf8mb4 для поддержки emoji
				$this->pdo->exec("SET NAMES utf8mb4");

		} 
			
		catch (PDOException $e) 
		{
			if (!$dieOnError) {
				throw $e;
			}
			die("Ошибка подключения к базе данных: " . $e->getMessage());
		}
	}

	// Текст ошибки последнего неудачного Query() (пусто, если ошибок не было)
	public function getLastError() {
		return $this->lastError;
	}

	public function getPDO() {
		return $this->pdo;
	}

    /**
     * Returns the last inserted row ID from the most recent INSERT.
     * @return int
     */
    public function lastInsertId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Начинает транзакцию.
     * @return bool
     */
    public function beginTransaction(): bool {
        return $this->pdo->beginTransaction();
    }

    /**
     * Подтверждает транзакцию.
     * @return bool
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Откатывает транзакцию.
     * @return bool
     */
    public function rollBack() {
        return $this->pdo->rollBack();
    }

    // Универсальный метод выполнения SQL-запросов с параметрами
	public function Query(
					$sql, 
					$params = [], 
					$fetchAll = true, 
					$assoc = true
	) 
	{
		try {
			// Готовим запрос (prepared statement)
			$stmt = $this->pdo->prepare($sql);

			// Выполняем запрос с параметрами
			$result = $stmt->execute($params);

			// Определяем тип запроса по первому слову
			$sqlType = strtoupper(trim(explode(' ', trim($sql))[0]));

			// Для INSERT, UPDATE, DELETE возвращаем результат выполнения или количество затронутых строк
			if (in_array($sqlType, ['INSERT', 'UPDATE', 'DELETE'])) {
				return $stmt->rowCount();
			}

			// Для SELECT выбираем режим выборки данных
			$fetchMode = $assoc ? PDO::FETCH_ASSOC : PDO::FETCH_OBJ;

			// Если нужно получить все строки — fetchAll
			if ($fetchAll) 
			{
				return $stmt->fetchAll($fetchMode);
			} 
			else 
			{
				return $stmt->fetch($fetchMode);
			}

		} catch (PDOException $e) {
			// Обработка ошибки запроса
			//echo "Ошибка выполнения запроса: " . $e->getMessage();
			$this->lastError = $e->getMessage();
			return false;
		}
	}

    /**
     * Creates a fresh database connection using the same config.
     * Useful after long operations that may cause connection timeouts.
     * 
     * @param bool $updateSelf If true, updates $this->pdo. If false, just returns new PDO.
     * @return PDO Fresh PDO connection
     */
    public function getFreshConnection($updateSelf = true)
    {
        try {
            $host = $this->config['db']['host'];
            $dbname = $this->config['db']['database'];
            $user = $this->config['db']['user'];
            $pass = $this->config['db']['password'];

            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

            $pdo = new PDO($dsn, $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("SET NAMES utf8mb4");

            // ⭐ Update internal connection if requested
            if ($updateSelf) {
                $this->pdo = $pdo;
            }

            return $pdo;

        } catch (PDOException $e) {
            error_log("Error creating fresh connection: " . $e->getMessage());
            throw $e;
        }
    }
	
    // Получить первый вопрос (по SerialNumber)
    public function get_first_question() {
        $stmt = $this->pdo->query("SELECT * FROM db_qualification_candidate WHERE VisibleStatus = 'Visible' ORDER BY SerialNumber ASC LIMIT 1");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Получить вопрос по SerialNumber
    public function get_question_by_serial($serial) {
        $stmt = $this->pdo->prepare("SELECT * FROM db_qualification_candidate WHERE SerialNumber = ?");
        $stmt->execute([$serial]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Получить следующий вопрос
    public function get_next_question($current_serial) {
        $stmt = $this->pdo->prepare("SELECT * FROM db_qualification_candidate WHERE SerialNumber > ? AND VisibleStatus = 'Visible' ORDER BY SerialNumber ASC LIMIT 1");
        $stmt->execute([$current_serial]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

		// Сохранить ответ пользователя
    public function save_answer
	(
									$user_id, 
									$serial, 
									$variant_number, 
									$question_text, 
									$answer_text, 
									$balls 
	)
	{
		$created_datetime = date('Y-m-d H:i:s');
		
        $stmt = $this->pdo->prepare("
            INSERT INTO 
				db_qualification_candidate_answers 
					(
						UserId, 
						IdQuestion, 
						IdAnswer, 
						Question, 
						Answer, 
						CreatedDateTime, 
						Balls
					)
            VALUES 
					(
						?, 
						?, 
						?, 
						?, 
						?, 
						?, 
						?
					)
        ");
		
        $stmt->execute([
            $user_id,
            $serial,
            $variant_number,
            $question_text,
            $answer_text,
            $created_datetime,
            $balls
        ]);
    }
	
		// получить следующий вопрос из таблицы анкеты (квалификация кандидата) 
	function getNextQuestion(
							$user_id	// user_id
	)
	{
       $stmt = $this->pdo->prepare("
            SELECT
				* 
			FROM
				db_qualification_candidate
			WHERE 
				SerialNumber 
			NOT IN (
                SELECT 
					IdQuestion 
				FROM 
					db_qualification_candidate_answers 
				WHERE 
					UserId = :user_id
            )
            ORDER BY 
				SerialNumber ASC
            LIMIT 1
        ");
        $stmt->execute(['user_id' => $user_id]);
        $next_question = $stmt->fetch(PDO::FETCH_ASSOC);
		
		// вернем 
		return $next_question;
	}	

    // Получить все ответы пользователя
    public function get_all_answers($user_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM db_qualification_candidate_answers WHERE UserId = ? ORDER BY IdQuestion ASC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
 
    // Получить количество колонок, начинающихся на "Var" в таблице db_qualification_candidate
    public function getVarColumnCount()
    {
        // SQL-запрос к системной таблице INFORMATION_SCHEMA.COLUMNS
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) AS VarColumnCount
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_NAME = 'db_qualification_candidate'
              AND COLUMN_NAME LIKE 'Var%'
        ");

        // Выполняем запрос
        $stmt->execute();

        // Получаем результат
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Возвращаем количество колонок
        return $result ? intval($result['VarColumnCount']) : 0;
    }


/**
     * Обновляет файл со схемой базы данных.
     * Проходит по всем таблицам, парсит их структуру и сохраняет в PHP-файл.
     * 
     * @param string $filePath Полный путь к файлу, куда будет сохранена схема.
     * @return bool True в случае успеха, false в случае ошибки.
     */
    public function updateSchemaFile($filePath)
    {
        try {
            // 1. Получаем список всех таблиц из текущей базы данных
            $tablesList = $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
			
			var_dump($tablesList);

            if (empty($tablesList)) {
                // Если таблиц нет, можно создать пустой файл для консистентности
                $fileContent = "<?php\n\n// База данных пуста. Бэкап от " . date('Y-m-d H:i:s') . "\n\n\$tables = [];\n";
                file_put_contents($filePath, $fileContent);
                return true;
            }

            $finalSchemaArray = [];

            // 2. Проходим по каждой таблице
            foreach ($tablesList as $tableName) {
                // Получаем полный CREATE TABLE запрос
                $stmt = $this->pdo->query("SHOW CREATE TABLE `{$tableName}`");
                $createTableStatement = $stmt->fetch(PDO::FETCH_ASSOC)['Create Table'];

                $columns = [];
                // Используем регулярное выражение для парсинга определений столбцов
                preg_match_all('/^\s*`(.+?)`\s(.+?),?$/m', $createTableStatement, $matches, PREG_SET_ORDER);
                
                foreach ($matches as $match) {
                    $columnName = $match[1];
                    // Убираем возможные запятые в конце строки определения
                    $columnDefinition = rtrim(trim($match[2]), ',');
                    
                    // Отфильтровываем строки с ключами (PRIMARY KEY, KEY, UNIQUE KEY, CONSTRAINT)
                    if (strpos(strtoupper($columnDefinition), 'KEY ') === false && strpos(strtoupper($columnDefinition), 'CONSTRAINT ') === false) {
                         $columns[$columnName] = $columnDefinition;
                    }
                }
                
                if (!empty($columns)) {
                    $finalSchemaArray[$tableName] = $columns;
                }
            }

            // 3. Формируем содержимое PHP-файла
            $fileContent = "<?php\n\n";
            $fileContent .= "/*\n";
            $fileContent .= "*\tФайл с таблицами проекта \n";
            $fileContent .= "*\tАвтоматически сгенерировано: " . date('Y-m-d H:i:s') . "\n";
            $fileContent .= "*/\n\n";
            $fileContent .= "\$tables = [\n\n";

            foreach ($finalSchemaArray as $tableName => $columns) {
                $fileContent .= "    '{$tableName}' => [\n";
                foreach ($columns as $columnName => $columnDefinition) {
                    $definitionString = str_replace("'", "\'", $columnDefinition);
                    $fileContent .= "        '{$columnName}' => '{$definitionString}',\n";
                }
                $fileContent .= "    ],\n\n";
            }

            // Убираем последнюю лишнюю запятую и перенос строки
            $lastCommaPos = strrpos($fileContent, ",\n\n");
            if ($lastCommaPos !== false) {
                $fileContent = substr_replace($fileContent, "\n\n", $lastCommaPos, strlen(",\n\n"));
            }

            $fileContent .= "];\n";
			var_dump($fileContent);

            // 4. Сохраняем (перезаписываем) файл
            if (file_put_contents($filePath, $fileContent) === false) {
                // Если запись не удалась, возвращаем false
                return false;
            }

            return true; // Все прошло успешно

        } catch (PDOException $e) {
            // В случае ошибки с БД, можно её залогировать или просто вернуть false
            // error_log("Ошибка обновления файла схемы: " . $e->getMessage());
            return false;
        }
    }
}
