<?php
// One form for Add and Edit / 1 form dùng chung cho Thêm và Sửa
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="faculty_code">Code *</label>
        <!-- The controller turns the code into capitals before saving / Controller đổi mã sang chữ in hoa trước khi lưu -->
        <input id="faculty_code" name="faculty_code" value="<?= old($data, 'faculty_code') ?>" required
               pattern="[A-Za-z0-9]{2,10}" data-message="Code: 2-10 letters or digits (e.g. MIS).">
        <?= $err('faculty_code') ?>
    </div>

    <div class="field">
        <label for="faculty_name">Name *</label>
        <input id="faculty_name" name="faculty_name" value="<?= old($data, 'faculty_name') ?>" required maxlength="100">
        <?= $err('faculty_name') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/faculties') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
