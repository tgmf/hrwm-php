<?php
/*
Members.php

People of an account: owners, managers with their permissions, and one-time invite links.
Who may call this is checked by the pages (Access::requireOwner); every method here takes the account number and never
touches another account.
*/

class Members extends Base
{
	const INVITE_HOURS = 72;

	// Starting points on the members page; every switch can still be changed
	const PRESETS = [
		'full' => [
			'name' => 'Полный менеджер', 'scope' => 'all',
			'can' => ['scenarios', 'schedules', 'reports', 'candidates', 'bulk', 'bots'],
		],
		'editor' => ['name' => 'Редактор сценариев', 'scope' => 'limited', 'can' => ['scenarios', 'schedules', 'reports']],
		'recruiter' => ['name' => 'Рекрутер', 'scope' => 'limited', 'can' => ['schedules', 'candidates']],
	];

	/**
	 * Access from the form or from an invite, made consistent: an owner has everything, sending and exporting need
	 * candidates, bots need the whole account.
	 *
	 * @return array ['role', 'scope', 'can' => [permission => 0|1], 'scenarios' => int[]]
	 */
	public static function normalizeAccess(array $input): array
	{
		$owner = ($input['role'] ?? '') === 'owner';
		$scope = $owner || ($input['scope'] ?? '') === 'all' ? 'all' : 'limited';

		$can = [];
		foreach (Access::CAPABILITIES as $capability => $name) {
			$can[$capability] = $owner || !empty($input['can'][$capability]) ? 1 : 0;
		}
		foreach (Access::NEEDS as $capability => $needed) {
			if ($can[$capability]) $can[$needed] = 1;
		}
		if ($scope !== 'all') $can['bots'] = 0;

		$scenarios = $scope === 'all' || !is_array($input['scenarios'] ?? null) ? [] : array_map('intval', $input['scenarios']);
		return ['role' => $owner ? 'owner' : 'manager', 'scope' => $scope, 'can' => $can, 'scenarios' => array_values(array_unique($scenarios))];
	}

	/** Members with their login, name and granted scenarios; owners first */
	public function getMembers(int $id_account): array
	{
		$members = $this->objDatabase->Query(
			"SELECT m.*, u.login, p.first_name_user, p.last_name_user
			FROM account_members m
			JOIN {$this->getFromConfig('tables.users')} u ON u.id_user = m.id_user
			LEFT JOIN {$this->getFromConfig('tables.users_profiles')} p ON p.id_user = m.id_user
			WHERE m.id_account = :id_account AND m.status = 'active'
			GROUP BY m.id
			ORDER BY m.role = 'owner' DESC, m.id",
			['id_account' => $id_account], 1, 1
		) ?: [];

		$grants = $this->objDatabase->Query(
			'SELECT g.id_member, g.id_scenario FROM member_scenarios g JOIN account_members m ON m.id = g.id_member WHERE m.id_account = :id_account',
			['id_account' => $id_account], 1, 1
		) ?: [];
		foreach ($members as &$member) {
			$member['scenarios'] = [];
			foreach ($grants as $grant) {
				if ($grant['id_member'] === $member['id']) $member['scenarios'][] = (int)$grant['id_scenario'];
			}
			$member['can'] = [];
			foreach (Access::CAPABILITIES as $capability => $name) $member['can'][$capability] = (int)$member['can_' . $capability];
		}
		unset($member);
		return $members;
	}

	/** Changes a member's access. Returns '' or the reason why not */
	public function updateMember(int $id_account, int $id_member, array $access): string
	{
		return $this->change($id_account, $id_member, function ($member) use ($id_account, $access) {
			if ($member['role'] === 'owner' && $access['role'] !== 'owner' && $this->isLastOwner($id_account, $member)) {
				return 'Это единственный владелец. Сначала сделайте владельцем кого-то ещё.';
			}
			$this->writeAccess($id_account, (int)$member['id'], $access);
			if ($access['role'] !== 'owner') $this->cancelInvitesOf($id_account, $member);
			return '';
		});
	}

	/** Takes the person out of the account; their login and what they created stay. Returns '' or the reason why not */
	public function removeMember(int $id_account, int $id_member): string
	{
		return $this->change($id_account, $id_member, function ($member) use ($id_account) {
			if ($member['role'] === 'owner' && $this->isLastOwner($id_account, $member)) {
				return 'Это единственный владелец, его нельзя удалить.';
			}
			$this->execute('DELETE FROM account_members WHERE id = :id', ['id' => $member['id']]); // grants go with it (cascade)
			$this->cancelInvitesOf($id_account, $member);
			return '';
		});
	}

	// Runs the change with the account locked, so two owners can't remove each other at the same moment
	private function change(int $id_account, int $id_member, callable $change): string
	{
		$this->objDatabase->beginTransaction();
		try {
			$this->lockAccount($id_account);
			$member = $this->objDatabase->Query(
				"SELECT * FROM account_members WHERE id = :id AND id_account = :id_account AND status = 'active'",
				['id' => $id_member, 'id_account' => $id_account], 0, 1
			);
			$error = empty($member) ? 'Участник не найден.' : $change($member);
			$error === '' ? $this->objDatabase->commit() : $this->objDatabase->rollBack();
			return $error;
		} catch (Exception $e) {
			$this->objDatabase->rollBack();
			logEvent('[Members] change failed', ['error' => $e->getMessage()], 'ERROR');
			return 'Не удалось сохранить изменения.';
		}
	}

