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
    private function apiRequest($method, $token, $data = [])
    {
        $log_data = $data;
        if (isset($log_data['reply_markup'])) {
            $log_data['reply_markup'] = '...keyboard_data...';
        }

        $url = $this->apiUrl . $token . '/' . $method;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); 
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

        $response_body = curl_exec($ch);
        
        if ($response_body === false) {
            $curl_error_message = curl_error($ch);
            $curl_error_code = curl_errno($ch);
            
            logEvent("КРИТИЧЕСКАЯ ОШИБКА cURL при запросе к Telegram!", [
                'curl_errno' => $curl_error_code,
                'curl_error' => $curl_error_message,
                'method' => $method
            ], 'ERROR');

            return null;
        }

        return json_decode($response_body, true);
    }

    /**
     * Set the webhook. $secretToken is required on purpose (Bots::getWebhookSecret()): Telegram sends it back
     * in X-Telegram-Bot-Api-Secret-Token and botIndex.php checks it. '' (key not configured) registers without it.
     *
     * @param string $token
     * @param int    $idBot
     * @param string $secretToken
     * @return bool
     */
    public function setWebhook($token, $idBot, $secretToken)
    {
        $data = ['url' => $this->indexUrl . '?id=' . $idBot];
        if ($secretToken !== '') {
            $data['secret_token'] = $secretToken;
        } else {
            logEvent('setWebhook without secret_token: tokens.webhookSecretKey is not set', ['bot_id' => $idBot], 'WARNING');
        }
        $response = $this->apiRequest('setWebhook', $token, $data);
        return (isset($response['ok']) && $response['ok']);
    }

    // Удалить Webhook
    public function deleteWebhook($token)
    {
        $response = $this->apiRequest('deleteWebhook', $token);
        return (isset($response['ok']) && $response['ok']);
    }

    // Отправка сообщения
    public function sendMessage($token, $chat_id, $text, $keyboard = null, $options = [])
    {
        $data = array_merge(
            ['chat_id' => $chat_id, 'text' => $text],
            $options
        );
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        return $this->apiRequest('sendMessage', $token, $data);
    }

    // Редактирование сообщения
    public function editMessageText($token, $chat_id, $message_id, $text, $keyboard = null, $options = [])
    {
        $data = array_merge(
            ['chat_id' => $chat_id, 'message_id' => $message_id, 'text' => $text],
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
        return $this->apiRequest('answerCallbackQuery', $token, [
            'callback_query_id' => $callback_query_id,
            'text' => $text,
            'show_alert' => $show_alert
        ]);
    }

    /**
     * Summary of removeKeyboard
     * @param mixed $token
     * @param mixed $chat_id
     * @param mixed $message_id
     * @return array|null
     */
    public function removeKeyboard($token, $chat_id, $message_id)
    {
        return $this->apiRequest('editMessageReplyMarkup', $token, [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'reply_markup' => json_encode(['inline_keyboard' => []])
        ]);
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
        return $this->apiRequest('sendChatAction', $token, [
            'chat_id' => $chat_id,
            'action' => $action
        ]);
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
        $data = [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
        ];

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
        $data = [
            'chat_id' => $chat_id,
            'sticker' => $file_id,
        ];
        // Вызываем наш универсальный метод apiRequest с методом 'sendSticker'
        return $this->apiRequest('sendSticker', $token, $data);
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
     * Commands registered for the bot in Telegram (BotFather /setcommands), default scope, no language.
     *
     * @param string $token
     * @return array|null - [['command' => 'start', 'description' => '...'], ...], [] if none, null on failure
     */
    public function getMyCommands($token)
    {
        $response = $this->apiRequest('getMyCommands', $token);

        if (isset($response['ok']) && $response['ok'] === true && isset($response['result'])) {
            return $response['result'];
        }

        log_to_file("[TGbot] getMyCommands failed or received invalid response. Response: " . json_encode($response));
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

    /**
     * MULTIMEDIA SUPPORT METHODS FOR TGbot.php
     * 
     * Architecture: URL-based with lazy file_id caching per bot
     */

    // ============================================================================
    // CORE METHOD: Universal Step Message Sender
    // ============================================================================

    /**
     * Send message for FSM step (handles text, media, and message type switching)
     */
    public function sendStepMessage($objData, $token, $chat_id, $id_bot, $step, $text, $keyboard, $is_callback, $last_message_id)
    {
        $has_media = !empty($step['media_id']);
        $last_message_has_media = $this->lastMessageHasMedia($objData, $chat_id, $id_bot);
        
        // ====================================================================
        // SCENARIO 1: Text-only message
        // ====================================================================
        if (!$has_media) {
            if ($is_callback && $last_message_id) {
                if ($last_message_has_media) {
                    $this->deleteMessage($token, $chat_id, $last_message_id);
                    $result = $this->sendMessage($token, $chat_id, $text, $keyboard, ['parse_mode' => 'HTML']);
                } else {
                    $result = $this->editMessageText($token, $chat_id, $last_message_id, $text, $keyboard, ['parse_mode' => 'HTML']);
                }
            } else {
                $result = $this->sendMessage($token, $chat_id, $text, $keyboard, ['parse_mode' => 'HTML']);
            }
            
            if ($result && isset($result['result']['message_id'])) {
                $this->updateMessageTracking($objData, $chat_id, $id_bot, $result['result']['message_id'], false);
            }
            
            return $result;
        }
        
        // ====================================================================
        // SCENARIO 2: Message with media
        // ====================================================================
        
        $media = $this->getMediaInfo($objData, $step['media_id']);
        
        if (!$media) {
            // Media record missing: text-only fallback, tracked as a message without media
            $result = $this->sendMessage($token, $chat_id, $text, $keyboard, ['parse_mode' => 'HTML']);
            if ($result && isset($result['result']['message_id'])) {
                $this->updateMessageTracking($objData, $chat_id, $id_bot, $result['result']['message_id'], false);
            }
            return $result;
        }
        
        $cached = $this->getCachedFileId($objData, $step['media_id'], $id_bot);
        $media_type = $media['media_type'];
        $base_url = strtok($media['storage_url'], '?');
        
        // Decide: use cached file_id or URL
        $media_source = $cached ? $cached['file_id'] : $media['storage_url'];
        $using_url = !$cached && strpos($media['storage_url'], 'http') === 0;
        
        // Send or edit
        if ($is_callback && $last_message_id) {
            if ($last_message_has_media) {
                $result = $this->editMessageMedia($token, $chat_id, $last_message_id, $media_type, $media_source, $text, $keyboard);
            } else {
                $this->deleteMessage($token, $chat_id, $last_message_id);
                $result = $this->sendMediaByType($token, $chat_id, $media_type, $media_source, $text, $keyboard);
            }
        } else {
            $result = $this->sendMediaByType($token, $chat_id, $media_type, $media_source, $text, $keyboard);
        }
        
        // ====================================================================
        // AUTOMATIC FALLBACK: If file_id failed, retry with URL
        // ====================================================================
        if ($cached && (!$result || !$result['ok'])) {
            logEvent('[TGbot] Cached file_id failed, retrying with URL', [
                'media_id' => $step['media_id'],
                'id_bot' => $id_bot,
                'error' => $result['description'] ?? 'Unknown'
            ], 'WARNING');
            
            // Delete bad cache
            $this->deleteCachedFileId($objData, $step['media_id'], $id_bot);
            $cached = false;

            // Prepare URL with cache-buster
            $media_source = $base_url . '?v=' . time() . '_' . bin2hex(random_bytes(3));
            $using_url = true;
            
            // Retry: always delete and resend when falling back to URL
            if ($is_callback && $last_message_id) {
                $this->deleteMessage($token, $chat_id, $last_message_id);
            }
            
            $result = $this->sendMediaByType($token, $chat_id, $media_type, $media_source, $text, $keyboard);           
        }
        
        // ====================================================================
        // POST-SEND PROCESSING
        // ====================================================================
        
        // Update storage_url with new cache-buster for next attempt
        if ($using_url) {
            $new_cache_buster = time() . '_' . bin2hex(random_bytes(3));
            $new_storage_url = $base_url . '?v=' . $new_cache_buster;
            
            $sql = 'UPDATE media_library 
                    SET storage_url = :new_url 
                    WHERE id = :media_id';
            $objData->Query($sql, [
                'new_url' => $new_storage_url,
                'media_id' => (int)$step['media_id']
            ], 0, 0);
        }
        
        // Cache file_id if send was successful and we used URL
        if (!$cached && $result && isset($result['ok']) && $result['ok'] === true && isset($result['result'])) {
            $file_id = $this->extractFileId($result['result'], $media_type);
            
            if ($file_id) {
                $this->cacheFileId($objData, $step['media_id'], $id_bot, $file_id);
            }
        }
        
        // Update tracking
        if ($result && isset($result['result']['message_id'])) {
            $this->updateMessageTracking($objData, $chat_id, $id_bot, $result['result']['message_id'], true);
        }
        
        return $result;
    }

    // ============================================================================
    // MEDIA SENDING METHODS (by type)
    // ============================================================================

    /**
     * Send media by type (dispatcher)
     */
    private function sendMediaByType($token, $chat_id, $media_type, $media_source, $caption, $keyboard)
    {
        $options = ['parse_mode' => 'HTML'];
        
        switch ($media_type) {
            case 'photo':
                return $this->sendPhoto($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'video':
                return $this->sendVideo($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'document':
                return $this->sendDocument($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'audio':
                return $this->sendAudio($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'animation':
                return $this->sendAnimation($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'voice':
                return $this->sendVoice($token, $chat_id, $media_source, $caption, $keyboard, $options);
            
            case 'video_note':
                return $this->sendVideoNote($token, $chat_id, $media_source, $keyboard, $options);
            
            default:
                return null;
        }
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
    public function sendPhoto($token, $chat_id, $photo, $caption = null, $keyboard = null, $options = [])
    {
        // Собираем базовый массив данных
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'photo'   => $photo,
            ],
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
     * Send video message
     */
    public function sendVideo($token, $chat_id, $video, $caption = null, $keyboard = null, $options = [])
    {
        logEvent('[TGbot] sendVideo called', [
            'video_value' => substr($video, 0, 100),
            'caption_length' => strlen($caption ?? ''),
            'options' => $options,
        ]);

        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'video' => $video,
                'supports_streaming' => true
            ],
            $options
        );
        
        if ($caption !== null) {
            $data['caption'] = $caption;
        }
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }

        logEvent('[TGbot] sendVideo request', [
            'video_value' => substr($video, 0, 100),
            'has_caption' => !empty($caption),
            'options' => $options,
            'reply_markup' => $data['reply_markup'] ?? null,
        ]);
        
        return $this->apiRequest('sendVideo', $token, $data);
    }

    /**
     * Send document
     */
    public function sendDocument($token, $chat_id, $document, $caption = null, $keyboard = null, $options = [])
    {
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'document' => $document
            ],
            $options
        );
        
        if ($caption !== null) {
            $data['caption'] = $caption;
        }
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('sendDocument', $token, $data);
    }

    /**
     * Send audio
     */
    public function sendAudio($token, $chat_id, $audio, $caption = null, $keyboard = null, $options = [])
    {
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'audio' => $audio
            ],
            $options
        );
        
        if ($caption !== null) {
            $data['caption'] = $caption;
        }
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('sendAudio', $token, $data);
    }

    /**
     * Send animation (GIF)
     */
    public function sendAnimation($token, $chat_id, $animation, $caption = null, $keyboard = null, $options = [])
    {
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'animation' => $animation
            ],
            $options
        );
        
        if ($caption !== null) {
            $data['caption'] = $caption;
        }
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('sendAnimation', $token, $data);
    }

    /**
     * Send voice message
     */
    public function sendVoice($token, $chat_id, $voice, $caption = null, $keyboard = null, $options = [])
    {
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'voice' => $voice
            ],
            $options
        );
        
        if ($caption !== null) {
            $data['caption'] = $caption;
        }
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('sendVoice', $token, $data);
    }

    /**
     * Send video note (circle video)
     */
    public function sendVideoNote($token, $chat_id, $video_note, $keyboard = null, $options = [])
    {
        $data = array_merge(
            [
                'chat_id' => $chat_id,
                'video_note' => $video_note
            ],
            $options
        );
        
        if ($keyboard) {
            $data['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('sendVideoNote', $token, $data);
    }

    /**
     * Edit message media
     * Works for media → media transitions
     */
    public function editMessageMedia($token, $chat_id, $message_id, $media_type, $media_source, $caption = null, $keyboard = null)
    {
        // Build media object per Telegram API requirements
        $media = [
            'type' => $media_type,
            'media' => $media_source
        ];
        
        logEvent('[TGbot] editMessageMedia called', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'media_type' => $media_type,
            'media_source' => substr($media_source, 0, 100),
        ]);

        if ($caption !== null) {
            $media['caption'] = $caption;
            $media['parse_mode'] = 'HTML';
        }
        
        $params = [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'media' => json_encode($media, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        ];
        
        if ($keyboard) {
            $params['reply_markup'] = json_encode($keyboard);
        }
        
        return $this->apiRequest('editMessageMedia', $token, $params);
    }

    // ============================================================================
    // DATABASE HELPER METHODS
    // ============================================================================

    /**
     * Get media info from media_library
     */
    private function getMediaInfo($objData, $media_id)
    {
        if (empty($media_id)) {
            return null;
        }
        
        $sql = 'SELECT id, media_type, storage_url, original_filename, file_size, mime_type 
                FROM media_library 
                WHERE id = :media_id 
                LIMIT 1';
        
        $result = $objData->Query($sql, ['media_id' => (int)$media_id], 0, 1);
        
        return $result ? $result : null;
    }

    /**
     * Get cached file_id for bot
     */
    private function getCachedFileId($objData, $media_id, $id_bot)
    {
        if (empty($media_id) || empty($id_bot)) {
            return null;
        }
        
        $sql = 'SELECT file_id 
                FROM bot_media_cache 
                WHERE media_id = :media_id 
                AND id_bot = :id_bot 
                LIMIT 1';
        
        $result = $objData->Query($sql, [
            'media_id' => (int)$media_id,
            'id_bot' => (int)$id_bot
        ], 0, 1);
        
        return $result ? $result : null;
    }

    /**
     * Cache file_id for bot
     */
    private function cacheFileId($objData, $media_id, $id_bot, $file_id)
    {
        if (empty($media_id) || empty($id_bot) || empty($file_id)) {
            return false;
        }
        
        $sql = 'INSERT INTO bot_media_cache (media_id, id_bot, file_id) 
                VALUES (:media_id, :id_bot, :file_id)
                ON DUPLICATE KEY UPDATE 
                    file_id = VALUES(file_id),
                    cached_at = CURRENT_TIMESTAMP';
        
        return $objData->Query($sql, [
            'media_id' => (int)$media_id,
            'id_bot' => (int)$id_bot,
            'file_id' => $file_id
        ], 0, 0);
    }

    /**
     * Delete cached file_id (used when file_id becomes invalid)
     */
    private function deleteCachedFileId($objData, $media_id, $id_bot)
    {
        if (empty($media_id) || empty($id_bot)) {
            return false;
        }
        
        $sql = 'DELETE FROM bot_media_cache 
                WHERE media_id = :media_id 
                AND id_bot = :id_bot';
        
        return $objData->Query($sql, [
            'media_id' => (int)$media_id,
            'id_bot' => (int)$id_bot
        ], 0, 0);
    }

    /**
     * Check if the last message sent to this user by this bot contained media.
     * Used to decide whether to delete+resend or editMessageMedia on callback.
     *
     * @param object $objData Database object for querying.
     * @param int|string $chat_id User's chat_id.
     * @param int $id_bot Bot ID.
     * @return bool True if last message had media, false otherwise.
     */
    public function lastMessageHasMedia($objData, $chat_id, $id_bot)
    {
        $sql = 'SELECT last_message_has_media 
                FROM subscribers 
                WHERE chat_id = :chat_id 
                AND id_bot = :id_bot';
        
        $result = $objData->Query($sql, [
            'chat_id' => $chat_id,
            'id_bot' => (int)$id_bot
        ], 0, 1);
                
        return ($result && isset($result['last_message_has_media'])) ? (bool)$result['last_message_has_media'] : false;
    }

    /**
     * Persist the last sent message ID and media flag for this bot-user pair.
     * @param object $objData Database object for querying.
     * @param int|string $chat_id User's chat_id.
     * @param int $id_bot Bot ID.
     * @param int $message_id Message ID.
     * @param bool $has_media Whether the message has media.
     * @return bool True on success, false on failure.
     */
    public function updateMessageTracking($objData, $chat_id, $id_bot, $message_id, $has_media)
    {
        $sql = 'UPDATE subscribers 
                SET last_bot_message_id = :message_id,
                    last_message_has_media = :has_media
                WHERE chat_id = :chat_id 
                AND id_bot = :id_bot';
        
        return $objData->Query($sql, [
            'message_id' => (int)$message_id,
            'has_media' => $has_media ? 1 : 0,
            'chat_id' => $chat_id,
            'id_bot' => (int)$id_bot
        ], 0, 0);
    }

    // ============================================================================
    // UTILITY METHODS
    // ============================================================================

    /**
     * Extract file_id from Telegram API response
     */
    private function extractFileId($message, $media_type)
    {
        if (!isset($message)) {
            return null;
        }
        
        switch ($media_type) {
            case 'photo':
                // Photo returns array of sizes, get largest
                if (isset($message['photo']) && is_array($message['photo'])) {
                    $largest = end($message['photo']);
                    return isset($largest['file_id']) ? $largest['file_id'] : null;
                }
                break;
            
            case 'video':
                // Telegram may return animation instead of video for videos without audio
                if (isset($message['video']['file_id'])) {
                    return $message['video']['file_id'];
                }
                if (isset($message['animation']['file_id'])) {
                    return $message['animation']['file_id'];
                }
                return null;
            
            case 'document':
                return isset($message['document']['file_id']) ? $message['document']['file_id'] : null;
            
            case 'audio':
                return isset($message['audio']['file_id']) ? $message['audio']['file_id'] : null;
            
            case 'animation':
                return isset($message['animation']['file_id']) ? $message['animation']['file_id'] : null;
            
            case 'voice':
                return isset($message['voice']['file_id']) ? $message['voice']['file_id'] : null;
            
            case 'video_note':
                return isset($message['video_note']['file_id']) ? $message['video_note']['file_id'] : null;
        }
        
        return null;
    }

    /**
     * Detect media type from MIME type
     * Helper for upload endpoint
     */
    public static function detectMediaType($mime_type)
    {
        if ($mime_type === 'image/gif') {
            return 'animation';
        }
        if (strpos($mime_type, 'image/') === 0) {
            return 'photo';
        }
        if (strpos($mime_type, 'video/') === 0) {
            return 'video';  // Force video, not animation
        }
        if (strpos($mime_type, 'audio/') === 0) {
            return 'audio';
        }
        return 'document';
    }

    /**
     * Check if user is admin in a chat
     * @param string $token Bot token
     * @param string $chat_id Group chat ID (negative number for groups)
     * @param string $user_id User's chat_id to check
     * @return bool True if user is admin/creator, false otherwise
     */
    public function isUserAdmin($token, $chat_id, $user_id)
    {
        $response = $this->apiRequest('getChatMember', $token, [
            'chat_id' => $chat_id,
            'user_id' => $user_id
        ]);
        
        if (!isset($response['ok']) || !$response['ok']) {
            return false;
        }
        
        $status = $response['result']['status'] ?? '';
        return in_array($status, ['creator', 'administrator']);
    }
}