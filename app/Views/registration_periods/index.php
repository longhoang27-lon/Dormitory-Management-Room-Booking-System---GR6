<div class="page-head">
    <h1>Registration Periods</h1>
    <a class="btn btn-primary" href="<?= url('/registration-periods/create') ?>">+ Add period</a>
</div>

<form method="get" action="<?= url('/registration-periods') ?>" class="filter-bar" data-ajax-filter>
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by code, name, or academic year">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (RegistrationPeriod::STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($keyword !== '' || $status !== ''): ?>
        <a class="btn" href="<?= url('/registration-periods') ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Code</th>
        <th>Period Name</th>
        <th>Academic Year</th>
        <th>Semester</th>
        <th>Open At</th>
        <th>Close At</th>
        <th>Applications</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($periods)): ?>
        <tr><td colspan="9" class="muted">No registration periods found.</td></tr>
    <?php endif; ?>
    <?php foreach ($periods as $p): ?>
        <?php $badgeClass = $p['status'] === 'open' ? 'badge-active' : ''; ?>
        <tr>
            <td><strong><?= e($p['period_code']) ?></strong></td>
            <td><?= e($p['period_name']) ?></td>
            <td><?= e($p['academic_year']) ?></td>
            <td><?= e(ucfirst($p['semester'])) ?></td>
            <td><?= e($p['open_at']) ?></td>
            <td><?= e($p['close_at']) ?></td>
            <td>
                <a href="<?= url('/room-applications?period_id=' . (int) $p['id']) ?>">
                    <?= (int) $p['application_count'] ?>
                </a>
            </td>
            <td><span class="badge <?= e($badgeClass) ?>"><?= e($p['status']) ?></span></td>
            <td class="actions">
                <div class="m3-actions">
                    <a class="btn btn-small" href="<?= url('/registration-periods/edit?id=' . (int) $p['id']) ?>">Edit</a>
                    <form method="post" action="<?= url('/registration-periods/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete registration period <?= e($p['period_code']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
