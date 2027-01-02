<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['building_id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['building_id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="building_code">Building code *</label>
        <input id="building_code" name="building_code" value="<?= old($data, 'building_code') ?>"
               required maxlength="20" placeholder="e.g. A1">
        <?= $err('building_code') ?>
    </div>

    <div class="field">
        <label for="building_name">Building name *</label>
        <input id="building_name" name="building_name" value="<?= old($data, 'building_name') ?>"
               required maxlength="100" placeholder="e.g. Building A1">
        <?= $err('building_name') ?>
    </div>

    <div class="field">
        <label for="address">Address</label>
        <input id="address" name="address" value="<?= old($data, 'address') ?>" maxlength="255">
        <?= $err('address') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (Building::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'ACTIVE') === $st ? 'selected' : '' ?>>
                    <?= $st ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"><?= old($data, 'description') ?></textarea>
        <?= $err('description') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/buildings') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>