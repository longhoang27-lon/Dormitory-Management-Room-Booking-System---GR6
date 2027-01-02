<div class="page-head">
    <h1>Room types</h1>
    <a class="btn btn-primary" href="<?= url('/room-types/create') ?>">+ Add room type</a>
</div>

<form method="get" action="<?= url('/room-types') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by type name, capacity, or description">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Type name</th>
        <th>Capacity (beds)</th>
        <th>Monthly fee (VND)</th>
        <th>Description</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($roomTypes)): ?>
        <tr><td colspan="6" class="muted">No room types found.</td></tr>
    <?php endif; ?>
    <?php foreach ($roomTypes as $rt): ?>
        <tr>
            <td><?= e($rt['type_name']) ?></td>
            <td><?= (int) $rt['capacity'] ?></td>
            <td><?= e(number_format((float) $rt['monthly_fee'], 0, '.', ',')) ?></td>
            <td><?= $rt['description'] !== null ? e($rt['description']) : '-' ?></td>
            <td>
                <?php $active = (int) $rt['is_active'] === 1; ?>
                <span class="badge <?= $active ? 'badge-active' : 'badge-suspended' ?>">
                    <?= $active ? 'Active' : 'Inactive' ?>
                </span>
            </td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/room-types/edit?id=' . (int) $rt['room_type_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/room-types/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete room type <?= e($rt['type_name']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $rt['room_type_id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>