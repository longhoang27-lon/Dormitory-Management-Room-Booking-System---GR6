<h1>My profile</h1>
<?php if ($student === null): ?>
    <p class="muted">Your account is not linked to a student profile yet. Please contact the dormitory office.</p>
<?php else: ?>
    <div class="card">
        <dl class="details">
            <dt>Student code</dt><dd><?= e($student['student_code']) ?></dd>
            <dt>Full name</dt><dd><?= e($student['full_name']) ?></dd>
            <dt>Gender</dt><dd><?= e(ucfirst($student['gender'])) ?></dd>
            <dt>Date of birth</dt><dd><?= e($student['date_of_birth']) ?></dd>
            <dt>Email</dt><dd><?= e($student['email']) ?></dd>
            <dt>Phone</dt><dd><?= e($student['phone'] ?? '-') ?></dd>
            <dt>Faculty</dt><dd><?= e($student['faculty_name']) ?></dd>
            <dt>Status</dt><dd><?= e($student['status']) ?></dd>
        </dl>
    </div>
<?php endif; ?>

<?php if ($student !== null): ?>
    <?php
    // Points that count = records still "recorded" (appealed / cancelled do not count yet)
    $points = array_sum(array_map(fn($v) => $v['status'] === 'recorded' ? (int) $v['points'] : 0, $violations));
    ?>
    <h2>My room</h2>
    <?php if ($contract === null): ?>
        <p class="muted">You have no active contract.</p>
    <?php else: ?>
        <div class="card">
            <dl class="details">
                <dt>Contract</dt><dd><?= e($contract['contract_code']) ?> (<?= e($contract['status']) ?>)</dd>
                <dt>Room</dt><dd><?= e($contract['building_name'] . ' - room ' . $contract['room_number'] . ', bed ' . $contract['bed_number']) ?></dd>
                <dt>Period</dt><dd><?= e($contract['start_date'] . ' to ' . $contract['end_date']) ?></dd>
                <dt>Monthly fee</dt><dd><?= number_format((float) $contract['monthly_fee']) ?> VND</dd>
            </dl>
        </div>
    <?php endif; ?>

    <h2>My invoices</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Invoice</th><th>Month</th><th>Total (VND)</th><th>Paid (VND)</th><th>Due date</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($invoices)): ?>
            <tr><td colspan="6" class="muted">No invoices yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td><?= e($i['invoice_code']) ?></td>
                <td><?= e(substr($i['billing_month'], 0, 7)) ?></td>
                <td><?= number_format((float) $i['total_amount']) ?></td>
                <td><?= number_format((float) $i['paid']) ?></td>
                <td><?= e($i['due_date']) ?></td>
                <td><span class="badge"><?= e($i['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2>My violations: <?= $points ?> / <?= (int) VIOLATION_THRESHOLD ?> points</h2>
    <?php if ($points >= VIOLATION_THRESHOLD): ?>
        <div class="alert alert-error">You have reached the limit of <?= (int) VIOLATION_THRESHOLD ?> points. Your contract may be reviewed for termination.</div>
    <?php endif; ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Violation</th><th>Points</th><th>Status</th><th>Description</th></tr></thead>
        <tbody>
        <?php if (empty($violations)): ?>
            <tr><td colspan="5" class="muted">No violations.</td></tr>
        <?php endif; ?>
        <?php foreach ($violations as $v): ?>
            <tr>
                <td><?= e(substr($v['violation_date'], 0, 10)) ?></td>
                <td><?= e($v['violation_name']) ?></td>
                <td><?= (int) $v['points'] ?></td>
                <td><?= e($v['status']) ?></td>
                <td><?= e($v['description'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2>My room applications</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Application</th><th>Period</th><th>Applied at</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($applications)): ?>
            <tr><td colspan="4" class="muted">No applications.</td></tr>
        <?php endif; ?>
        <?php foreach ($applications as $a): ?>
            <tr>
                <td><?= e($a['application_code']) ?></td>
                <td><?= e($a['period_name']) ?></td>
                <td><?= e($a['applied_at']) ?></td>
                <td><span class="badge badge-<?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
