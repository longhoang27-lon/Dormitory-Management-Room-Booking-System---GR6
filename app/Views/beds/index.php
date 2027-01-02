<div class="page-head">
    <h1>Beds</h1>
    <a class="btn btn-primary" href="<?= url('/beds/create') ?>">+ Add bed</a>
</div>

<form method="get" action="<?= url('/beds') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by building, room number, bed number, or status">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Building</th>
        <th>Room</th>
        <th>Floor</th>
        <th>Gender</th>
        <th>Bed #</th>
        <th>Status</th>
        <th>Notes</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($beds)): ?>
        <tr><td colspan="8" class="muted">No beds found.</td></tr>
    <?php endif; ?>
    <?php foreach ($beds as $bd): ?>
        <tr>
            <td><?= e($bd['building_code']) ?></td>
            <td><?= e($bd['room_number']) ?></td>
            <td><?= (int) $bd['floor_number'] ?></td>
            <td><?= e($bd['gender_type']) ?></td>
            <td>Bed <?= (int) $bd['bed_number'] ?></td>
            <td><span class="badge"><?= e($bd['status']) ?></span></td>
            <td><?= $bd['notes'] !== null ? e($bd['notes']) : '-' ?></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/beds/edit?id=' . (int) $bd['bed_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/beds/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete bed #<?= (int) $bd['bed_id'] ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $bd['bed_id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>