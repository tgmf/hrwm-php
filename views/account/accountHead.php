<?php
// views/account/accountHead.php
// Начало страниц «Участники» и «Аккаунты»: шапка, меню, уведомление, последняя ссылка-приглашение. Vars: $page_title, $invite_link
$e = function ($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $e($page_title) ?></title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<link href="/css/style1.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php require_once __DIR__ . '/../menuView.php'; ?>
<div class="container mt-4 mb-5" style="max-width: 900px;">
<?php if ($toast != '') $objToasts->viewToast($toast, $type_toast); ?>
	<h1 class="h3 mb-3"><?= $e($page_title) ?></h1>

<?php if ($invite_link !== null): ?>
	<div class="alert alert-success">
		<label for="inviteLink" class="form-label fw-bold">Ссылка-приглашение в «<?= $e($invite_link['account_name']) ?>» готова</label>
		<div class="input-group">
			<input id="inviteLink" class="form-control" readonly value="<?= $e($invite_link['url']) ?>">
			<button type="button" class="btn btn-success" id="inviteCopy">Скопировать</button>
		</div>
		<div class="form-text">Действует <?= Members::INVITE_HOURS ?> ч. и только один раз. Кто откроет её первым, тот и получит доступ, поэтому отправьте её лично. Здесь она видна, пока вы не выйдете или не создадите другую.</div>
	</div>
	<script>
	(function () {
		const link = document.getElementById("inviteLink");
		link.value = location.origin + link.value;
		document.getElementById("inviteCopy").addEventListener("click", function () {
			link.select();
			if (navigator.clipboard) navigator.clipboard.writeText(link.value);
			else document.execCommand("copy"); // без https буфер обмена доступен только так
			this.textContent = "Скопировано";
		});
	})();
	</script>
<?php endif; ?>