	private function lockAccount(int $id_account)
	{
		$this->execute('SELECT id_account FROM accounts WHERE id_account = :id FOR UPDATE', ['id' => $id_account]);
	}

	// A former owner must not come back through a link they made earlier
	private function cancelInvitesOf(int $id_account, array $member)
	{
		$this->execute(
			'DELETE FROM account_invites WHERE id_account = :id_account AND created_by = :id_user AND used_at IS NULL',
			['id_account' => $id_account, 'id_user' => $member['id_user']]
		);
	}

	// Another owner counts only if they can sign in
	private function isLastOwner(int $id_account, array $member): bool
	{
		$others = $this->objDatabase->Query(
			"SELECT m.id FROM account_members m
			JOIN {$this->getFromConfig('tables.users')} u ON u.id_user = m.id_user AND u.status = 'active'
			WHERE m.id_account = :id_account AND m.role = 'owner' AND m.status = 'active' AND m.id != :id",
			['id_account' => $id_account, 'id' => $member['id']], 1, 1
		);
		return empty($others);
	}

	private function writeAccess(int $id_account, int $id_member, array $access)
	{
		$set = [];
		$params = ['id' => $id_member, 'role' => $access['role'], 'scope' => $access['scope']];
		foreach (Access::CAPABILITIES as $capability => $name) {
			$set[] = "can_{$capability} = :{$capability}";
			$params[$capability] = $access['can'][$capability];
		}
		$this->execute('UPDATE account_members SET role = :role, scope = :scope, ' . implode(', ', $set) . ' WHERE id = :id', $params);

		$this->execute('DELETE FROM member_scenarios WHERE id_member = :id', ['id' => $id_member]);
		foreach ($access['scenarios'] as $id_scenario) {
			// only scenarios of this account
			$this->execute(
				"INSERT INTO member_scenarios (id_member, id_scenario)
				SELECT :id_member, id_scenario FROM {$this->getFromConfig('tables.scenarios')} WHERE id_scenario = :id_scenario AND id_user = :id_account",
				['id_member' => $id_member, 'id_scenario' => $id_scenario, 'id_account' => $id_account]
			);
		}
	}

	// Data::Query hides SQL errors; inside a transaction they must stop it
	private function execute(string $sql, array $params): PDOStatement
	{
		$stmt = $this->objDatabase->getPDO()->prepare($sql);
		$stmt->execute($params);
		return $stmt;
	}

	// ---------- invites ----------

	/** Creates an invite and returns the token for the link: only its hash is stored, so it can't be shown again */
	public function createInvite(int $id_account, array $access, string $note, int $created_by): string
	{
		$token = bin2hex(random_bytes(32));
		$this->execute(
			'INSERT INTO account_invites (id_account, email, access_json, token_hash, expires_at, created_by)
			VALUES (:id_account, :note, :access_json, :token_hash, NOW() + INTERVAL ' . self::INVITE_HOURS . ' HOUR, :created_by)',
			[
				'id_account' => $id_account,
				'note' => $note === '' ? null : mb_substr($note, 0, 255),
				'access_json' => json_encode($access),
				'token_hash' => hash('sha256', $token),
				'created_by' => $created_by,
			]
		);
		return $token;
	}

	/**
	 * The last link made in this session, while it still works: it stays on the page after a reload or a lost response.
	 *
	 * @return array|null ['url', 'account_name']
	 */
	public function getLastLink($id_account = null)
	{
		$token = $_SESSION['new_invite_token'] ?? '';
		$invite = $token === '' ? null : $this->findInvite($token);
		if ($invite === null || ($id_account !== null && (int)$invite['id_account'] !== $id_account)) return null;
		return ['url' => '/invite.php?t=' . $token, 'account_name' => $invite['account_name']];
	}

	// Saved at once, so a slow or broken response can't lose the link or keep the session locked for the next click
	public function rememberLink(string $token)
	{
		$_SESSION['new_invite_token'] = $token;
		session_write_close();
	}

	/** New link for an invite that waits: the old one stops working, the 72 hours start again. '' = no such invite */
	public function renewInvite(int $id_account, int $id_invite): string
	{
		$token = bin2hex(random_bytes(32));
		$updated = $this->execute(
			'UPDATE account_invites SET token_hash = :token_hash, expires_at = NOW() + INTERVAL ' . self::INVITE_HOURS . ' HOUR
			WHERE id = :id AND id_account = :id_account AND used_at IS NULL',
			['token_hash' => hash('sha256', $token), 'id' => $id_invite, 'id_account' => $id_account]
		)->rowCount();
		return $updated === 1 ? $token : '';
	}

