<?php
/*
    classes/TGbot.php
    Класс для работы с Telegram Bot API
    Использует cURL для всех запросов.
*/
class TGbot extends Base
{  
    private $apiUrl;
    public $indexUrl;

    public function __construct(array $config, $token = null)
    {
        parent::__construct($config);
        $this->apiUrl = $this->getFromConfig('APIUrl.APIUrlTG');
        $this->indexUrl = $this->getFromConfig('APIUrl.botIndex');
    }

    /**
     * Универсальный метод для всех запросов к Telegram API через cURL.
     * @param string $method - Метод API, например, 'sendMessage'.
     * @param string $token - Токен бота.
     * @param array $data - Массив с параметрами запроса.
     * @return array|null - Ответ от Telegram в виде массива или null в случае ошибки.
     */
    private function apiRequest($method, $token, $data = array())
    {
        // --- НАЧАЛО ИСПРАВЛЕНИЙ ---

        // 1. Готовим URL и параметры для лога.
        // Если в $data есть клавиатура, она может быть слишком большой для лога, сократим её.
        $log_data = $data;
        if (isset($log_data['reply_markup'])) {
            $log_data['reply_markup'] = '...keyboard_data...'; // Сокращаем клавиатуру
        }


        $url = $this->apiUrl . $token . '/' . $method;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        
        // Оставляем адекватные таймауты
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); 
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

        $response_body = curl_exec($ch);
        
        // 2. САМАЯ ВАЖНАЯ ЧАСТЬ: Проверяем и логируем ошибки cURL
        if ($response_body === false) {
            $curl_error_message = curl_error($ch);
            $curl_error_code = curl_errno($ch);
            
            // Пишем критическую ошибку в основной лог
            logEvent("КРИТИЧЕСКАЯ ОШИБКА cURL при запросе к Telegram!", [
                'curl_errno' => $curl_error_code,
                'curl_error' => $curl_error_message,
                'method' => $method
            ], 'ERROR'); // Уровень ERROR, так как это критично

            curl_close($ch);
            return null; // Возвращаем null, чтобы код выше понял, что произошла ошибка
        }
        
        curl_close($ch);


        return json_decode($response_body, true);
        
