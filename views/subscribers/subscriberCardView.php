<?php
// subscriberCardView.php
// Карточка подписчика (содержимое модального окна). Данные: $card из Subscribers::getSubscriberCard(), $load_error

$subscriber = $card['subscriber'];

$h = fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
// Block texts are Telegram HTML: tags out, entities decoded, then escaped for the page
$plain = fn($html) => $h(trim(html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$short = fn($html) => $plain(mb_strimwidth(strip_tags((string)$html), 0, 200, '…', 'UTF-8'));
$date = fn($value, $tz) => empty($value) ? '—' : TimezoneHelper::formatForDisplay($value, $tz, 'd.m.Y H:i');

$registry = VariableRegistry::getAvailableVariables();
$booking_statuses = ['active' => 'Активна', 'completed' => 'Завершена', 'cancelled' => 'Отменена'];
$mailing_statuses = ['pending' => 'В очереди', 'sent' => 'Отправлено', 'failed' => 'Ошибка'];

$full_name = trim($subscriber['first_name'] . ' ' . $subscriber['last_name']);
$bot_timezone = $subscriber['timezone'] ?: TimezoneHelper::getServerTimezone();
?>

<?php if ($load_error !== ''): ?>
	<div class="alert alert-warning">Часть данных не загрузилась, карточка может быть неполной.</div>
<?php endif; ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
	<h4 class="mb-0"><?= $h($full_name !== '' ? $full_name : 'Без имени') ?></h4>
	<?php if (!empty($subscriber['user_name'])): ?>
		<a href="https://t.me/<?= $h($subscriber['user_name']) ?>" target="_blank" rel="noopener">@<?= $h($subscriber['user_name']) ?></a>
	<?php endif; ?>
	<?php if (!empty($subscriber['is_banned'])): ?>
		<span class="badge bg-danger">Заблокирован</span>
	<?php elseif (empty($subscriber['bot_blocked_at'])): ?>
		<span class="badge bg-success">Активен</span>
	<?php endif; ?>
	<?php if (!empty($subscriber['bot_blocked_at'])): ?>
		<span class="badge bg-secondary">Отписался <?= $h($date($subscriber['bot_blocked_at'], $bot_timezone)) ?></span>
	<?php endif; ?>
</div>

<div class="row g-3 mb-2">
	<div class="col-md"><div class="text-muted small">chat_id</div><?= $h($subscriber['chat_id']) ?></div>
	<div class="col-md"><div class="text-muted small">Бот</div><?= $h($subscriber['bot_name_user']) ?><?= !empty($subscriber['bot_name_tg']) ? ' (@' . $h($subscriber['bot_name_tg']) . ')' : '' ?></div>
	<div class="col-md"><div class="text-muted small">Дата подписки</div><?= $h($date($subscriber['date_time_created'], $bot_timezone)) ?></div>
</div>
<p class="text-muted small">Время — в часовом поясе бота (<?= $h($bot_timezone) ?>).</p>

<?php if (empty($card['scenarios'])): ?>
	<p class="text-muted">Данных по сценариям нет: сценарий, который проходил подписчик, удалён.</p>
<?php endif; ?>

<?php foreach ($card['scenarios'] as $index => $scenario):
	$tz = $scenario['timezone'] ?: $bot_timezone;
	$is_current = (string)$scenario['id_bot'] === (string)$subscriber['id_bot'];
	$variables = json_decode((string)$scenario['scenario_variables'], true) ?: [];
	$attempts = array_filter(json_decode((string)$scenario['current_try_with_tag'], true) ?: []);
	// date_last_visit is also moved by triggers and mailings; last_visit is the user's own activity
	$last_visit = !empty($variables['default']['last_visit']) ? $variables['default']['last_visit'] : $scenario['date_last_visit'];
	$variables_count = array_sum(array_map(fn($tag_vars) => is_array($tag_vars) ? count($tag_vars) : 0, $variables));
?>
<details class="border rounded p-3 mb-3"<?= $index === 0 ? ' open' : '' ?>>
	<summary class="fw-bold">
		Сценарий «<?= $h($scenario['scenario_name']) ?>»
		<?php if ($is_current): ?>
			<span class="badge bg-primary">сценарий этого бота</span>
		<?php elseif (!empty($scenario['bot_name_tg'])): ?>
			<span class="badge bg-secondary">другой бот: @<?= $h($scenario['bot_name_tg']) ?></span>
		<?php else: ?>
			<span class="badge bg-secondary">не подключён к боту</span>
		<?php endif; ?>
	</summary>

	<?php if (($variables['default']['start_param'] ?? '') !== ''): ?>
		<div class="mt-3">
			<div class="text-muted small">Параметр ссылки (start_param)</div>
			<span class="text-break"><?= $h($variables['default']['start_param']) ?></span>
		</div>
	<?php endif; ?>

	<div class="row g-3 mt-1 mb-3">
		<div class="col-md-6">
			<div class="text-muted small">Сейчас на блоке</div>
			<b><?= $h($scenario['current_state']) ?></b> <?= $short($scenario['current_block_text']) ?>
		</div>
		<div class="col-md-3">
			<div class="text-muted small">Последний визит</div>
			<?= $h($date($last_visit, $tz)) ?>
		</div>
		<div class="col-md-3">
			<div class="text-muted small">Попытки</div>
			<?php if (empty($attempts)): ?>—<?php endif; ?>
			<?php foreach ($attempts as $tag => $count): ?>
				<div><?= $h($tag) ?>: <?= $h($count) ?></div>
			<?php endforeach; ?>
		</div>
		<?php if (!empty($scenario['stuck_on_step'])): ?>
			<div class="col-12">
				<div class="text-muted small">Застрял на блоке (сработал триггер ожидания)</div>
				<b><?= $h($scenario['stuck_on_step']) ?></b> <?= $short($scenario['stuck_block_text']) ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if (!empty($scenario['bookings'])): ?>
	<details class="mb-3" open>
		<summary>Записи (<?= count($scenario['bookings']) ?>)</summary>
		<div class="table-responsive mt-2"><table class="table table-sm mb-0">
			<thead><tr><th>Когда</th><th>Расписание</th><th>Статус</th><th>Тег</th><th>Создана</th></tr></thead>
			<tbody>
			<?php foreach ($scenario['bookings'] as $booking): ?>
				<tr>
					<td class="text-nowrap"><?= $h($date($booking['slot_time_start'], $tz)) ?>–<?= $h(TimezoneHelper::formatTimeOnly($booking['slot_time_end'], $tz)) ?></td>
					<td><?= $h($booking['schedule_name']) ?></td>
					<td><?= $h($booking_statuses[$booking['status']] ?? $booking['status']) ?></td>
					<td><?= $h($booking['primary_tag'] ?: 'default') ?></td>
					<td class="text-nowrap"><?= $h($date($booking['booking_time'], $tz)) ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table></div>
	</details>
	<?php endif; ?>

	<?php if (!empty($scenario['assessments'])): ?>
	<details class="mb-3" open>
		<summary>Оценки ИИ (<?= count($scenario['assessments']) ?>)</summary>
		<?php foreach ($scenario['assessments'] as $assessment): ?>
			<div class="border rounded p-2 mt-2 small">
				<div class="d-flex justify-content-between text-muted">
					<span>Тег <?= $h($assessment['primary_tag']) ?>, попытка <?= $h($assessment['num_try']) ?></span>
					<span><?= $h($date($assessment['created_at'], $tz)) ?></span>
				</div>
				<div><b>Общая оценка:</b> <?= $h($assessment['overall_score'] ?? '—') ?>/10</div>
				<?php foreach (['verdict' => 'Вердикт', 'strengths' => 'Сильные стороны', 'weaknesses' => 'Слабые стороны'] as $field => $label): ?>
					<?php if (!empty($assessment[$field])): ?>
						<div style="white-space: pre-line"><b><?= $label ?>:</b> <?= $h($assessment[$field]) ?></div>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ($assessment['ai_gen_probability'] !== null): ?>
					<div><b>Вероятность, что ответы написаны ИИ:</b> <?= $h($assessment['ai_gen_probability']) ?>%</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</details>
	<?php endif; ?>

	<details class="mb-3" open>
		<summary>История (<?= count($scenario['history']) ?>)</summary>
		<?php if (empty($scenario['history'])): ?>
			<p class="text-muted small mt-2 mb-0">Пусто. В историю попадают блоки с действием «Сохранить ответ пользователя» или все шаги, если это включено в настройках сценария.</p>
		<?php else: ?>
			<?php if (count($scenario['history']) >= 200): ?>
				<p class="text-muted small mt-2 mb-0">Показаны последние 200 записей.</p>
			<?php endif; ?>
			<div class="table-responsive mt-2" style="max-height: 400px"><table class="table table-sm small mb-0">
				<thead><tr><th>Дата</th><th>Блок</th><th>Ответ</th><th>Балл</th><th>Тег / попытка</th></tr></thead>
				<tbody>
				<?php foreach ($scenario['history'] as $row): ?>
					<tr>
						<td class="text-nowrap"><?= $h($date($row['date_time_created'], $tz)) ?></td>
						<td style="white-space: pre-line"><b><?= $h($row['state_key']) ?></b> <?= $plain($row['text_info_block']) ?></td>
						<td style="white-space: pre-line"><?= $h($row['text_answer']) ?><?php if (!empty($row['ai_comment'])): ?><div class="text-muted">ИИ: <?= $h($row['ai_score']) ?>/10. <?= $h($row['ai_comment']) ?></div><?php endif; ?></td>
						<td><?= !empty($row['is_answer']) ? $h($row['score']) : '' ?></td>
						<td><?= $h($row['primary_tag'] ?: 'default') ?><?= $row['num_try'] !== null ? ' / ' . $h($row['num_try']) : '' ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>
	</details>

	<details>
		<summary>Переменные (<?= $variables_count ?>)</summary>
		<div class="table-responsive mt-2" style="max-height: 400px"><table class="table table-sm small mb-0">
			<thead><tr><th>Тег</th><th>Переменная</th><th>Значение</th></tr></thead>
			<tbody>
			<?php foreach ($variables as $tag => $tag_vars): ?>
				<?php foreach ((array)$tag_vars as $name => $value):
					$meta = $registry['{' . $name . '}'] ?? null;
					if (!is_scalar($value)) {
						$value = $value === null ? '' : json_encode($value, JSON_UNESCAPED_UNICODE);
					} elseif (is_bool($value)) {
						$value = $value ? 'true' : 'false';
					} elseif (!empty($meta['is_date']) && $value !== '') {
						$value = $date($value, $tz); // stored in UTC
					}
				?>
				<tr>
					<td><?= $h($tag) ?></td>
					<td><code><?= $h($name) ?></code><?php if ($meta): ?><div class="text-muted"><?= $h($meta['label']) ?></div><?php endif; ?></td>
					<td style="white-space: pre-line; word-break: break-word"><?= $value === '' ? '—' : $h($value) ?></td>
				</tr>
				<?php endforeach; ?>
			<?php endforeach; ?>
			</tbody>
		</table></div>
	</details>
</details>
<?php endforeach; ?>

<?php if (!empty($card['mailings'])): ?>
<details class="border rounded p-3" open>
	<summary class="fw-bold">Рассылки (<?= count($card['mailings']) ?>)</summary>
	<div class="table-responsive mt-2"><table class="table table-sm small mb-0">
		<thead><tr><th>Рассылка</th><th>Статус</th><th>Дата</th></tr></thead>
		<tbody>
		<?php foreach ($card['mailings'] as $mailing): ?>
			<tr>
				<td><?= $h($mailing['name']) ?></td>
				<td><?= $h($mailing_statuses[$mailing['status']] ?? $mailing['status']) ?><?= !empty($mailing['error_message']) ? ': ' . $h($mailing['error_message']) : '' ?></td>
				<td class="text-nowrap"><?= $h($date($mailing['sent_at'] ?: $mailing['scheduled_datetime'], $bot_timezone)) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</details>
<?php endif; ?>
