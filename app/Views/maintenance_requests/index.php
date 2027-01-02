<div class="page-head">
    <h1>Maintenance requests</h1>
    <a class="btn btn-primary" href="<?= url('/maintenance-requests/create') ?>">+ Add request</a>
</div>

<form method="get" action="<?= url('/maintenance-requests') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by title, room, reporter, category, or status">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Room</th>
        <th>Category</th>
        <th>Title</th>
        <th>Priority</th>
        <th>Status</th>
        <th>Reporter</th>
        <th>Assignee</th>
        <th>Request date</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($requests)): ?>
        <tr><td colspan="10" class="muted">No maintenance requests found.</td></tr>
    <?php endif; ?>
    <?php foreach ($requests as $m): ?>
        <tr>
            <td>#<?= (int) $m['request_id'] ?></td>
            <td><?= e($m['building_code']) ?> - <?= e($m['room_number']) ?></td>
            <td><?= e($m['category']) ?></td>
            <td><?= e($m['title']) ?></td>
            <td><span class="badge"><?= e($m['priority']) ?></span></td>
            <td><span class="badge"><?= e($m['status']) ?></span></td>
            <td><?= e($m['reporter_username']) ?></td>
            <td><?= $m['assignee_username'] !== null ? e($m['assignee_username']) : '-' ?></td>
            <td><?= e(substr((string) $m['request_date'], 0, 16)) ?></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/maintenance-requests/edit?id=' . (int) $m['request_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/maintenance-requests/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete maintenance request #<?= (int) $m['request_id'] ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $m['request_id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>