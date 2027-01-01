<div class="page-head">
    <h1>Priority Criteria</h1>
    <a class="btn btn-primary" href="<?= url('/priority-criteria/create') ?>">+ Add criterion</a>
</div>

<form method="get" action="<?= url('/priority-criteria') ?>" class="filter-bar" data-ajax-filter>
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by code, name, or description">
    <select name="is_active">
        <option value="">All statuses</option>
        <option value="1" <?= $activeFilter === '1' ? 'selected' : '' ?>>Active</option>
        <option value="0" <?= $activeFilter === '0' ? 'selected' : '' ?>>Inactive</option>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($keyword !== '' || $activeFilter !== ''): ?>
        <a class="btn" href="<?= url('/priority-criteria') ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Code</th>
        <th>Criteria Name</th>
        <th>Points</th>
        <th>Description</th>
        <th>Used In Apps</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($criteriaList)): ?>
        <tr><td colspan="7" class="muted">No priority criteria found.</td></tr>
    <?php endif; ?>
    <?php foreach ($criteriaList as $c): ?>
        <tr>
            <td><strong><?= e($c['criteria_code']) ?></strong></td>
            <td><?= e($c['criteria_name']) ?></td>
            <td><span class="badge badge-info">+<?= (int) $c['points'] ?> pts</span></td>
            <td><?= e($c['description'] ?? '-') ?></td>
            <td><?= (int) $c['application_count'] ?></td>
            <td>
                <?php if ((int) $c['is_active'] === 1): ?>
                    <span class="badge badge-active">Active</span>
                <?php else: ?>
                    <span class="badge badge-suspended">Inactive</span>
                <?php endif; ?>
            </td>
            <td class="actions">
                <div class="m3-actions">
                    <a class="btn btn-small" href="<?= url('/priority-criteria/edit?id=' . (int) $c['id']) ?>">Edit</a>
                    <form method="post" action="<?= url('/priority-criteria/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete priority criterion <?= e($c['criteria_code']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