        // --- КОНЕЦ ИСПРАВЛЕНИЙ ---
    }

    // Установить Webhook
    public function setWebhook($token, $idBot)
    {
        $response = $this->apiRequest('setWebhook', $token, array('url' => $this->indexUrl . '?id=' . $idBot));
        return (isset($response['ok']) && $response['ok']);
    }

    // Удалить Webhook
    public function deleteWebhook($token)
    {
        $response = $this->apiRequest('deleteWebhook', $token);
        return (isset($response['ok']) && $response['ok']);
    }

    // Отправка сообщения
    public function sendMessage($token, $chat_id, $text, $keyboard = null, $options = array())
    {
        $data = array_merge(
            array('chat_id' => $chat_id, 'text' => $text),
            $options
        );
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        return $this->apiRequest('sendMessage', $token, $data);
    }

    // Редактирование сообщения
    public function editMessageText($token, $chat_id, $message_id, $text, $keyboard = null, $options = array())
    {
        $data = array_merge(
            array('chat_id' => $chat_id, 'message_id' => $message_id, 'text' => $text),
            $options
        );
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        return $this->apiRequest('editMessageText', $token, $data);
    }

    // Ответ на callback-запрос
    public function answerCallbackQuery($token, $callback_query_id, $text = '', $show_alert = false)
    {
        return $this->apiRequest('answerCallbackQuery', $token, array(
            'callback_query_id' => $callback_query_id,
            'text' => $text,
            'show_alert' => $show_alert
        ));
    }

    /**
     * Отправляет действие в чат (например, "typing").
     * Используется для индикации активности бота.
     *
     * @param string $token - Токен бота.
     * @param int|string $chat_id - ID чата.
     * @param string $action - Тип действия: 'typing', 'upload_photo', 'record_video', и т.д.
     * @return array - Ответ от Telegram API.
     */
    public function sendChatAction($token, $chat_id, $action = 'typing')
    {
        return $this->apiRequest('sendChatAction', $token, array(
            'chat_id' => $chat_id,
            'action' => $action
        ));
    }
	
	/**
     * Удаляет сообщение в чате.
     * Использует универсальный метод apiRequest.
     *
     * @param string $token - Токен бота.
     * @param int|string $chat_id - ID чата, где находится сообщение.
     * @param int $message_id - ID сообщения, которое нужно удалить.
     * @return array - Ответ от Telegram API (обычно `{"ok":true,"result":true}`).
     */
    public function deleteMessage($token, $chat_id, $message_id)
    {
        // Готовим массив с параметрами для удаления
        $data = array(
            'chat_id' => $chat_id,
            'message_id' => $message_id,
        );

        // Вызываем наш универсальный метод apiRequest с методом 'deleteMessage'
        return $this->apiRequest('deleteMessage', $token, $data);
    }
	
 /**
     * [НОВЫЙ МЕТОД] Отправляет стикер по его file_id.
     *
     * @param string $token - Токен бота.
     * @param int|string $chat_id - ID чата.
     * @param string $file_id - Уникальный идентификатор файла стикера.
     * @return array - Ответ от Telegram API.
     */
    public function sendSticker($token, $chat_id, $file_id)
    {
        // Готовим массив с параметрами для отправки
        $data = array(
            'chat_id' => $chat_id,
            'sticker' => $file_id,
        );

        // Вызываем наш универсальный метод apiRequest с методом 'sendSticker'
        return $this->apiRequest('sendSticker', $token, $data);
    }	
	
    /**
     * Отправляет фотографию.
     *
     * @param string $token Токен бота.
     * @param int|string $chat_id ID чата для отправки.
     * @param string $photo URL картинки или ее File ID.
     * @param string|null $caption Подпись к фотографии (аналог текста в sendMessage).
     * @param array|null $keyboard Клавиатура (inline или reply).
     * @param array $options Дополнительные параметры (например, parse_mode).
     * @return array|null Ответ от Telegram API.
     */
    public function sendPhoto($token, $chat_id, $photo, $caption = null, $keyboard = null, $options = array())
    {
        // Собираем базовый массив данных
        $data = array_merge(
            array(
                'chat_id' => $chat_id,
                'photo'   => $photo,
            ),
            $options // Сначала добавляем доп. опции (parse_mode и т.д.)
        );

        // Добавляем подпись, если она есть
        if ($caption !== null) {
            $data['caption'] = $caption;
        }

        // Добавляем клавиатуру, если она есть
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }

        // Вызываем наш универсальный метод apiRequest
        return $this->apiRequest('sendPhoto', $token, $data);
    }	
	
    /**
     * Изменяет медиа сообщение (например, фото, видео) в существующем сообщении.
     * @param mixed $token
     * @param mixed $chat_id
     * @param mixed $message_id
     * @param mixed $media
     * @param mixed $reply_markup
     */
    public function editMessageMedia($token, $chat_id, $message_id, $media, $reply_markup = null)
    {
        $params = [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'media' => json_encode($media), // Медиа должно быть в JSON
        ];
        if ($reply_markup) {
            $params['reply_markup'] = json_encode($reply_markup);
        }
        return $this->apiRequest('editMessageMedia', $token, $params);
    }	

    /**
     * Получает базовую информацию о самом боте.
     * Используется для проверки валидности токена и получения username/first_name бота.
     *
     * @param string $token - Токен бота.
     * @return array|null - Ответ от Telegram API, содержащий информацию о боте, или null в случае ошибки.
     */
    public function getMe($token)
    {
        // Метод getMe не требует никаких параметров, кроме токена в URL
        $response = $this->apiRequest('getMe', $token);

        // Telegram в случае успеха возвращает { "ok": true, "result": { ... } }
        if (isset($response['ok']) && $response['ok'] === true && isset($response['result'])) {
            return $response['result'];
        }
        
        // Если что-то пошло не так (например, неверный токен), логирование уже произошло в apiRequest.
        // Вернем null, чтобы проверки !empty($bot_info) в классе Bots работали корректно.
        log_to_file("[TGbot] getMe failed or received invalid response. Response: " . json_encode($response));
        return null;
    }

    /**
     * Получает текущую информацию о вебхуке бота.
     * Используется для проверки, установлен ли вебхук, и для сохранения его данных.
     *
     * @param string $token - Токен бота.
     * @return array|null - Ответ от Telegram API с информацией о вебхуке или null в случае ошибки.
     */
    public function getWebhookInfo($token)
    {
        // Этот метод не требует параметров, только токен в URL
        $response = $this->apiRequest('getWebhookInfo', $token);

        // Как и в getMe, для удобства вернем содержимое ключа "result"
        if (isset($response['ok']) && $response['ok'] === true && isset($response['result'])) {
            return $response['result'];
        }

        // Логируем ошибку, если вебхук не получен (например, его нет)
        log_to_file("[TGbot] getWebhookInfo failed or received invalid response. Response: " . json_encode($response));
        return null;
    }
}