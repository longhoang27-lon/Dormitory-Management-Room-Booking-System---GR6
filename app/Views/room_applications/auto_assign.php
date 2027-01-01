<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<div class="page-head">
    <h1>Auto Room Allocation</h1>
    <div class="m3-actions">
        <a class="btn" href="<?= url('/room-applications') ?>">&larr; Back to applications</a>
        <a class="btn btn-primary" href="<?= url('/contracts') ?>">View contracts</a>
    </div>
</div>

<div class="card info-card">
    <h2>Allocation Rules (Phase 4)</h2>
    <p class="muted" style="margin: 0 0 8px;">
        Pending applications are processed automatically in strict order without exceeding room capacity:
    </p>
    <ol style="margin: 0; padding-left: 20px;">
        <li><strong>Priority ranking:</strong> Highest policy priority points (<code>priority_criteria.points</code>) first, then earliest submission time.</li>
        <li><strong>Gender rule:</strong> Male students are assigned only to <code>MALE</code> rooms; female students only to <code>FEMALE</code> rooms.</li>
        <li><strong>Study program grouping (<code>faculty_id</code>):</strong> Prefers the student's preferred room type, then groups roommates from the same faculty together (or starts a fresh empty room before mixing faculties).</li>
        <li><strong>Capacity guard:</strong> Never exceeds <code>room_types.capacity</code> and skips beds occupied by <code>active</code> or <code>under_review</code> contracts. When beds run out, remaining applications stay <code>pending</code> and are reported below.</li>
    </ol>
</div>

<div class="m3-stats">
    <div class="card stat">
        <span class="stat-value"><?= count($pending) ?></span>
        <span class="stat-label">Pending in queue</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= (int) ($bedSummary['MALE'] ?? 0) ?></span>
        <span class="stat-label">Available MALE beds</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= (int) ($bedSummary['FEMALE'] ?? 0) ?></span>
        <span class="stat-label">Available FEMALE beds</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= (int) (($bedSummary['MALE'] ?? 0) + ($bedSummary['FEMALE'] ?? 0)) ?></span>
        <span class="stat-label">Total allocatable beds</span>
    </div>
</div>

