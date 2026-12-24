<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="period_code">Period code *</label>
        <input id="period_code" name="period_code" value="<?= old($data, 'period_code') ?>"
               required maxlength="20" pattern="[A-Za-z0-9_-]{2,20}"
               placeholder="e.g. 2026-S2-R2"
               data-message="Period code must be 2-20 characters (letters, numbers, - or _).">
        <?= $err('period_code') ?>
    </div>

    <div class="field">
        <label for="period_name">Period name *</label>
        <input id="period_name" name="period_name" value="<?= old($data, 'period_name') ?>"
               required maxlength="100" placeholder="e.g. Round 2 - Semester 2">
        <?= $err('period_name') ?>
    </div>

    <div class="field">
        <label for="academic_year">Academic year *</label>
        <input id="academic_year" name="academic_year" value="<?= old($data, 'academic_year', date('Y') . '-' . (date('Y') + 1)) ?>"
               required maxlength="9" pattern="\d{4}-\d{4}"
               placeholder="YYYY-YYYY"
               data-message="Academic year must use format YYYY-YYYY (e.g. 2026-2027).">
        <?= $err('academic_year') ?>
    </div>

    <div class="field">
        <label for="semester">Semester *</label>
        <select id="semester" name="semester" required>
            <option value="">-- choose --</option>
            <?php foreach (RegistrationPeriod::SEMESTERS as $sem): ?>
                <option value="<?= e($sem) ?>" <?= ($data['semester'] ?? '') === $sem ? 'selected' : '' ?>>
                    <?= e($sem === 'summer' ? 'Summer' : 'Semester ' . $sem) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('semester') ?>
    </div>

    <div class="field">
        <label for="open_at">Open date &amp; time *</label>
        <input id="open_at" name="open_at" type="datetime-local"
               value="<?= e(RegistrationPeriod::toInputDateTime($data['open_at'] ?? '')) ?>" required>
        <?= $err('open_at') ?>
    </div>

    <div class="field">
        <label for="close_at">Close date &amp; time *</label>
        <input id="close_at" name="close_at" type="datetime-local"
               value="<?= e(RegistrationPeriod::toInputDateTime($data['close_at'] ?? '')) ?>" required>
        <?= $err('close_at') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (RegistrationPeriod::STATUSES as $st): ?>
                <option value="<?= e($st) ?>" <?= ($data['status'] ?? 'closed') === $st ? 'selected' : '' ?>>
                    <?= e(ucfirst($st)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/registration-periods') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
