<?php
/*
Access.php

Who is signed in, which account they work in and what they may do there. Everything is read from the database on
every request, so disabling a login, removing a member or changing their permissions takes effect on the next click.

A user is a person who logs in; an account is the client that owns bots, scenarios, schedules and so on. In those
tables the column is still called id_user, but it holds the account number (accounts.id_account).

An owner may do everything. A manager has switches (CAPABILITIES) and a scope: the whole account, or only the
scenarios granted in member_scenarios and what belongs to them. A platform admin may enter any account and acts as
its owner there; entering and leaving is written to access_log.
*/

class Access
{
	// Permission => what the members page calls it. Column account_members.can_<permission>
	const CAPABILITIES = [
		'scenarios'  => 'Сценарии',
		'schedules'  => 'Расписания',
		'reports'    => 'Аналитика и геймификация',
		'candidates' => 'Подписчики',
		'bulk'       => 'Рассылки',
		'export'     => 'Экспорт в CSV',
		'bots'       => 'Боты',
	];

	// Permissions that are worth nothing without another one
	const NEEDS = ['bulk' => 'candidates', 'export' => 'candidates'];

	// Session data that belongs to one account: dropped when the person moves to another
	const ACCOUNT_SESSION_KEYS = [
		'subscribers_filter', 'subscribers_json_query', 'selected_subscribers', 'deselected_subscribers',
		'select_all_filtered', 'id_scenario',
	];

	private $objDatabase;
	private $tables;
	private $current;      // membership row after load()
	private $scenarioIds;  // cache of scenarioIds(); false = not read yet
	private $usage;        // cache of moduleUsage()

	public function __construct(Data $objDatabase, array $tables)
	{
		$this->objDatabase = $objDatabase;
		$this->tables = $tables;
		$this->scenarioIds = false;
	}

	// ---------- who and where ----------

	// Account whose data this request works with: the owner in every query (id_user columns)
	public function accountId(): int
	{
		return (int)$this->load()['id_account'];
	}

	// The person who is signed in
	public function userId(): int
	{
		return (int)$this->load()['id_user'];
	}

	public function accountName(): string
	{
		return (string)$this->load()['account_name'];
	}

	/** Company data of the account (page "Профиль"): name, field_of_activity */
	public function company(): array
	{
		return $this->objDatabase->Query(
			'SELECT name, field_of_activity FROM accounts WHERE id_account = :id', ['id' => $this->accountId()], 0, 1
		) ?: [];
	}

	// An empty name keeps the old one: the account must have a name in the switcher
	public function saveCompany(string $name, string $field_of_activity)
	{
		$this->requireOwner();
		$this->objDatabase->Query(
			"UPDATE accounts SET name = COALESCE(NULLIF(:name, ''), name), field_of_activity = :field WHERE id_account = :id",
			['name' => mb_substr($name, 0, 255), 'field' => mb_substr($field_of_activity, 0, 255), 'id' => $this->accountId()], 0, 0
		);
	}

	public function isOwner(): bool
	{
		return $this->load()['role'] === 'owner';
	}

	public function isPlatformAdmin(): bool
	{
		return !empty($this->load()['is_platform_admin']);
	}

	// The admin is inside somebody's account
	public function isAdminVisit(): bool
	{
		return !empty($this->load()['admin_visit']);
	}

	/**
	 * The account a user works in, or null when they have no access.
	 *
	 * @param int      $id_user
	 * @param int|null $id_account Preferred account (the one chosen earlier in the session)
	 * @return array|null
	 */
	public function findMembership($id_user, $id_account = null)
	{
		return $this->memberships($id_user, $id_account)[0] ?? null;
	}

	/** Accounts the signed-in person belongs to, for the switcher */
	public function accounts(): array
	{
		return $this->memberships($this->userId());
	}

