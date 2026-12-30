<?php
/**
 * BOT COMMANDS - the commands the platform itself answers (public and admin) and the parsing of any command
 *
 * To add a command: a row in COMMANDS + its method. Everything that is not here belongs to the scenario:
 * botIndex sends the user to the block with the commandEntry action for it (FSM_states::getCommandBlock).
 * /start is reserved too, but it is a scenario entry, so botIndex handles it.
 */
class BotCommands
{
    /**
     * name => [
     *   'method'   => method of this class, gets the text after the command
     *   'admin'    => only for the scenario's administrators (for anyone else the command does not exist)
     *   'anywhere' => works in any group; other commands work in a group only for its authorized admins
     *   'usage'    => the command needs an argument; shown when it is missing
     * ]
     */
    private const COMMANDS = [
        'myid'          => ['method' => 'myId', 'anywhere' => true],
        'deleteme'      => ['method' => 'deleteMe'],

        'delete'        => ['method' => 'deleteSubscriber', 'admin' => true, 'usage' => '/delete 123456 или /delete @username'],
        'ban'           => ['method' => 'ban', 'admin' => true, 'usage' => '/ban 123456 или /ban @username'],
        'unban'         => ['method' => 'unban', 'admin' => true, 'usage' => '/unban 123456 или /unban @username'],
        'set'           => ['method' => 'setSetting', 'admin' => true, 'usage' => '/set имя значение'],
        'list_settings' => ['method' => 'listSettings', 'admin' => true],
    ];

    // Settings with a special meaning (e.g. 'administrators' gates the admin commands): not shown, not editable via chat
    private const RESERVED_SETTING_KEYS = [
        'administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history',
        'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'
    ];

    private $objData;
    private $objTGbot;
    private $objDispatcher;
    private $objSubscribers;
    private $objScenarios;

    /** @var array id_bot, token, id_user (account), id_scenario, settings, message (Telegram message) */
    private $request;
    private $chat_id;         // who sent the command
    private $message_chat_id; // where it was sent
    private $is_group;
    /** @var bool|null see isAuthorized */
    private $authorized = null;

    public function __construct($objData, $objTGbot, $objDispatcher, $objSubscribers, $objScenarios, array $request)
    {
        $this->objData        = $objData;
        $this->objTGbot       = $objTGbot;
        $this->objDispatcher  = $objDispatcher;
        $this->objSubscribers = $objSubscribers;
        $this->objScenarios   = $objScenarios;

        $this->request         = $request;
        $this->chat_id         = $request['message']['from']['id'];
        $this->message_chat_id = $request['message']['chat']['id'];
        $this->is_group        = in_array($request['message']['chat']['type'] ?? '', ['group', 'supergroup'], true);
    }

    /**
     * "/Help@my_bot some text" => ['name' => 'help', 'bot' => 'my_bot', 'args' => 'some text']
     *
     * @return array|null null when the text is not a command ("/ text", "/home/user")
     */
    public static function parse($text)
    {
        if (!preg_match('/^\/([a-z0-9_]{1,32})(?:@([a-z0-9_]+))?(?:\s+(.*))?$/is', trim((string)$text), $m)) {
            return null;
        }
        return ['name' => strtolower($m[1]), 'bot' => strtolower($m[2] ?? ''), 'args' => trim($m[3] ?? '')];
    }

    /** Whether the platform answers this command itself, so a scenario cannot use it */
    public static function isReserved($name)
    {
        return $name === 'start' || isset(self::COMMANDS[$name]);
    }

    /**
     * Runs a command of the platform.
     *
     * @param array $command See parse()
     * @return bool false: not a command of the platform, or not for this user / chat
     */
    public function handle(array $command)
    {
        $spec = self::COMMANDS[$command['name']] ?? null;
        if ($spec === null) {
            return false;
        }

        $needs_admin = !empty($spec['admin']) || ($this->is_group && empty($spec['anywhere']));
        if ($needs_admin && !$this->isAuthorized()) {
            logEvent('Unauthorized command attempt', [
                'sender' => $this->chat_id, 'chat' => $this->message_chat_id, 'command' => $command['name']
            ]);
            return false;
        }

        logEvent('Command /' . $command['name'], ['sender' => $this->chat_id, 'chat' => $this->message_chat_id, 'args' => $command['args']]);

        if (!empty($spec['usage']) && $command['args'] === '') {
            $this->reply('ℹ️ Формат: ' . $spec['usage']);
            return true;
        }

        $this->{$spec['method']}($command['args']);
        return true;
    }

    /** Whether the sender may use admin commands in this chat */
    public function isAuthorized()
    {
        if ($this->authorized === null) {
            $destinations = ReportingHelper::parseDestinations($this->request['settings']['administrators'] ?? '');
            // Ignoring thread for auth purposes
            $this->authorized = in_array((string)$this->message_chat_id, array_column($destinations, 'chat_id'))
                // Private chat: being in the list is enough. Group: the sender must also be its Telegram admin
                && (!$this->is_group || $this->objTGbot->isUserAdmin($this->request['token'], $this->message_chat_id, $this->chat_id));
        }
        return $this->authorized;
    }

    // ---------------------------------------------------------------- public commands

