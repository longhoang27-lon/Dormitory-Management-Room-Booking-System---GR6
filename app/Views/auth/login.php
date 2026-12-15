<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body class="login-page">
<form method="post" action="<?= url('/login') ?>" class="card login-card" data-validate novalidate>
    <h1>Dormitory G6</h1>
    <p class="muted">Log in to continue</p>

    <?php if (!empty($errors['login'])): ?>
        <div class="alert alert-error"><?= e($errors['login']) ?></div>
    <?php endif; ?>

    <?= csrf_field() ?>
    <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="<?= old($data, 'username') ?>" required maxlength="50" autofocus>
        <small class="error"></small>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        <small class="error"></small>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Log in</button>
</form>
<script src="<?= url('/assets/js/validation.js') ?>"></script>
</body>
</html>
