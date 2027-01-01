<?php $user = Auth::user(); $flash = take_flash(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('/assets/css/m3.css') ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= url('/') ?>">Dormitory G6</a>
    <button class="menu-toggle" type="button" aria-label="Menu"
            onclick="document.body.classList.toggle('menu-open')">&#9776;</button>
    <nav class="menu">
        <a href="<?= url('/') ?>">Dashboard</a>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= url('/students') ?>">Students</a>
            <a href="<?= url('/users') ?>">Accounts</a>
            <a href="<?= url('/documents') ?>">Documents</a>
            <a href="<?= url('/roles') ?>">Roles</a>
            <a href="<?= url('/faculties') ?>">Faculties</a>
            <!-- Each member adds the links of his/her own tables here -->
            <a href="<?= url('/registration-periods') ?>">Periods</a>
            <a href="<?= url('/priority-criteria') ?>">Priority</a>
            <a href="<?= url('/room-applications') ?>">Applications</a>
            <a href="<?= url('/contracts') ?>">Contracts</a>
            <a href="<?= url('/check-records') ?>">Check-in/out</a>
            <a href="<?= url('/meter-readings') ?>">Meter Readings</a>
            <a href="<?= url('/invoices') ?>">Invoices</a>
            <a href="<?= url('/payments') ?>">Payments</a>
            <a href="<?= url('/violation-types') ?>">Violation Types</a>
            <a href="<?= url('/violation-records') ?>">Violation Records</a>
            <!-- Other members add their links here -->
        <?php else: ?>
            <a href="<?= url('/my/documents') ?>">My documents</a>
            <!-- Student links of each module go here -->
        <?php endif; ?>
        <span class="who"><?= e($user['username']) ?> (<?= e($user['role']) ?>)</span>
        <form method="post" action="<?= url('/logout') ?>" class="inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-light">Log out</button>
        </form>
    </nav>
</header>

<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php require $content; ?>
</main>

<script src="<?= url('/assets/js/validation.js') ?>"></script>
<script src="<?= url('/assets/js/m3-ajax.js') ?>"></script>
</body>
</html>
