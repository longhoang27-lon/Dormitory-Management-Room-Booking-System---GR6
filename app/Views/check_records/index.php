<div class="page-head">
    <h1>Check-in / Check-out Records</h1>
    <?php $createQuery = $contractId > 0 ? '?contract_id=' . (int) $contractId : ''; ?>
    <a class="btn btn-primary" href="<?= url('/check-records/create' . $createQuery) ?>">+ Add check record</a>
</div>

<form method="get" action="<?= url('/check-records') ?>" class="filter-bar" data-ajax-filter>
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by contract code, student, room, or note">
    <select name="contract_id">
        <option value="0">All contracts</option>
        <?php foreach ($contracts as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $contractId === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['contract_code'] . ' — ' . $c['student_code'] . ' ' . $c['student_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="record_type">
        <option value="">All types</option>
        <?php foreach (CheckRecord::RECORD_TYPES as $rt): ?>
            <option value="<?= e($rt) ?>" <?= $recordType === $rt ? 'selected' : '' ?>>
                <?= e($rt === 'check_in' ? 'Check-in' : 'Check-out') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($keyword !== '' || $recordType !== '' || $contractId > 0): ?>
        <a class="btn" href="<?= url('/check-records') ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Contract</th>
        <th>Student</th>
        <th>Room / Bed</th>
        <th>Record Type</th>
        <th>Record Date</th>
        <th>Note</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($records)): ?>
        <tr><td colspan="7" class="muted">No check records found.</td></tr>
    <?php endif; ?>
    <?php foreach ($records as $r): ?>
        <?php $badgeClass = $r['record_type'] === 'check_in' ? 'badge-active' : 'badge-warning'; ?>
        <tr>
            <td>
                <strong><?= e($r['contract_code']) ?></strong>
                <span class="hint"><?= e($r['contract_status']) ?></span>
            </td>
            <td><?= e($r['student_code'] . ' — ' . $r['student_name']) ?></td>
            <td><?= e('Bldg ' . $r['building_code'] . ' - ' . $r['room_number'] . ' / Bed #' . (int) $r['bed_number']) ?></td>
            <td>
                <span class="badge <?= e($badgeClass) ?>">
                    <?= e($r['record_type'] === 'check_in' ? 'check_in' : 'check_out') ?>
                </span>
            </td>
            <td><?= e($r['record_date']) ?></td>
            <td><?= e($r['note'] ?? '-') ?></td>
            <td class="actions">
                <div class="m3-actions">
                    <a class="btn btn-small" href="<?= url('/check-records/edit?id=' . (int) $r['id']) ?>">Edit</a>
                    <form method="post" action="<?= url('/check-records/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete this <?= e($r['record_type']) ?> record for <?= e($r['contract_code']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