	private function memberships($id_user, $id_account = null): array
	{
		$rows = $this->objDatabase->Query(
			"SELECT u.id_user, u.login, u.is_platform_admin, a.name AS account_name, m.*
			FROM {$this->tables['users']} u
			JOIN account_members m ON m.id_user = u.id_user AND m.status = 'active'
			JOIN accounts a ON a.id_account = m.id_account AND a.status = 'active'
			WHERE u.id_user = :id_user AND u.status = 'active'
			ORDER BY (m.id_account = :id_account) DESC, m.id",
			['id_user' => (int)$id_user, 'id_account' => (int)$id_account], 1, 1
		);

		if ($rows === false) {
			logEvent('Access: accounts tables are missing or unreadable', ['error' => $this->objDatabase->getLastError()], 'ERROR');
			http_response_code(503);
			exit('Сервис временно недоступен: база данных не обновлена (migrations/001_accounts.sql).');
		}

		return $rows;
	}

	private function load(): array
	{
		if ($this->current === null) {
			$membership = empty($_SESSION['id_user'])
				? null
				: ($this->adminVisit() ?? $this->findMembership($_SESSION['id_user'], $_SESSION['id_account'] ?? null));
			if ($membership === null) {
				$this->refuse();
			}
			$this->current = $membership;
			$this->setAccount((int)$membership['id_account']);
			// for the places that have no database connection yet (cronWebGuard.php, preview of the public site)
			$_SESSION['is_platform_admin'] = !empty($membership['is_platform_admin']);
		}

		return $this->current;
	}

	// The account a platform admin has entered, as its owner; null for everybody else
	private function adminVisit()
	{
		if (empty($_SESSION['admin_account'])) return null;

		$row = $this->objDatabase->Query(
			"SELECT u.id_user, u.login, u.is_platform_admin, a.id_account, a.name AS account_name,
				'owner' AS role, 'all' AS scope, 1 AS admin_visit
			FROM {$this->tables['users']} u
			JOIN accounts a ON a.id_account = :id_account
			WHERE u.id_user = :id_user AND u.status = 'active' AND u.is_platform_admin = 1",
			['id_account' => (int)$_SESSION['admin_account'], 'id_user' => (int)$_SESSION['id_user']], 0, 1
		);
		if (empty($row)) {
			unset($_SESSION['admin_account']);
			return null;
		}
		return $row;
	}

	private function setAccount(int $id_account)
	{
		if ((int)($_SESSION['id_account'] ?? 0) !== $id_account) {
			foreach (self::ACCOUNT_SESSION_KEYS as $key) unset($_SESSION[$key]);
		}
		$_SESSION['id_account'] = $id_account;
	}

	/** Puts a person whose password (or invite) was just checked into the session */
	public function signIn(array $user, int $id_account)
	{
		session_regenerate_id(true); // защита от фиксации сессии
		unset($_SESSION['admin_account']);

		$_SESSION['id_user'] = $user['id_user'];
		$this->setAccount($id_account);
		$_SESSION['login'] = $user['login'];
		$_SESSION['ip'] = $user['ip'];
		$_SESSION['rights'] = $user['rights'];
		$_SESSION['id_user_tg'] = $user['id_user_tg'];
		$this->current = null;
		$this->scenarioIds = false;
	}

	/** Moves the person to another account they belong to; false when they don't */
	public function switchAccount(int $id_account): bool
	{
		$membership = $this->findMembership($this->userId(), $id_account);
		if ($membership === null || (int)$membership['id_account'] !== $id_account) return false;

		$this->leaveAccount();
		$this->setAccount($id_account);
		return true;
	}

	/** A platform admin enters an account as its owner; false when there is no such account */
	public function enterAccount(int $id_account): bool
	{
		$this->requirePlatformAdmin();
		if (empty($this->objDatabase->Query('SELECT id_account FROM accounts WHERE id_account = :id', ['id' => $id_account], 0, 1))) return false;

		// no record, no entry
		if (!$this->log('admin_enter', null, $id_account)) return false;
		if ($this->isAdminVisit()) {
			$this->log('admin_leave');
		} else {
			$_SESSION['own_account'] = $this->accountId();
		}
		$_SESSION['admin_account'] = $id_account;
		return true;
	}

