<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<div class="page-head">
    <h1>Approve Application &amp; Assign Available Bed</h1>
    <a class="btn" href="<?= url('/room-applications') ?>">&larr; Back to applications</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card info-card">
    <h2>Application Summary: <?= e($app['application_code']) ?></h2>
    <dl class="details">
        <dt>Student</dt>
        <dd><?= e($app['student_code'] . ' — ' . $app['student_name']) ?> (<?= e(ucfirst($app['student_gender'])) ?>, status: <?= e($app['student_status']) ?>)</dd>
        <dt>Period</dt>
        <dd><?= e($app['period_code'] . ' — ' . $app['period_name'] . ' (' . $app['academic_year'] . ')') ?></dd>
        <dt>Preferred Type</dt>
        <dd><?= e($app['preferred_room_type_name'] ?? 'Any') ?></dd>
        <dt>Priority</dt>
        <dd>
            <?php if (!empty($app['criteria_name'])): ?>
                <?= e($app['criteria_name']) ?> (+<?= (int) $app['priority_points'] ?> pts)
            <?php else: ?>
                None (0 pts)
            <?php endif; ?>
        </dd>
        <dt>Proof Document</dt>
        <dd><?= !empty($app['proof_file_name']) ? e($app['proof_file_name'] . ' [' . $app['proof_status'] . ']') : 'None' ?></dd>
        <dt>Note</dt>
        <dd><?= e($app['note'] ?? '-') ?></dd>
    </dl>
</div>

<?php if (empty($availableBeds)): ?>
    <div class="alert alert-error">
        No available beds currently match this student's gender (<?= e(strtoupper($app['student_gender'])) ?>).
        Free up a bed or add rooms/beds before approving this application.
    </div>
<?php else: ?>
    <form method="post" action="<?= url('/room-applications/approve') ?>" class="card form-grid" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $app['id'] ?>">

        <div class="field">
            <label for="contract_code">New contract code *</label>
            <input id="contract_code" name="contract_code" value="<?= old($data, 'contract_code') ?>"
                   required maxlength="50" pattern="[A-Za-z0-9_-]{3,50}"
                   placeholder="e.g. HD-2026-0003"
                   data-message="Contract code must be 3-50 characters (letters, numbers, - or _).">
            <?= $err('contract_code') ?>
        </div>

        <div class="field">
            <label for="bed_id">Assign available bed (<?= e(strtoupper($app['student_gender'])) ?> rooms only) *</label>
            <select id="bed_id" name="bed_id" required>
                <option value="">-- choose an available bed --</option>
                <?php foreach ($availableBeds as $b): ?>
                    <?php
                        $isPreferred = $app['preferred_room_type_id'] !== null
                            && (int) $app['preferred_room_type_id'] === (int) $b['room_type_id'];
                        $label = sprintf(
                            'Building %s - Room %s (Bed #%d) | %s - %s VND/mo%s',
                            $b['building_code'],
                            $b['room_number'],
                            (int) $b['bed_number'],
                            $b['type_name'],
                            number_format((float) $b['monthly_fee'], 0, ',', '.'),
                            $isPreferred ? ' ★ Preferred' : ''
                        );
                    ?>
                    <option value="<?= (int) $b['bed_id'] ?>"
                            data-fee="<?= e($b['monthly_fee']) ?>"
                            <?= (int) ($data['bed_id'] ?? 0) === (int) $b['bed_id'] ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="hint">Only beds marked AVAILABLE and not occupied by any active or under_review contract are shown.</span>
            <?= $err('bed_id') ?>
        </div>

        <div class="field">
            <label for="start_date">Contract start date *</label>
            <input id="start_date" name="start_date" type="date" value="<?= old($data, 'start_date') ?>" required>
            <?= $err('start_date') ?>
        </div>

        <div class="field">
            <label for="end_date">Contract end date *</label>
            <input id="end_date" name="end_date" type="date" value="<?= old($data, 'end_date') ?>" required>
            <?= $err('end_date') ?>
        </div>

        <div class="field">
            <label for="monthly_fee">Monthly fee snapshot (VND) *</label>
            <input id="monthly_fee" name="monthly_fee" type="number" min="0.01" step="0.01"
                   value="<?= old($data, 'monthly_fee') ?>" required>
            <span class="hint">Copied from room type at signing time (used directly by Billing / Invoices).</span>
            <?= $err('monthly_fee') ?>
        </div>

        <div class="field">
            <label for="status">Initial contract status *</label>
            <select id="status" name="status" required>
                <?php foreach (Contract::OCCUPYING_STATUSES as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($data['status'] ?? 'active') === $st ? 'selected' : '' ?>>
                        <?= e($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('status') ?>
        </div>

        <div class="form-actions">
            <a class="btn" href="<?= url('/room-applications') ?>">Cancel</a>
            <button type="submit" class="btn btn-success">Approve &amp; Create Contract</button>
        </div>
    </form>

    <script>
    (function () {
        var bedSel = document.getElementById('bed_id');
        var feeInput = document.getElementById('monthly_fee');
        if (!bedSel || !feeInput) return;

        bedSel.addEventListener('change', function () {
            var opt = bedSel.options[bedSel.selectedIndex];
            if (opt && opt.dataset.fee) {
                feeInput.value = opt.dataset.fee;
            }
        });
    })();
    </script>
<?php endif; ?>
