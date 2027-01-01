<div class="page-head">
    <h1>Room Applications</h1>
    <div class="m3-actions">
        <a class="btn btn-success" href="<?= url('/room-applications/auto-assign' . ($periodId > 0 ? '?period_id=' . (int) $periodId : '')) ?>">Auto-Assign Rooms</a>
        <a class="btn btn-primary" href="<?= url('/room-applications/create') ?>">+ Add application</a>
    </div>
</div>

<form method="get" action="<?= url('/room-applications') ?>" class="filter-bar" data-ajax-filter>
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by application code, student code, or name">
    <select name="period_id">
        <option value="0">All periods</option>
        <?php foreach ($periods as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                <?= e($p['period_code'] . ' — ' . $p['period_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (RoomApplication::STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($keyword !== '' || $status !== '' || $periodId > 0): ?>
        <a class="btn" href="<?= url('/room-applications') ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Code</th>
        <th>Student</th>
        <th>Period</th>
        <th>Preferred Type</th>
        <th>Priority Criterion</th>
        <th>Proof Doc</th>
        <th>Applied At</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($applications)): ?>
        <tr><td colspan="9" class="muted">No room applications found.</td></tr>
    <?php endif; ?>
    <?php foreach ($applications as $a): ?>
        <?php
            $badgeMap = [
                'pending'   => 'badge-warning',
                'approved'  => 'badge-active',
                'rejected'  => 'badge-suspended',
                'cancelled' => '',
            ];
            $badgeClass = $badgeMap[$a['status']] ?? '';
        ?>
        <tr>
            <td><strong><?= e($a['application_code']) ?></strong></td>
            <td>
                <?= e($a['student_code'] . ' — ' . $a['student_name']) ?>
                <span class="hint"><?= e(ucfirst($a['student_gender'])) ?> / <?= e($a['faculty_code']) ?> / <?= e($a['student_status']) ?></span>
            </td>
            <td><?= e($a['period_code']) ?></td>
            <td><?= e($a['preferred_room_type_name'] ?? 'Any') ?></td>
            <td>
                <?php if (!empty($a['criteria_name'])): ?>
                    <?= e($a['criteria_name']) ?>
                    <span class="badge badge-info">+<?= (int) $a['priority_points'] ?> pts</span>
                <?php else: ?>
                    <span class="muted">None (0 pts)</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($a['proof_file_name'])): ?>
                    <?= e($a['proof_file_name']) ?>
                    <span class="hint"><?= e($a['proof_status']) ?></span>
                <?php else: ?>
                    <span class="muted">-</span>
                <?php endif; ?>
            </td>
            <td><?= e($a['applied_at']) ?></td>
            <td><span class="badge <?= e($badgeClass) ?>"><?= e($a['status']) ?></span></td>
            <td class="actions">
                <div class="m3-actions">
                    <?php if ($a['status'] === 'pending'): ?>
                        <a class="btn btn-small btn-success" href="<?= url('/room-applications/approve?id=' . (int) $a['id']) ?>">
                            Approve &amp; Assign Bed
                        </a>
                        <form method="post" action="<?= url('/room-applications/reject') ?>" class="inline"
                              onsubmit="return confirm('Reject application <?= e($a['application_code']) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-small btn-warning">Reject</button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-small" href="<?= url('/room-applications/edit?id=' . (int) $a['id']) ?>">Edit</a>
                    <form method="post" action="<?= url('/room-applications/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete application <?= e($a['application_code']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
