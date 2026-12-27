<?php
// Roles list. admin and student have no Delete button (the code needs them).
// Danh sách vai trò. admin và student không có nút Delete (code cần 2 vai trò này).
?>
<div class="page-head">
    <h1>Roles</h1>
    <a class="btn btn-primary" href="<?= url('/roles/create') ?>">+ Add role</a>
</div>

<div class="table-wrap">
<table>
    <thead>
    <tr><th>Role name</th><th>Description</th><th>Accounts</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if (empty($roles)): ?>
        <tr><td colspan="4" class="muted">No roles found.</td></tr>
    <?php endif; ?>
    <?php foreach ($roles as $r): ?>
        <?php $system = in_array($r['role_name'], Role::SYSTEM_ROLES, true); ?>
        <tr>
            <td><?= e($r['role_name']) ?><?= $system ? ' <span class="muted">(system)</span>' : '' ?></td>
            <td><?= e($r['description'] ?? '') ?></td>
            <td><?= (int) $r['user_count'] ?></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/roles/edit?id=' . (int) $r['id']) ?>">Edit</a>
                <?php if (!$system): ?>
                    <!-- Delete is a POST form, never a GET link / Xoá bằng form POST, không dùng link GET -->
                    <form method="post" action="<?= url('/roles/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete role <?= e($r['role_name']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
