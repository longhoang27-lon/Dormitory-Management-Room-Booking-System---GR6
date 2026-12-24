<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="criteria_code">Criteria code *</label>
        <input id="criteria_code" name="criteria_code" value="<?= old($data, 'criteria_code') ?>"
               required maxlength="20" pattern="[A-Za-z0-9_-]{2,20}"
               placeholder="e.g. POLICY, POOR, FAR"
               data-message="Criteria code must be 2-20 characters (letters, numbers, - or _).">
        <?= $err('criteria_code') ?>
    </div>

    <div class="field">
        <label for="points">Priority points *</label>
        <input id="points" name="points" type="number" min="1" max="1000" step="1"
               value="<?= old($data, 'points', '10') ?>" required>
        <?= $err('points') ?>
    </div>

    <div class="field field-full">
        <label for="criteria_name">Criteria name *</label>
        <input id="criteria_name" name="criteria_name" value="<?= old($data, 'criteria_name') ?>"
               required maxlength="150" placeholder="e.g. Child of a war invalid or martyr">
        <?= $err('criteria_name') ?>
    </div>

    <div class="field field-full">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"
                  placeholder="Optional details or eligibility notes"><?= old($data, 'description') ?></textarea>
        <?= $err('description') ?>
    </div>

    <div class="field">
        <label for="is_active">Active status *</label>
        <select id="is_active" name="is_active" required>
            <option value="1" <?= (string) ($data['is_active'] ?? '1') === '1' ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= (string) ($data['is_active'] ?? '1') === '0' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <?= $err('is_active') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/priority-criteria') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