    private function myId($args)
    {
        $from = $this->request['message']['from'];
        $full_name = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));

        $text = "👤 Ваша информация:\n\n"
            . ($full_name !== '' ? 'Имя: ' . htmlspecialchars($full_name) . "\n" : '')
            . 'Username: ' . (isset($from['username']) ? '@' . $from['username'] : 'нет username') . "\n"
            . "Chat ID: <code>{$this->chat_id}</code>";
        $this->reply($text, ['parse_mode' => 'HTML']);
    }

    private function deleteMe($args)
    {
        $this->objSubscribers->deleteHistoryTGSubscriber($this->request['id_user'], $this->request['id_bot'], $this->chat_id);
        // To the user, also when sent in a group
        $this->objDispatcher->sendText(
            $this->request['id_bot'], $this->request['token'], $this->chat_id,
            '✅ Все ваши данные были удалены. Отправьте /start, чтобы начать заново.', null, [], 1
        );
    }

    // ---------------------------------------------------------------- admin commands

    private function deleteSubscriber($args)
    {
        $subscriber = $this->findSubscriber($args);
        if ($subscriber === null) {
            return;
        }
        $this->objSubscribers->deleteHistoryTGSubscriber($this->request['id_user'], $this->request['id_bot'], $subscriber['chat_id']);
        $this->reply('✅ Данные пользователя удалены: ' . $this->describe($subscriber));
    }

    private function ban($args)
    {
        $this->setBanned($args, true);
    }

    private function unban($args)
    {
        $this->setBanned($args, false);
    }

    private function setBanned($args, $banned)
    {
        $subscriber = $this->findSubscriber($args);
        if ($subscriber === null) {
            return;
        }

        $status_text = $banned ? '🔒 заблокирован' : '🔓 разблокирован';
        // blockSubscriber() toggles the status
        if (!empty($subscriber['is_banned']) === $banned) {
            $this->reply('ℹ️ Пользователь уже ' . $status_text . ': ' . $this->describe($subscriber));
            return;
        }

        $new_status = $this->objSubscribers->blockSubscriber(
            $this->request['id_user'], $this->request['id_bot'], $subscriber['chat_id'], true
        );
        if ($new_status === false) {
            $this->reply('❌ Ошибка при изменении статуса блокировки.');
            logEvent('Ban status change failed', ['target' => $subscriber['chat_id']], 'ERROR');
            return;
        }
        $this->reply('✅ Пользователь ' . $status_text . ': ' . $this->describe($subscriber));
    }

    /** /set variable_name [new value] - a scenario setting, not a user's variable */
    private function setSetting($args)
    {
        $parts = explode(' ', $args, 2);
        $name  = trim($parts[0]);
        $value = trim($parts[1] ?? '');

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            $this->reply('⚠️ Некорректное имя переменной: ' . htmlspecialchars($name));
            return;
        }
        if (in_array($name, self::RESERVED_SETTING_KEYS, true)) {
            $this->reply('⚠️ Нельзя изменить системный ключ через /set: ' . htmlspecialchars($name));
            return;
        }

        $settings = $this->request['settings'];
        $settings[$name] = $value;
        $this->objScenarios->setSettings($this->request['id_scenario'], $settings);
        $this->reply('✅ Настройка сценария обновлена: ' . htmlspecialchars($name) . ' = ' . htmlspecialchars($value));
    }

    private function listSettings($args)
    {
        $settings = $this->request['settings'];
        $var_meta = $settings['_var_meta'] ?? [];

        $lines = [];
        foreach (array_diff_key($settings, array_flip(self::RESERVED_SETTING_KEYS)) as $key => $value) {
            if (!empty($var_meta[$key]['hide_from_list'])) {
                continue;
            }
            $line = '<code>' . htmlspecialchars($key) . '</code> = ' . htmlspecialchars((string)$value);
            if (!empty($var_meta[$key]['comment'])) {
                $line .= ' — ' . htmlspecialchars($var_meta[$key]['comment']);
            }
            $lines[] = $line;
        }

        if (empty($lines)) {
            $this->reply('ℹ️ Пользовательских настроек сценария нет.');
            return;
        }
        $this->reply("⚙️ Настройки сценария:\n\n" . implode("\n", $lines), ['parse_mode' => 'HTML']);
    }

    // ---------------------------------------------------------------- helpers

    /** Answers in the chat the command was sent to */
    private function reply($text, array $options = [])
    {
        $this->objDispatcher->sendText($this->request['id_bot'], $this->request['token'], $this->message_chat_id, $text, null, $options, 1);
    }

    /**
     * @param string $input chat_id, @username or username
     * @return array|null The subscribers row; null (and the admin is told) when there is no such subscriber
     */
    private function findSubscriber($input)
    {
        if (is_numeric($input)) {
            $subscriber = $this->objSubscribers->getSubscriberByChatAndBotId($input, $this->request['id_bot'])[0] ?? null;
        } else {
            $subscriber = $this->objData->Query(
                'SELECT * FROM subscribers WHERE user_name = :username AND id_bot = :id_bot',
                ['username' => ltrim($input, '@'), 'id_bot' => $this->request['id_bot']], 0, 1
            );
        }

        if (empty($subscriber)) {
            $this->reply('⚠️ Пользователь не найден: ' . htmlspecialchars($input));
            return null;
        }
        return $subscriber;
    }

    private function describe(array $subscriber)
    {
        $name = trim(($subscriber['first_name'] ?? '') . ' ' . ($subscriber['last_name'] ?? ''));
        if ($name === '') {
            $name = !empty($subscriber['user_name']) ? '@' . $subscriber['user_name'] : 'ID: ' . $subscriber['chat_id'];
        }
        return htmlspecialchars($name) . ' (chat_id: ' . htmlspecialchars((string)$subscriber['chat_id']) . ')';
    }
}
