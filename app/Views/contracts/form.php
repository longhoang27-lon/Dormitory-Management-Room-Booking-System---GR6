<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
$isEdit = !empty($data['id']);
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="contract_code">Contract code *</label>
        <input id="contract_code" name="contract_code" value="<?= old($data, 'contract_code') ?>"
               required maxlength="50" pattern="[A-Za-z0-9_-]{3,50}"
               placeholder="e.g. HD-2026-0003"
               data-message="Contract code must be 3-50 characters (letters, numbers, - or _).">
        <?= $err('contract_code') ?>
    </div>

    <div class="field">
        <label for="student_id">Student *</label>
        <select id="student_id" name="student_id" required>
            <option value="">-- choose student --</option>
            <?php foreach ($students as $s): ?>
                <option value="<?= (int) $s['id'] ?>"
                        <?= (int) ($data['student_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>>
                    <?= e($s['student_code'] . ' — ' . $s['full_name'] . ' (' . ucfirst($s['gender']) . ', ' . $s['status'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('student_id') ?>
    </div>

    <div class="field field-full">
        <label for="bed_id">Bed *</label>
        <select id="bed_id" name="bed_id" required>
            <option value="">-- choose bed --</option>
            <?php foreach ($beds as $b): ?>
                <?php
                    $isCurrent = $isEdit && (int) ($data['bed_id'] ?? 0) === (int) $b['bed_id'];
                    $occupiedByOther = (int) $b['active_contract_count'] > 0;
                    $stateTag = $occupiedByOther
                        ? 'OCCUPIED BY CONTRACT'
                        : ($isCurrent ? 'CURRENT BED' : $b['bed_status']);
                    $label = sprintf(
                        'Building %s - Room %s (%s) - Bed #%d | %s - %s VND/mo [%s]',
                        $b['building_code'],
                        $b['room_number'],
                        $b['gender_type'],
                        (int) $b['bed_number'],
                        $b['type_name'],
                        number_format((float) $b['monthly_fee'], 0, ',', '.'),
                        $stateTag
                    );
                ?>
                <option value="<?= (int) $b['bed_id'] ?>"
                        data-fee="<?= e($b['monthly_fee']) ?>"
                        <?= (int) ($data['bed_id'] ?? 0) === (int) $b['bed_id'] ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Active/under_review contracts require an AVAILABLE bed in a room matching the student's gender.</span>
        <?= $err('bed_id') ?>
    </div>

    <div class="field">
        <label for="start_date">Start date *</label>
        <input id="start_date" name="start_date" type="date" value="<?= old($data, 'start_date') ?>" required>
        <?= $err('start_date') ?>
    </div>

    <div class="field">
        <label for="end_date">End date *</label>
        <input id="end_date" name="end_date" type="date" value="<?= old($data, 'end_date') ?>" required>
        <?= $err('end_date') ?>
    </div>

    <div class="field">
        <label for="monthly_fee">Monthly fee (VND) *</label>
        <input id="monthly_fee" name="monthly_fee" type="number" min="0.01" step="0.01"
               value="<?= old($data, 'monthly_fee') ?>" required>
        <span class="hint">Stored as contract snapshot for monthly billing.</span>
        <?= $err('monthly_fee') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (Contract::STATUSES as $st): ?>
                <option value="<?= e($st) ?>" <?= ($data['status'] ?? 'active') === $st ? 'selected' : '' ?>>
                    <?= e($st) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/contracts') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>

<script>
(function () {
    var bedSel = document.getElementById('bed_id');
    var feeInput = document.getElementById('monthly_fee');
    var isEdit = <?= $isEdit ? 'true' : 'false' ?>;
    if (!bedSel || !feeInput) return;

    bedSel.addEventListener('change', function () {
        var opt = bedSel.options[bedSel.selectedIndex];
        if (opt && opt.dataset.fee && (!isEdit || feeInput.value.trim() === '')) {
            feeInput.value = opt.dataset.fee;
        }
    });
})();
</script>