	/** Ends the admin's visit; the next request is back in their own account */
	public function leaveAccount()
	{
		if (!$this->isAdminVisit()) return;
		$this->log('admin_leave');
		unset($_SESSION['admin_account']);
		$this->setAccount((int)($_SESSION['own_account'] ?? 0));
	}

	public function log(string $action, $target = null, $id_account = null): bool
	{
		return (bool)$this->objDatabase->Query(
			'INSERT INTO access_log (id_user, id_account, action, target, ip) VALUES (:id_user, :id_account, :action, :target, :ip)',
			[
				'id_user' => $this->userId(),
				'id_account' => $id_account ?? $this->accountId(),
				'action' => $action,
				'target' => $target,
				'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
			], 0, 0
		);
	}

	// ---------- permissions ----------

	public function can(string $capability): bool
	{
		if (!isset(self::CAPABILITIES[$capability])) return false;
		$member = $this->load();
		if ($member['role'] === 'owner') return true;

		return !empty($member['can_' . $capability])
			&& (!isset(self::NEEDS[$capability]) || $this->can(self::NEEDS[$capability]))
			&& ($capability !== 'bots' || $member['scope'] === 'all');
	}

	// Stops the request unless the person has every listed permission
	public function requireCan(string ...$capabilities)
	{
		foreach ($capabilities as $capability) {
			if (!$this->can($capability)) $this->deny();
		}
	}

	public function requireOwner()
	{
		if (!$this->isOwner()) $this->deny();
	}

	public function requirePlatformAdmin()
	{
		if (!$this->isPlatformAdmin()) $this->deny();
	}

	// First page the person may open
	public function homeUrl(): string
	{
		$pages = [
			'scenarios'  => '/controllers/scenarios/scenariosController.php',
			'schedules'  => '/controllers/modules/schedules/schedulesListController.php',
			'candidates' => '/controllers/subscribers/subscribersController.php',
			'reports'    => '/controllers/modules/analytics/analyticsTemplatesController.php',
			'bots'       => '/controllers/bots/botsController.php',
		];
		foreach ($pages as $capability => $url) {
			if ($this->can($capability)) return $url;
		}
		return '/controllers/user/userController.php';
	}

	// ---------- scope ----------

	/**
	 * Scenarios the person is limited to. null = no limit; an empty array = none, so nothing may be shown.
	 *
	 * @return int[]|null
	 */
	public function scenarioIds()
	{
		if ($this->scenarioIds === false) {
			$member = $this->load();
			if ($member['role'] === 'owner' || $member['scope'] === 'all') {
				$this->scenarioIds = null;
			} else {
				$rows = $this->objDatabase->Query(
					"SELECT g.id_scenario FROM member_scenarios g
					JOIN {$this->tables['scenarios']} s ON s.id_scenario = g.id_scenario AND s.id_user = :id_account
					WHERE g.id_member = :id_member",
					['id_account' => $this->accountId(), 'id_member' => (int)$member['id']], 1, 1
				);
				$this->scenarioIds = array_map('intval', array_column($rows ?: [], 'id_scenario'));
			}
		}
		return $this->scenarioIds;
	}

	public function isLimited(): bool
	{
		return $this->scenarioIds() !== null;
	}

	public function requireFullScope()
	{
		if ($this->isLimited()) $this->deny();
	}

	public function inScope($id_scenario): bool
	{
		return !$this->isLimited() || in_array((int)$id_scenario, $this->scenarioIds(), true);
	}

	/** Rows of the granted scenarios only. $key = column with the scenario id */
	public function filterScenarios($rows, string $key = 'id_scenario'): array
	{
		return array_values(array_filter($rows ?: [], function ($row) use ($key) {
			return $this->inScope($row[$key]);
		}));
	}

