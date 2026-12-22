<?php
// views/account/accountsView.php
// Все аккаунты платформы. Vars: $all_accounts, $new_invite_link, $toast, $type_toast
$page_title = 'Аккаунты';
require __DIR__ . '/accountHead.php';

$proc = '/processing/account/accountProc.php';
?>
	<p class="text-muted">В чужом аккаунте вы работаете как его владелец. Каждый вход записывается.</p>

	<div class="table-responsive">
	<table class="table align-middle">
		<thead><tr><th>№</th><th>Аккаунт</th><th>Владельцы</th><th>Участников</th><th>Сценариев</th><th></th></tr></thead>
		<tbody>
<?php foreach ($all_accounts as $account): ?>
			<tr>
				<td><?= (int)$account['id_account'] ?></td>
				<td><?= $e($account['name']) ?><?php if ($account['status'] !== 'active'): ?> <span class="badge bg-secondary">Приостановлен</span><?php endif; ?></td>
				<td><?= $e($account['owners'] ?? 'Приглашение не принято') ?></td>
				<td><?= (int)$account['members'] ?></td>
				<td><?= (int)$account['scenarios'] ?></td>
				<td class="text-end">
<?php if ((int)$account['id_account'] === $objAccess->accountId()): ?>
					<span class="text-muted small">Вы здесь</span>
<?php else: ?>
					<form method="POST" action="<?= $proc ?>">
						<input type="hidden" name="id_account" value="<?= (int)$account['id_account'] ?>">
						<button type="submit" name="enter_account" class="btn btn-sm btn-outline-primary">Войти</button>
					</form>
<?php endif; ?>
				</td>
			</tr>
<?php endforeach; ?>
		</tbody>
	</table>
	</div>

	<h2 class="h5 mt-4">Новый аккаунт</h2>
	<form method="POST" action="<?= $proc ?>" class="card card-body">
		<label class="form-label">Название компании
			<input name="name" class="form-control" maxlength="255" required>
		</label>
		<div class="form-text mb-3">Появится ссылка для владельца: по ней он задаст свой логин и пароль.</div>
		<div><button type="submit" name="create_account" class="btn btn-success">Создать</button></div>
	</form>
</div>
</body>
</html>
