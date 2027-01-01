<div class="page-head no-print">
    <h1>Printable Contract: <?= e($contract['contract_code']) ?></h1>
    <div class="m3-actions">
        <a class="btn" href="<?= url('/contracts') ?>">&larr; Back to contracts</a>
        <button type="button" class="btn btn-primary" onclick="window.print();">Print / Save PDF</button>
    </div>
</div>

<div class="card print-sheet">
    <div class="print-header">
        <h2>DORMITORY ACCOMMODATION CONTRACT</h2>
        <p class="muted">Dormitory Management System &mdash; Group 6 (INS3064)</p>
        <p>
            Contract Code: <strong><?= e($contract['contract_code']) ?></strong>
            &nbsp;|&nbsp;
            Status: <strong><?= e(strtoupper($contract['status'])) ?></strong>
        </p>
    </div>

    <h3>1. Student Information</h3>
    <dl class="details">
        <dt>Student Code</dt><dd><?= e($contract['student_code']) ?></dd>
        <dt>Full Name</dt><dd><?= e($contract['student_name']) ?></dd>
        <dt>Gender</dt><dd><?= e(ucfirst($contract['student_gender'])) ?></dd>
        <dt>Date of Birth</dt><dd><?= e($contract['date_of_birth']) ?></dd>
        <dt>Faculty</dt><dd><?= e($contract['faculty_code'] . ' — ' . $contract['faculty_name']) ?> (Intake <?= (int) $contract['intake_year'] ?>)</dd>
        <dt>Email / Phone</dt><dd><?= e($contract['student_email']) ?> / <?= e($contract['student_phone'] ?? '-') ?></dd>
    </dl>

    <h3>2. Assigned Accommodation</h3>
    <dl class="details">
        <dt>Building</dt><dd><?= e($contract['building_code'] . ' — ' . $contract['building_name']) ?><?= !empty($contract['building_address']) ? ' (' . e($contract['building_address']) . ')' : '' ?></dd>
        <dt>Room &amp; Bed</dt><dd>Room <?= e($contract['room_number']) ?> (Floor <?= (int) $contract['floor_number'] ?>, <?= e($contract['gender_type']) ?>) &mdash; Bed #<?= (int) $contract['bed_number'] ?></dd>
        <dt>Room Type</dt><dd><?= e($contract['room_type_name']) ?> (Capacity: <?= (int) $contract['capacity'] ?> beds)</dd>
    </dl>

    <h3>3. Contract Terms &amp; Fee</h3>
    <dl class="details">
        <dt>Start Date</dt><dd><?= e($contract['start_date']) ?></dd>
        <dt>End Date</dt><dd><?= e($contract['end_date']) ?></dd>
        <dt>Monthly Fee</dt><dd><strong><?= e(number_format((float) $contract['monthly_fee'], 0, ',', '.')) ?> VND / month</strong> (snapshot locked at signing)</dd>
        <dt>Created At</dt><dd><?= e($contract['created_at']) ?></dd>
    </dl>

    <h3>4. Check-in / Check-out History</h3>
    <?php if (empty($checkRecords)): ?>
        <p class="muted">No check-in or check-out records yet.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Type</th>
                <th>Date &amp; Time</th>
                <th>Note</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($checkRecords as $cr): ?>
                <tr>
                    <td><?= e($cr['record_type']) ?></td>
                    <td><?= e($cr['record_date']) ?></td>
                    <td><?= e($cr['note'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="print-signatures">
        <div>
            <strong>Dormitory Management Office</strong>
            <p class="muted">(Signature &amp; Stamp)</p>
        </div>
        <div>
            <strong>Student</strong>
            <p class="muted"><?= e($contract['student_name']) ?></p>
        </div>
    </div>
</div>
