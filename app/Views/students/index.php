<div class="page-head">
    <h1>Students</h1>
    <a class="btn btn-primary" href="<?= url('/students/create') ?>">+ Add student</a>
</div>

<form method="get" action="<?= url('/students') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by code or name">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Code</th><th>Full name</th><th>Gender</th><th>Email</th>
        <th>Faculty</th><th>Intake</th><th>Status</th><th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($students)): ?>
        <tr><td colspan="8" class="muted">No students found.</td></tr>
    <?php endif; ?>
    <?php foreach ($students as $s): ?>
        <tr>
            <td><?= e($s['student_code']) ?></td>
            <td><?= e($s['full_name']) ?></td>
            <td><?= e($s['gender']) ?></td>
            <td><?= e($s['email']) ?></td>
            <td><?= e($s['faculty_name']) ?></td>
            <td><?= e($s['intake_year']) ?></td>
            <td><span class="badge badge-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/students/edit?id=' . (int) $s['id']) ?>">Edit</a>
                <!-- Delete is a POST form, never a GET link -->
                <form method="post" action="<?= url('/students/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete student <?= e($s['student_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
