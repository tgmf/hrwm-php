<?php
/*
Access.php

Who is signed in and which account they work in. The membership is read from the database on every request, so
disabling a login or removing a member takes effect on the next click.

A user is a person who logs in; an account is the client that owns bots, scenarios, schedules and so on. In those
tables the column is still called id_user, but it holds the account number (accounts.id_account).
*/

class Access
{
	private $objDatabase;
	private $tableUsers;
	private $current; // ['id_user', 'login', 'id_account', 'role', ...] after load()

	public function __construct(Data $objDatabase, string $tableUsers)
	{
		$this->objDatabase = $objDatabase;
		$this->tableUsers = $tableUsers;
	}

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

	/**
	 * The account a user works in, or null when they have no access.
	 *
	 * Managers are refused until the pages check their permissions: letting one in now would give them everything.
	 *
	 * @param int      $id_user
	 * @param int|null $id_account Preferred account (the one chosen earlier in the session)
	 * @return array|null
	 */
	public function findMembership($id_user, $id_account = null)
	{
		$rows = $this->objDatabase->Query(
			"SELECT u.id_user, u.login, m.id_account, m.role
			FROM {$this->tableUsers} u
			JOIN account_members m ON m.id_user = u.id_user AND m.status = 'active'
			JOIN accounts a ON a.id_account = m.id_account AND a.status = 'active'
			WHERE u.id_user = :id_user AND u.status = 'active' AND m.role = 'owner'
			ORDER BY (m.id_account = :id_account) DESC, m.id",
			['id_user' => (int)$id_user, 'id_account' => (int)$id_account], 1, 1
		);

		if ($rows === false) {
			logEvent('Access: accounts tables are missing or unreadable', ['error' => $this->objDatabase->getLastError()], 'ERROR');
			http_response_code(503);
			exit('Сервис временно недоступен: база данных не обновлена (migrations/001_accounts.sql).');
		}

		return $rows[0] ?? null;
	}

	private function load(): array
	{
		if ($this->current === null) {
			$membership = empty($_SESSION['id_user'])
				? null
				: $this->findMembership($_SESSION['id_user'], $_SESSION['id_account'] ?? null);
			if ($membership === null) {
				$this->refuse();
			}
			$_SESSION['id_account'] = (int)$membership['id_account'];
			$this->current = $membership;
		}

		return $this->current;
	}

	// Signs out and stops: a 401 for JSON endpoints, the login page for the rest
	private function refuse()
	{
		$_SESSION = [];

		foreach (headers_list() as $header) {
			if (stripos($header, 'Content-Type: application/json') === 0) {
				http_response_code(401);
				echo json_encode(['status' => 'error', 'message' => 'Перелогиньтесь!'], JSON_UNESCAPED_UNICODE);
				exit;
			}
		}

		header('Location: /login');
		exit;
	}
}
