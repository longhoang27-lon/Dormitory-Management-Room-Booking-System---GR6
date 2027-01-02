<div class="page-head">
    <h1>Buildings</h1>
    <a class="btn btn-primary" href="<?= url('/buildings/create') ?>">+ Add building</a>
</div>

<form method="get" action="<?= url('/buildings') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by code, name, address, or status">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Code</th>
        <th>Building name</th>
        <th>Address</th>
        <th>Description</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($buildings)): ?>
        <tr><td colspan="6" class="muted">No buildings found.</td></tr>
    <?php endif; ?>
    <?php foreach ($buildings as $b): ?>
        <tr>
            <td><?= e($b['building_code']) ?></td>
            <td><?= e($b['building_name']) ?></td>
            <td><?= $b['address'] !== null ? e($b['address']) : '-' ?></td>
            <td><?= $b['description'] !== null ? e($b['description']) : '-' ?></td>
            <td>
                <span class="badge <?= $b['status'] === 'ACTIVE' ? 'badge-active' : 'badge-suspended' ?>">
                    <?= e($b['status']) ?>
                </span>
            </td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/buildings/edit?id=' . (int) $b['building_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/buildings/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete building <?= e($b['building_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $b['building_id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>