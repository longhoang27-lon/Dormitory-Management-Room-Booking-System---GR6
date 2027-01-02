<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
$isActiveVal = isset($data['is_active']) ? (string) $data['is_active'] : '1';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['room_type_id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['room_type_id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="type_name">Type name *</label>
        <input id="type_name" name="type_name" value="<?= old($data, 'type_name') ?>"
               required maxlength="50" placeholder="e.g. Standard 4-bed">
        <?= $err('type_name') ?>
    </div>

    <div class="field">
        <label for="capacity">Capacity (beds) *</label>
        <input id="capacity" name="capacity" type="number" min="1" max="50" step="1"
               value="<?= old($data, 'capacity', 4) ?>" required>
        <?= $err('capacity') ?>
    </div>

    <div class="field">
        <label for="monthly_fee">Monthly fee (VND) *</label>
        <input id="monthly_fee" name="monthly_fee" type="number" min="0" max="9999999999.99" step="0.01"
               value="<?= old($data, 'monthly_fee', '0.00') ?>" required>
        <?= $err('monthly_fee') ?>
    </div>

    <div class="field">
        <label for="is_active">Status *</label>
        <select id="is_active" name="is_active" required>
            <option value="1" <?= $isActiveVal === '1' ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= $isActiveVal === '0' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <?= $err('is_active') ?>
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"><?= old($data, 'description') ?></textarea>
        <?= $err('description') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/room-types') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>