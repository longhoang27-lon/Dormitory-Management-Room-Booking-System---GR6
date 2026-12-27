<?php
// Faculties list with the number of students in each one.
// Danh sách khoa kèm số sinh viên của mỗi khoa.
?>
<div class="page-head">
    <h1>Faculties</h1>
    <a class="btn btn-primary" href="<?= url('/faculties/create') ?>">+ Add faculty</a>
</div>

<form method="get" action="<?= url('/faculties') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by code or name">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr><th>Code</th><th>Name</th><th>Students</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if (empty($faculties)): ?>
        <tr><td colspan="5" class="muted">No faculties found.</td></tr>
    <?php endif; ?>
    <?php foreach ($faculties as $f): ?>
        <tr>
            <td><?= e($f['faculty_code']) ?></td>
            <td><?= e($f['faculty_name']) ?></td>
            <td><?= (int) $f['student_count'] ?></td>
            <td><?= e($f['created_at']) ?></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/faculties/edit?id=' . (int) $f['id']) ?>">Edit</a>
                <!-- Delete is a POST form, never a GET link / Xoá bằng form POST, không dùng link GET -->
                <form method="post" action="<?= url('/faculties/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete faculty <?= e($f['faculty_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