	/** Bots linked to a granted scenario */
	public function filterBots($bots, $scenarios): array
	{
		if (!$this->isLimited()) return $bots ?: [];
		$ids = array_column($this->filterScenarios($scenarios), 'id_bot');
		return array_values(array_filter($bots ?: [], function ($bot) use ($ids) {
			return in_array((string)$bot['id_bot'], array_map('strval', $ids), true);
		}));
	}

	// Stops with 404 unless the scenario is in this account and in scope
	public function requireScenario($id_scenario)
	{
		$row = $this->objDatabase->Query(
			"SELECT id_scenario FROM {$this->tables['scenarios']} WHERE id_scenario = :id AND id_user = :id_account",
			['id' => (int)$id_scenario, 'id_account' => $this->accountId()], 0, 1
		);
		if (empty($row) || !$this->inScope($id_scenario)) $this->deny(404, 'Сценарий не найден.');
	}

	// A limited manager keeps access to the scenarios they create
	public function grantScenario($id_scenario)
	{
		if (!$this->isLimited() || empty($id_scenario)) return;
		$this->objDatabase->Query(
			'INSERT IGNORE INTO member_scenarios (id_member, id_scenario) VALUES (:id_member, :id_scenario)',
			['id_member' => (int)$this->load()['id'], 'id_scenario' => (int)$id_scenario], 0, 0
		);
		$this->scenarioIds = false;
	}

	/** $schedule: row with id_scenario and created_by. An unlinked one belongs to whoever created it */
	public function canUseSchedule(array $schedule): bool
	{
		if (!$this->isLimited()) return true;
		return empty($schedule['id_scenario']) ? $this->isCreator($schedule) : $this->inScope($schedule['id_scenario']);
	}

	// Stops with 404 unless the schedule is in this account and in scope
	public function requireSchedule($id_schedule)
	{
		$row = $this->objDatabase->Query(
			"SELECT * FROM {$this->tables['schedules']} WHERE id = :id AND id_user = :id_account",
			['id' => (int)$id_schedule, 'id_account' => $this->accountId()], 0, 1
		);
		if (empty($row) || !$this->canUseSchedule($row)) $this->deny(404, 'Расписание не найдено.');
	}

	/**
	 * May the person change a report template or a campaign that scenarios share? Only when every scenario using it
	 * is granted, or nobody uses it and they created it.
	 *
	 * @param string $module moduleType of the scenario block: analytics, gamification, bulkMessages
	 * @param array  $item   Row with id and created_by
	 */
	public function canChangeShared(string $module, array $item): bool
	{
		if (!$this->isLimited()) return true;
		$used_in = array_keys($this->moduleUsage()[$module][(int)$item['id']] ?? []);
		return $used_in ? !array_diff($used_in, $this->scenarioIds()) : $this->isCreator($item);
	}

	/** Same for a row that is still to be read. $table: key of config tables or a table name */
	public function requireShared(string $module, string $table, $id)
	{
		$row = $this->objDatabase->Query(
			'SELECT * FROM ' . ($this->tables[$table] ?? $table) . ' WHERE id = :id AND id_user = :id_account',
			['id' => (int)$id, 'id_account' => $this->accountId()], 0, 1
		);
		if (empty($row)) $this->deny(404, 'Не найдено.');
		if (!$this->canChangeShared($module, $row)) {
			$this->deny(403, 'Нельзя изменить: используется в сценариях, к которым у вас нет доступа, или создано другим пользователем.');
		}
	}

	/** A limited manager changes only groups they created that no campaign or report uses */
	public function canChangeGroup(array $group): bool
	{
		if ($group['id_user'] === null) return false;
		if (!$this->isLimited()) return true;
		if (!$this->isCreator($group) || isset($this->moduleUsage()['group'][(int)$group['id']])) return false;

		return empty($this->objDatabase->Query(
			'SELECT id FROM ' . ($this->tables['bulk_messages'] ?? 'bulk_messages') . ' WHERE group_id = :id AND deleted_at IS NULL LIMIT 1',
			['id' => (int)$group['id']], 0, 1
		));
	}

