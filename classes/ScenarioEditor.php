<?php
/*
ScenarioEditor.php

Who is editing a scenario now: one browser tab at a time, the rest only watch. The row in scenario_editors belongs to
the tab that knows its token. The tab renews it every 15 seconds and deletes it when it is closed; if it disappears
without that (crash, lost connection), the scenario is free again after LAPSE_SECONDS.

A lapsed row stays until somebody else opens the scenario, so a tab that wakes up after a pause goes on editing if
nobody was there meanwhile.

Permissions are not checked here: call Access::requireCan('scenarios') and requireScenario() first.
*/

class ScenarioEditor
{
	// Browsers let a background tab run its timers only once a minute: keep this above 60
	const LAPSE_SECONDS = 90;

	private $objDatabase;
	private $users;

	public function __construct(Data $objDatabase, array $tables)
	{
		$this->objDatabase = $objDatabase;
		$this->users = $tables['users'];
	}

	/**
	 * Starts editing if nobody else does.
	 *
	 * @param string $own_token Token this tab had before a reload: its own row does not stand in the way
	 * @return string|null Token of the tab, null = only watching
	 */
	public function open(int $id_scenario, int $id_user, string $own_token = '')
	{
		$this->query(
			'DELETE FROM scenario_editors WHERE id_scenario = :id
			AND (token = :token OR seen_at < NOW() - INTERVAL ' . self::LAPSE_SECONDS . ' SECOND)',
			['id' => $id_scenario, 'token' => $own_token]
		);
		return $this->occupy($id_scenario, $id_user);
	}

	/** Takes control from whoever has it. A save that is being written now finishes first */
	public function take(int $id_scenario, int $id_user)
	{
		$this->query('DELETE FROM scenario_editors WHERE id_scenario = :id', ['id' => $id_scenario]);
		return $this->occupy($id_scenario, $id_user);
	}

	/** The tab is still open. Returns false when it no longer has control */
	public function renew(int $id_scenario, string $token): bool
	{
		$this->query(
			'UPDATE scenario_editors SET seen_at = NOW() WHERE id_scenario = :id AND token = :token',
			['id' => $id_scenario, 'token' => $token]
		);
		return $this->hasControl($id_scenario, $token);
	}

	public function release(int $id_scenario, string $token)
	{
		$this->query(
			'DELETE FROM scenario_editors WHERE id_scenario = :id AND token = :token',
			['id' => $id_scenario, 'token' => $token]
		);
	}

	/** @param bool $lock Inside a transaction: nobody can take control until it ends */
	public function hasControl(int $id_scenario, string $token, bool $lock = false): bool
	{
		$row = $this->query(
			'SELECT token FROM scenario_editors WHERE id_scenario = :id' . ($lock ? ' FOR UPDATE' : ''),
			['id' => $id_scenario]
		);
		return $row !== null && hash_equals($row['token'], $token);
	}

	/**
	 * Who is editing now, for the message on the page; null = nobody.
	 * A person who is not a member of the account is a platform admin on a visit: the client doesn't see their login.
	 *
	 * @return array|null name, self (the same person in another tab)
	 */
	public function current(int $id_scenario, int $id_account, int $id_user)
	{
		$row = $this->query(
			"SELECT e.id_user, IF(m.id IS NULL, 'администратор платформы', u.login) AS name
			FROM scenario_editors e
			LEFT JOIN {$this->users} u ON u.id_user = e.id_user
			LEFT JOIN account_members m ON m.id_user = e.id_user AND m.id_account = :id_account
			WHERE e.id_scenario = :id AND e.seen_at >= NOW() - INTERVAL " . self::LAPSE_SECONDS . ' SECOND',
			['id' => $id_scenario, 'id_account' => $id_account]
		);
		return $row ? ['name' => (string)$row['name'], 'self' => (int)$row['id_user'] === $id_user] : null;
	}

	// If two tabs get here together, the primary key lets only one in
	private function occupy(int $id_scenario, int $id_user)
	{
		$token = bin2hex(random_bytes(16));
		$this->query(
			'INSERT IGNORE INTO scenario_editors (id_scenario, id_user, token, seen_at) VALUES (:id, :id_user, :token, NOW())',
			['id' => $id_scenario, 'id_user' => $id_user, 'token' => $token]
		);
		return $this->hasControl($id_scenario, $token) ? $token : null;
	}

	// First row of a SELECT or null. A failed query must not look like "nobody is editing"
	private function query(string $sql, array $params)
	{
		$result = $this->objDatabase->Query($sql, $params, 1, 1);
		if ($result === false) {
			throw new Exception('scenario_editors (migrations/003_scenario_editors.sql): ' . $this->objDatabase->getLastError());
		}
		return is_array($result) ? ($result[0] ?? null) : null;
	}
}
