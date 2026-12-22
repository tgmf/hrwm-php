<?php
// views/account/inviteView.php
// Приглашение в аккаунт. Vars: $invite (null — ссылка не действует), $error, $new_login
$e = function ($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title>Приглашение</title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container d-flex justify-content-center mt-5">
	<div class="card shadow" style="width: 100%; max-width: 420px;">
		<div class="card-body">
<?php if ($invite === null): ?>
			<h1 class="h4">Ссылка не действует</h1>
			<p>Она уже использована, отозвана или устарела. Попросите владельца аккаунта прислать новую.</p>
			<a href="/login.php">Войти</a>
<?php else: ?>
			<h1 class="h4">Приглашение в аккаунт «<?= $e($invite['account_name']) ?>»</h1>
<?php if ($error !== ''): ?>
			<div class="alert alert-danger py-2"><?= $e($error) ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['id_user'])): ?>
			<p>Вы вошли как <strong><?= $e($_SESSION['login']) ?></strong>. Аккаунт добавится к вашему логину.</p>
			<form method="POST" action="/invite.php">
				<button type="submit" name="join" class="btn btn-success w-100">Присоединиться</button>
			</form>
<?php else: ?>
			<p>Придумайте логин и пароль. Их будете знать только вы.</p>
			<form method="POST" action="/invite.php">
				<label class="form-label w-100">Логин
					<input name="login" class="form-control" minlength="4" maxlength="64" required autocomplete="username" value="<?= $e($new_login) ?>">
				</label>
				<label class="form-label w-100">Пароль
					<input type="password" name="password" class="form-control" minlength="8" maxlength="64" required autocomplete="new-password">
				</label>
				<label class="form-label w-100">Пароль ещё раз
					<input type="password" name="password_repeat" class="form-control" minlength="8" maxlength="64" required autocomplete="new-password">
				</label>
				<div class="form-text mb-3">Логин от 4 до 64 символов, пароль от 8 до 64, без пробелов.</div>
				<button type="submit" name="register" class="btn btn-success w-100">Создать логин и войти</button>
			</form>
			<p class="mt-3 mb-0 text-center">Уже есть логин? <a href="/login.php">Войдите</a>, и аккаунт добавится к нему.</p>
<?php endif; ?>
<?php endif; ?>
		</div>
	</div>
</div>
</body>
</html>