<?php if ($result !== null): ?>
    <?php
        $assignedCount   = count($result['assigned']);
        $unassignedCount = count($result['unassigned']);
    ?>
    <div class="alert <?= $assignedCount > 0 ? 'alert-success' : 'alert-error' ?>">
        Auto room allocation finished:
        <strong><?= $assignedCount ?></strong> assigned (contracts created),
        <strong><?= $unassignedCount ?></strong> unassigned out of
        <strong><?= (int) $result['total'] ?></strong> pending application(s).
    </div>

    <?php if (!empty($result['assigned'])): ?>
        <div class="card" style="margin-bottom: 16px;">
            <h2 style="margin-top: 0;">Assigned Applications (<?= $assignedCount ?>)</h2>
            <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Application</th>
                    <th>Student</th>
                    <th>Study Program</th>
                    <th>Priority</th>
                    <th>Assigned Bed</th>
                    <th>Match Rule</th>
                    <th>Monthly Fee</th>
                    <th>New Contract</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($result['assigned'] as $row): ?>
                    <tr>
                        <td><strong><?= e($row['application_code']) ?></strong></td>
                        <td>
                            <?= e($row['student_code'] . ' — ' . $row['student_name']) ?>
                            <span class="hint"><?= e(ucfirst($row['student_gender'])) ?></span>
                        </td>
                        <td><?= e($row['faculty_code'] . ' — ' . $row['faculty_name']) ?></td>
                        <td><span class="badge badge-info">+<?= (int) $row['priority_points'] ?> pts</span></td>
                        <td>
                            <?= e('Bldg ' . $row['building_code'] . ' - ' . $row['room_number'] . ' / Bed #' . (int) $row['bed_number']) ?>
                            <span class="hint"><?= e($row['room_type']) ?></span>
                        </td>
                        <td><?= e($row['match_reason']) ?></td>
                        <td><?= e(number_format((float) $row['monthly_fee'], 0, ',', '.')) ?> &#8363;</td>
                        <td>
                            <a href="<?= url('/contracts/edit?id=' . (int) $row['contract_id']) ?>">
                                <strong><?= e($row['contract_code']) ?></strong>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($result['unassigned'])): ?>
        <div class="card" style="margin-bottom: 16px;">
            <h2 style="margin-top: 0;">Unassigned Applications (<?= $unassignedCount ?>)</h2>
            <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Application</th>
                    <th>Student</th>
                    <th>Study Program</th>
                    <th>Priority</th>
                    <th>Reason</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($result['unassigned'] as $row): ?>
                    <tr>
                        <td><strong><?= e($row['application_code']) ?></strong></td>
                        <td>
                            <?= e($row['student_code'] . ' — ' . $row['student_name']) ?>
                            <span class="hint"><?= e(ucfirst($row['student_gender'])) ?></span>
                        </td>
                        <td><?= e($row['faculty_code'] . ' — ' . $row['faculty_name']) ?></td>
                        <td><span class="badge badge-info">+<?= (int) $row['priority_points'] ?> pts</span></td>
                        <td><span class="badge badge-suspended"><?= e($row['reason']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<form method="post" action="<?= url('/room-applications/auto-assign') ?>" class="card form-grid" style="margin-bottom: 16px;" data-validate novalidate>
    <?= csrf_field() ?>

    <div class="field field-full">
        <label for="period_id">Registration period scope</label>
        <select id="period_id" name="period_id"
                onchange="window.location.href='<?= e(url('/room-applications/auto-assign')) ?>?period_id=' + encodeURIComponent(this.value);">
            <option value="0" <?= $periodId === 0 ? 'selected' : '' ?>>All registration periods</option>
            <?php foreach ($periods as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= e($p['period_code'] . ' — ' . $p['period_name'] . ' [' . $p['status'] . ']') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('period_id') ?>
    </div>

    <div class="field">
        <label for="start_date">Contract start date *</label>
        <input id="start_date" name="start_date" type="date" value="<?= e($startDate) ?>" required>
        <?= $err('start_date') ?>
    </div>

    <div class="field">
        <label for="end_date">Contract end date *</label>
        <input id="end_date" name="end_date" type="date" value="<?= e($endDate) ?>" required>
        <?= $err('end_date') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/room-applications') ?>">Cancel</a>
        <button type="submit" class="btn btn-success"
                <?= empty($pending) ? 'disabled' : '' ?>
                onclick="return confirm('Run auto room allocation for <?= count($pending) ?> pending application(s)?');">
            Run Auto Room Allocation (<?= count($pending) ?> pending)
        </button>
    </div>
</form>

<div class="card">
    <h2 style="margin-top: 0;">Current Pending Queue (Priority Order)</h2>
    <div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Application</th>
            <th>Student</th>
            <th>Study Program</th>
            <th>Period</th>
            <th>Preferred Type</th>
            <th>Priority</th>
            <th>Applied At</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($pending)): ?>
            <tr><td colspan="8" class="muted">No pending applications in the selected scope.</td></tr>
        <?php endif; ?>
        <?php foreach ($pending as $idx => $p): ?>
            <tr>
                <td><?= (int) ($idx + 1) ?></td>
                <td><strong><?= e($p['application_code']) ?></strong></td>
                <td>
                    <?= e($p['student_code'] . ' — ' . $p['student_name']) ?>
                    <span class="hint"><?= e(ucfirst($p['student_gender'])) ?> / <?= e($p['student_status']) ?></span>
                </td>
                <td><?= e($p['faculty_code'] . ' — ' . $p['faculty_name']) ?></td>
                <td><?= e($p['period_code']) ?></td>
                <td><?= e($p['preferred_room_type_name'] ?? 'Any') ?></td>
                <td>
                    <?php if (!empty($p['criteria_name'])): ?>
                        <?= e($p['criteria_name']) ?>
                        <span class="badge badge-info">+<?= (int) $p['priority_points'] ?> pts</span>
                    <?php else: ?>
                        <span class="muted">0 pts</span>
                    <?php endif; ?>
                </td>
                <td><?= e($p['applied_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
