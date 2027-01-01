<?php
$exportQuery = http_build_query(array_filter(['q' => $keyword, 'status' => $status], fn($v) => $v !== ''));
$exportUrl   = url('/contracts/export') . ($exportQuery !== '' ? '?' . $exportQuery : '');
?>
<div class="page-head">
    <h1>Contracts</h1>
    <div class="m3-actions">
        <a class="btn" href="<?= e($exportUrl) ?>" data-export-link="<?= e(url('/contracts/export')) ?>">Export Excel (CSV)</a>
        <a class="btn btn-primary" href="<?= url('/contracts/create') ?>">+ Add contract</a>
    </div>
</div>

<div class="m3-stats">
    <div class="card stat">
        <span class="stat-value"><?= (int) $summary['total_count'] ?></span>
        <span class="stat-label">Total contracts</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= (int) $summary['active_count'] ?></span>
        <span class="stat-label">Active</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= (int) $summary['under_review_count'] ?></span>
        <span class="stat-label">Under review</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= e(number_format((float) $summary['billable_monthly_total'], 0, ',', '.')) ?> &#8363;</span>
        <span class="stat-label">Billable monthly fee (active + under_review)</span>
    </div>
</div>

<form method="get" action="<?= url('/contracts') ?>" class="filter-bar" data-ajax-filter>
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by contract code, student code/name, or room">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (Contract::STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($keyword !== '' || $status !== ''): ?>
        <a class="btn" href="<?= url('/contracts') ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Contract Code</th>
        <th>Student</th>
        <th>Room / Bed</th>
        <th>Start Date</th>
        <th>End Date</th>
        <th>Monthly Fee</th>
        <th>Checks</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($contracts)): ?>
        <tr><td colspan="9" class="muted">No contracts found.</td></tr>
    <?php endif; ?>
    <?php foreach ($contracts as $c): ?>
        <?php
            $badgeMap = [
                'active'       => 'badge-active',
                'under_review' => 'badge-warning',
                'ended'        => '',
                'cancelled'    => 'badge-suspended',
            ];
            $badgeClass = $badgeMap[$c['status']] ?? '';
        ?>
        <tr>
            <td><strong><?= e($c['contract_code']) ?></strong></td>
            <td>
                <?= e($c['student_code'] . ' — ' . $c['student_name']) ?>
                <span class="hint"><?= e(ucfirst($c['student_gender'])) ?></span>
            </td>
            <td>
                <?= e('Bldg ' . $c['building_code'] . ' - ' . $c['room_number'] . ' / Bed #' . (int) $c['bed_number']) ?>
                <span class="hint"><?= e($c['room_type_name'] . ' (' . $c['gender_type'] . ')') ?></span>
            </td>
            <td><?= e($c['start_date']) ?></td>
            <td><?= e($c['end_date']) ?></td>
            <td><?= e(number_format((float) $c['monthly_fee'], 0, ',', '.')) ?> &#8363;</td>
            <td>
                <a href="<?= url('/check-records?contract_id=' . (int) $c['id']) ?>">
                    <?= (int) $c['check_count'] ?>
                </a>
            </td>
            <td><span class="badge <?= e($badgeClass) ?>"><?= e($c['status']) ?></span></td>
            <td class="actions">
                <div class="m3-actions">
                    <a class="btn btn-small" href="<?= url('/contracts/print?id=' . (int) $c['id']) ?>">Print / PDF</a>
                    <a class="btn btn-small" href="<?= url('/contracts/edit?id=' . (int) $c['id']) ?>">Edit</a>
                    <form method="post" action="<?= url('/contracts/delete') ?>" class="inline"
                          onsubmit="return confirm('Delete contract <?= e($c['contract_code']) ?>? All linked check records will also be removed.');">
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
