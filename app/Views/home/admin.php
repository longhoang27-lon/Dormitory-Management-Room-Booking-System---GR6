<h1>Admin dashboard</h1>
<div class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="card stat">
            <span class="stat-value"><?= e($value) ?></span>
            <span class="stat-label"><?= e($label) ?></span>
        </div>
    <?php endforeach; ?>
</div>