	/** Invites that still work */
	public function getInvites(int $id_account): array
	{
		return $this->objDatabase->Query(
			'SELECT id, email, access_json, expires_at FROM account_invites
			WHERE id_account = :id_account AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC',
			['id_account' => $id_account], 1, 1
		) ?: [];
	}

	public function revokeInvite(int $id_account, int $id_invite): bool
	{
		return (bool)$this->objDatabase->Query(
			'DELETE FROM account_invites WHERE id = :id AND id_account = :id_account AND used_at IS NULL',
			['id' => $id_invite, 'id_account' => $id_account], 0, 0
		);
	}

	/** The invite of a link that still works, with account_name; null otherwise */
	public function findInvite(string $token)
	{
		return $this->objDatabase->Query(
			"SELECT i.*, a.name AS account_name FROM account_invites i
			JOIN accounts a ON a.id_account = i.id_account AND a.status = 'active'
			WHERE i.token_hash = :hash AND i.used_at IS NULL AND i.expires_at > NOW()",
			['hash' => hash('sha256', $token)], 0, 1
		) ?: null;
	}

	/**
	 * Uses the link once and makes the person a member with the access written in it.
	 *
	 * @param string    $token
	 * @param int|array $user  id_user of an existing login, or ['login', 'password', 'ip'] to create one
	 * @return array ['error' => string, 'id_user' => int, 'id_account' => int]
	 */
	public function acceptInvite(string $token, $user): array
	{
		$failed = function ($error) {
			$this->objDatabase->rollBack();
			return ['error' => $error, 'id_user' => 0, 'id_account' => 0];
		};

		$this->objDatabase->beginTransaction();
		try {
			$invite = $this->findInvite($token);
			// the row changes only for the first of two simultaneous clicks
			if ($invite === null
				|| $this->execute('UPDATE account_invites SET used_at = NOW() WHERE id = :id AND used_at IS NULL', ['id' => $invite['id']])->rowCount() !== 1) {
				return $failed('Ссылка уже использована или устарела. Попросите новую.');
			}
			$id_account = (int)$invite['id_account'];
			$this->lockAccount($id_account);

			$id_user = is_array($user) ? $this->createUser($user) : (int)$user;
			if (!empty($this->objDatabase->Query(
				'SELECT id FROM account_members WHERE id_account = :id_account AND id_user = :id_user',
				['id_account' => $id_account, 'id_user' => $id_user], 0, 1
			))) {
				return $failed('Вы уже участник этого аккаунта.');
			}
			$this->execute(
				"INSERT INTO account_members (id_account, id_user, role) VALUES (:id_account, :id_user, 'manager')",
				['id_account' => $id_account, 'id_user' => $id_user]
			);
			$this->writeAccess($id_account, $this->objDatabase->lastInsertId(), self::normalizeAccess(json_decode($invite['access_json'], true) ?: []));

			$this->objDatabase->commit();
			return ['error' => '', 'id_user' => $id_user, 'id_account' => $id_account];
		} catch (Exception $e) {
			logEvent('[Members] invite failed', ['error' => $e->getMessage()], 'ERROR');
			return $failed('Не удалось принять приглашение. Обратитесь к владельцу аккаунта.');
		}
	}

	/** Login row, for Access::signIn */
	public function getUser(int $id_user): array
	{
		return $this->objDatabase->Query(
			"SELECT * FROM {$this->getFromConfig('tables.users')} WHERE id_user = :id", ['id' => $id_user], 0, 1
		) ?: [];
	}

	// rights is what every existing login of a client has; it no longer opens anything (see Access)
	private function createUser(array $user): int
	{
		$this->execute(
			"INSERT INTO {$this->getFromConfig('tables.users')} (login, password, ip, rights, id_user_tg) VALUES (:login, :password, :ip, 'User', '0')",
			['login' => $user['login'], 'password' => password_hash($user['password'], PASSWORD_BCRYPT), 'ip' => $user['ip']]
		);
		return $this->objDatabase->lastInsertId();
	}

	// ---------- accounts, for the platform admin ----------

	/** Every account with the logins of its owners and the number of members and scenarios */
	public function getAccounts(): array
	{
		return $this->objDatabase->Query(
			"SELECT a.*,
				(SELECT GROUP_CONCAT(u.login SEPARATOR ', ') FROM account_members m JOIN {$this->getFromConfig('tables.users')} u ON u.id_user = m.id_user
					WHERE m.id_account = a.id_account AND m.role = 'owner') AS owners,
				(SELECT COUNT(*) FROM account_members m WHERE m.id_account = a.id_account) AS members,
				(SELECT COUNT(*) FROM {$this->getFromConfig('tables.scenarios')} s WHERE s.id_user = a.id_account) AS scenarios
			FROM accounts a ORDER BY a.name", [], 1, 1
		) ?: [];
	}

	public function createAccount(string $name): int
	{
		$this->execute('INSERT INTO accounts (name) VALUES (:name)', ['name' => mb_substr($name, 0, 255)]);
		return $this->objDatabase->lastInsertId();
	}
}