	/** Blocking a candidate or clearing their history affects the whole bot: every scenario on it must be granted */
	public function canManageCandidatesOf($id_bot): bool
	{
		if (!$this->isLimited()) return true;
		$rows = $this->objDatabase->Query(
			"SELECT id_scenario FROM {$this->tables['scenarios']} WHERE id_bot = :id_bot AND id_user = :id_account",
			['id_bot' => (string)$id_bot, 'id_account' => $this->accountId()], 1, 1
		);
		return !empty($rows) && count($this->filterScenarios($rows)) === count($rows);
	}

	private function isCreator(array $row): bool
	{
		return isset($row['created_by']) && (int)$row['created_by'] === $this->userId();
	}

	/**
	 * Which scenarios of the account use which module items, both published and in the editor's draft:
	 * [moduleType => [item id => [id_scenario => true]]]. 'group' = subscriber groups of the rating blocks.
	 */
	private function moduleUsage(): array
	{
		if ($this->usage !== null) return $this->usage;
		$this->usage = [];

		$published = $this->objDatabase->Query(
			"SELECT fs.id_scenario, fs.module_key, fs.next_module_id, fs.params_json
			FROM {$this->tables['fsm_states']} fs
			JOIN {$this->tables['scenarios']} s ON s.id_scenario = fs.id_scenario AND s.id_user = :id_account
			WHERE fs.module_key IS NOT NULL",
			['id_account' => $this->accountId()], 1, 1
		);
		$drafts = $this->objDatabase->Query(
			"SELECT id_scenario, json_scenario FROM {$this->tables['scenarios']} WHERE id_user = :id_account",
			['id_account' => $this->accountId()], 1, 1
		);
		// "used nowhere" would open the item for changes: don't guess
		if ($published === false || $drafts === false) $this->deny(500, 'Не удалось проверить доступ. Повторите позже.');

		foreach ($published as $row) {
			$this->addUsage($row['id_scenario'], $row['module_key'], $row['next_module_id'], json_decode($row['params_json'] ?? '', true));
		}

		foreach ($drafts as $row) {
			foreach (json_decode($row['json_scenario'] ?? '', true)['blocks'] ?? [] as $block) {
				if (!empty($block['moduleType'])) {
					$this->addUsage($row['id_scenario'], $block['moduleType'], $block['moduleId'] ?? 0, $block['params'] ?? []);
				}
			}
		}
		return $this->usage;
	}

	private function addUsage($id_scenario, $module, $id_item, $params)
	{
		if (!empty($id_item)) $this->usage[$module][(int)$id_item][(int)$id_scenario] = true;
		if (!empty($params['group_id'])) $this->usage['group'][(int)$params['group_id']][(int)$id_scenario] = true;
	}

	// ---------- refusals ----------

	private function isJsonResponse(): bool
	{
		foreach (headers_list() as $header) {
			if (stripos($header, 'Content-Type: application/json') === 0) return true;
		}
		return false;
	}

	// Stops the request: JSON for JSON endpoints, a short text for pages and page fragments
	public function deny(int $code = 403, string $message = 'Недостаточно прав для этого действия.')
	{
		http_response_code($code);
		if ($this->isJsonResponse()) {
			echo json_encode(
				['status' => 'error', 'success' => false, 'message' => $message, 'error' => $message], JSON_UNESCAPED_UNICODE
			);
			exit;
		}
		if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
		exit('<div style="font-family: sans-serif; padding: 2rem; text-align: center;"><p>' . htmlspecialchars($message)
			. '</p><p><a href="' . $this->homeUrl() . '">Вернуться</a></p></div>');
	}

	// Signs out and stops: a 401 for JSON endpoints, the login page for the rest
	private function refuse()
	{
		$_SESSION = [];

		if ($this->isJsonResponse()) {
			http_response_code(401);
			echo json_encode(['status' => 'error', 'message' => 'Перелогиньтесь!'], JSON_UNESCAPED_UNICODE);
			exit;
		}

		header('Location: /login');
		exit;
	}
}
