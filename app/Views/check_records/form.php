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

    <div class="field field-full">
        <label for="contract_id">Contract *</label>
        <select id="contract_id" name="contract_id" required>
            <option value="">-- choose contract --</option>
            <?php foreach ($contracts as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                        <?= (int) ($data['contract_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['contract_code'] . ' — ' . $c['student_code'] . ' ' . $c['student_name'] . ' (Room ' . $c['room_number'] . ' / Bed #' . (int) $c['bed_number'] . ', ' . $c['status'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('contract_id') ?>
    </div>

    <div class="field">
        <label for="record_type">Record type *</label>
        <select id="record_type" name="record_type" required>
            <option value="">-- choose --</option>
            <?php foreach (CheckRecord::RECORD_TYPES as $rt): ?>
                <option value="<?= e($rt) ?>" <?= ($data['record_type'] ?? '') === $rt ? 'selected' : '' ?>>
                    <?= e($rt === 'check_in' ? 'Check-in (check_in)' : 'Check-out (check_out)') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('record_type') ?>
    </div>

    <div class="field">
        <label for="record_date">Record date &amp; time *</label>
        <input id="record_date" name="record_date" type="datetime-local"
               value="<?= e(RegistrationPeriod::toInputDateTime($data['record_date'] ?? date('Y-m-d H:i:s'))) ?>" required>
        <?= $err('record_date') ?>
    </div>

    <div class="field field-full">
        <label for="note">Note</label>
        <textarea id="note" name="note" rows="3" maxlength="1000"
                  placeholder="Optional check-in / check-out remarks (key handover, room condition, late arrival...)"><?= old($data, 'note') ?></textarea>
        <?= $err('note') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/check-records') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
