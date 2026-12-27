<?php
// One form for both Add and Edit. The password boxes are always empty.
// 1 form dùng chung cho Thêm và Sửa. Ô mật khẩu luôn để trống.
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
$isEdit = !empty($data['id']);
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="username">Username *</label>
        <input id="username" name="username" value="<?= old($data, 'username') ?>"
               required pattern="[A-Za-z0-9_.]{3,50}" data-message="Username: 3-50 letters, digits, &quot;_&quot; or &quot;.&quot;.">
        <?= $err('username') ?>
    </div>

    <div class="field">
        <label for="role_id">Role *</label>
        <select id="role_id" name="role_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= (int) $r['id'] ?>" <?= (int) ($data['role_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                    <?= e($r['role_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('role_id') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (User::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'active') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="field">
        <!-- Required only when adding / Chỉ bắt buộc khi thêm mới -->
        <label for="password">Password <?= $isEdit ? '(leave empty to keep)' : '*' ?></label>
        <input id="password" name="password" type="password" autocomplete="new-password"
               pattern=".{8,72}" data-message="Password must be 8-72 characters." maxlength="72" <?= $isEdit ? '' : 'required' ?>>
        <?= $err('password') ?>
    </div>

    <div class="field">
        <label for="password_confirm">Confirm password</label>
        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72">
        <?= $err('password_confirm') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/users') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
