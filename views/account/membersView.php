<?php
// views/account/membersView.php
// Участники аккаунта. Vars: $members, $invites, $account_scenarios, $invite_link, $toast, $type_toast
$page_title = 'Участники';
require __DIR__ . '/accountHead.php';

$proc = '/processing/account/membersProc.php';
$scenario_names = array_column($account_scenarios, 'name', 'id_scenario');

// Доступ одной строкой
$describe = function (array $access) use ($scenario_names) {
	if ($access['role'] === 'owner') return 'Полный доступ';
	$names = array_intersect_key(Access::CAPABILITIES, array_filter($access['can']));
	$text = $names ? implode(', ', $names) : 'Пока ничего не разрешено';
	if ($access['scope'] === 'all') return $text . '. Все сценарии';
	$granted = array_intersect_key($scenario_names, array_flip($access['scenarios']));
	return $text . '. Сценарии: ' . ($granted ? implode(', ', $granted) : 'не выбраны');
};
?>
	<p class="text-muted">Аккаунт «<?= $e($objAccess->accountName()) ?>». Изменения действуют со следующего клика участника.</p>

	<div class="alert alert-info small">
		Разрешение «Сценарии» не защищает данные кандидатов: тот, кто редактирует сценарий, может настроить отправку ответов в любой чат Telegram. Давайте его тем, кому доверяете эти данные.
	</div>

<?php foreach ($members as $member): ?>
<?php
	$name = trim($member['first_name_user'] . ' ' . $member['last_name_user']);
	$is_me = (int)$member['id_user'] === $objAccess->userId();
	$access = $member;
?>
	<div class="card mb-2">
		<div class="card-body py-2">
			<div class="d-flex align-items-center gap-2">
				<div class="flex-grow-1">
					<strong><?= $e($name !== '' ? $name : $member['login']) ?></strong>
					<?php if ($name !== ''): ?><span class="text-muted"><?= $e($member['login']) ?></span><?php endif; ?>
					<?php if ($is_me): ?><span class="badge bg-secondary">Вы</span><?php endif; ?>
					<span class="badge <?= $member['role'] === 'owner' ? 'bg-success' : 'bg-primary' ?>"><?= $member['role'] === 'owner' ? 'Владелец' : 'Менеджер' ?></span>
					<div class="small text-muted"><?= $e($describe($member)) ?></div>
				</div>
				<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#member<?= (int)$member['id'] ?>">Изменить</button>
				<form method="POST" action="<?= $proc ?>" data-confirm="<?= $e($is_me ? 'Выйти из этого аккаунта? Вернуться можно будет только по новому приглашению.' : 'Удалить участника ' . $member['login'] . '? Доступ закроется сразу, созданное им останется.') ?>">
					<input type="hidden" name="id_member" value="<?= (int)$member['id'] ?>">
					<button type="submit" name="remove_member" class="btn btn-sm btn-outline-danger">Удалить</button>
				</form>
			</div>
			<form method="POST" action="<?= $proc ?>" class="collapse border-top mt-2 pt-3" id="member<?= (int)$member['id'] ?>">
				<input type="hidden" name="id_member" value="<?= (int)$member['id'] ?>">
				<?php require __DIR__ . '/accessFieldsView.php'; ?>
				<button type="submit" name="save_member" class="btn btn-success mt-3">Сохранить</button>
			</form>
		</div>
	</div>
<?php endforeach; ?>

<?php if ($invites): ?>
	<h2 class="h5 mt-4">Ждут ответа</h2>
	<ul class="list-group">
<?php foreach ($invites as $invite): $invited = Members::normalizeAccess(json_decode($invite['access_json'], true) ?: []); ?>
		<li class="list-group-item d-flex align-items-center gap-2">
			<div class="flex-grow-1">
				<?= $e($invite['email'] ?? 'Без пометки') ?>
				<span class="badge <?= $invited['role'] === 'owner' ? 'bg-success' : 'bg-primary' ?>"><?= $invited['role'] === 'owner' ? 'Владелец' : 'Менеджер' ?></span>
				<div class="small text-muted"><?= $e($describe($invited)) ?>. Действует до <?= $e(date('d.m.Y H:i', strtotime($invite['expires_at']))) ?></div>
			</div>
			<form method="POST" action="<?= $proc ?>">
				<input type="hidden" name="id_invite" value="<?= (int)$invite['id'] ?>">
				<button type="submit" name="renew_invite" class="btn btn-sm btn-outline-primary" title="Прежняя ссылка перестанет работать">Новая ссылка</button>
				<button type="submit" name="revoke_invite" class="btn btn-sm btn-outline-danger">Отозвать</button>
			</form>
		</li>
<?php endforeach; ?>
	</ul>
<?php endif; ?>

	<h2 class="h5 mt-4">Пригласить</h2>
	<form method="POST" action="<?= $proc ?>" class="card card-body">
		<label class="form-label">Для кого (пометка для вас)
			<input name="note" class="form-control" maxlength="255" placeholder="Например: Анна, рекрутер">
		</label>
		<?php
		$access = ['role' => 'manager', 'scope' => 'limited', 'can' => [], 'scenarios' => []];
		require __DIR__ . '/accessFieldsView.php';
		?>
		<div class="mt-3"><button type="submit" name="create_invite" class="btn btn-success">Создать ссылку</button></div>
	</form>
</div>

<script>
(function () {
	const presets = <?= json_encode(Members::PRESETS, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

	document.querySelectorAll(".access-fields").forEach(box => {
		const role = box.querySelector("[name=role]");
		const scope = box.querySelector("[name=scope]");
		const preset = box.querySelector(".access-preset");
		const can = {};
		box.querySelectorAll("[data-can]").forEach(input => { can[input.dataset.can] = input; });

		// то же, что Members::normalizeAccess на сервере
		function refresh(changed) {
			Object.values(can).forEach(input => {
				const needed = can[input.dataset.needs];
				if (!needed) return;
				if (changed === needed && !needed.checked) input.checked = false;
				else if (input.checked) needed.checked = true;
			});
			can.bots.disabled = scope.value !== "all";
			if (can.bots.disabled) can.bots.checked = false;

			const show = (selector, visible) => box.querySelectorAll(selector).forEach(el => { el.hidden = !visible; });
			show(".owner-only", role.value === "owner");
			show(".manager-only", role.value !== "owner");
			show(".limited-only", scope.value !== "all");
		}

		box.addEventListener("change", e => {
			if (e.target === preset && presets[preset.value]) {
				scope.value = presets[preset.value].scope;
				Object.entries(can).forEach(([name, input]) => { input.checked = presets[preset.value].can.includes(name); });
			} else if (e.target !== preset && e.target.name !== "scenarios[]") {
				preset.value = "";
			}
			refresh(e.target);
		});
		refresh();
	});

	document.querySelectorAll("form[data-confirm]").forEach(form => {
		form.addEventListener("submit", e => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
	});
})();
</script>
</body>
</html>
