<?php
// views/account/accessFieldsView.php
// Поля доступа участника: одинаковые в карточке участника и в новом приглашении.
// Vars: $access (role, scope, can, scenarios), $account_scenarios, $e
?>
<div class="access-fields">
	<div class="row g-3">
		<div class="col-sm-6">
			<label class="form-label">Роль
				<select name="role" class="form-select">
					<option value="manager"<?= $access['role'] === 'manager' ? ' selected' : '' ?>>Менеджер</option>
					<option value="owner"<?= $access['role'] === 'owner' ? ' selected' : '' ?>>Владелец</option>
				</select>
			</label>
			<div class="form-text owner-only">Владелец может всё, в том числе добавлять и удалять участников.</div>
		</div>
		<div class="col-sm-6 manager-only">
			<label class="form-label">Заготовка
				<select class="form-select access-preset">
					<option value="">Выбрать вручную</option>
<?php foreach (Members::PRESETS as $key => $preset): ?>
					<option value="<?= $key ?>"><?= $e($preset['name']) ?></option>
<?php endforeach; ?>
				</select>
			</label>
		</div>
	</div>

	<div class="row g-3 mt-1 manager-only">
		<fieldset class="col-sm-6">
			<legend class="h6">Что можно делать</legend>
<?php foreach (Access::CAPABILITIES as $capability => $name): ?>
			<div class="form-check form-switch">
				<label class="form-check-label">
					<input type="checkbox" class="form-check-input" name="can[<?= $capability ?>]" value="1" data-can="<?= $capability ?>"
						data-needs="<?= Access::NEEDS[$capability] ?? '' ?>"<?= !empty($access['can'][$capability]) ? ' checked' : '' ?>>
					<?= $e($name) ?>
				</label>
			</div>
<?php endforeach; ?>
			<div class="form-text">Рассылкам и экспорту нужны «Подписчики», ботам нужны все сценарии.</div>
		</fieldset>
		<fieldset class="col-sm-6">
			<legend class="h6">С какими сценариями</legend>
			<select name="scope" class="form-select mb-2" aria-label="С какими сценариями">
				<option value="all"<?= $access['scope'] === 'all' ? ' selected' : '' ?>>Со всеми</option>
				<option value="limited"<?= $access['scope'] === 'limited' ? ' selected' : '' ?>>Только с выбранными</option>
			</select>
			<div class="limited-only border rounded p-2" style="max-height: 220px; overflow-y: auto;">
<?php foreach ($account_scenarios as $scenario): ?>
				<div class="form-check">
					<label class="form-check-label">
						<input type="checkbox" class="form-check-input" name="scenarios[]" value="<?= (int)$scenario['id_scenario'] ?>"<?= in_array((int)$scenario['id_scenario'], $access['scenarios'], true) ? ' checked' : '' ?>>
						<?= $e($scenario['name']) ?>
					</label>
				</div>
<?php endforeach; ?>
<?php if (!$account_scenarios): ?>
				<span class="text-muted small">Сценариев пока нет.</span>
<?php endif; ?>
			</div>
			<div class="limited-only form-text">Сценарии, которые менеджер создаст сам, добавятся автоматически.</div>
		</fieldset>
	</div>
</div>
