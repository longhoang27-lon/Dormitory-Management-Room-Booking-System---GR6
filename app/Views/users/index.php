<?php
// List of accounts. $users comes from User::allWithRole() (no password_hash in it).
// Danh sách tài khoản. $users lấy từ User::allWithRole() (không có password_hash).
?>
<div class="page-head">
    <h1>Accounts</h1>
    <a class="btn btn-primary" href="<?= url('/users/create') ?>">+ Add account</a>
</div>

<form method="get" action="<?= url('/users') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by username or student name">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Username</th><th>Role</th><th>Student</th><th>Status</th><th>Created</th><th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($users)): ?>
        <tr><td colspan="6" class="muted">No accounts found.</td></tr>
    <?php endif; ?>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= e($u['username']) ?><?= (int) $u['id'] === $me ? ' <span class="muted">(you)</span>' : '' ?></td>
            <td><?= e($u['role_name']) ?></td>
            <td><?= $u['student_code'] !== null ? e($u['student_code'] . ' - ' . $u['full_name']) : '<span class="muted">-</span>' ?></td>
            <td><span class="badge badge-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
            <td><?= e($u['created_at']) ?></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/users/edit?id=' . (int) $u['id']) ?>">Edit</a>
                <?php if ((int) $u['id'] !== $me): ?>
                    <!-- Delete is a POST form, never a GET link / Xoá bằng form POST, không dùng link GET -->
                    <form method="post" action="<?= url('/users/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete account <?= e($u['username']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
