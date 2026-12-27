<?php
// One form for Add and Edit. $locked = true for admin / student: the name cannot change.
// 1 form cho Thêm và Sửa. $locked = true với admin / student: không đổi được tên.
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="role_name">Role name *</label>
        <!-- readonly (not disabled) so the value is still sent; PHP checks it again anyway -->
        <!-- readonly (không phải disabled) để giá trị vẫn được gửi; PHP vẫn kiểm tra lại -->
        <input id="role_name" name="role_name" value="<?= old($data, 'role_name') ?>" required
               pattern="[a-z_]{2,30}" data-message="Role name: 2-30 lowercase letters or &quot;_&quot;."
               <?= $locked ? 'readonly' : '' ?>>
        <?= $err('role_name') ?>
    </div>

    <div class="field">
        <label for="description">Description</label>
        <input id="description" name="description" value="<?= old($data, 'description') ?>" maxlength="255">
        <?= $err('description') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/roles') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
