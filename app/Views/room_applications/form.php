<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';

$existingStatus = $existingStatus ?? null;
$statusOptions = RoomApplication::MANUAL_STATUSES;
if ($existingStatus !== null && in_array($existingStatus, RoomApplication::WORKFLOW_STATUSES, true)) {
    // Allow keeping an existing approved/rejected status while editing other fields
    array_unshift($statusOptions, $existingStatus);
}
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="application_code">Application code *</label>
        <input id="application_code" name="application_code" value="<?= old($data, 'application_code') ?>"
               required maxlength="20" pattern="[A-Za-z0-9_-]{3,20}"
               placeholder="e.g. APP-0005"
               data-message="Application code must be 3-20 characters (letters, numbers, - or _).">
        <?= $err('application_code') ?>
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

    <div class="field">
        <label for="period_id">Registration period *</label>
        <select id="period_id" name="period_id" required>
            <option value="">-- choose period --</option>
            <?php foreach ($periods as $p): ?>
                <option value="<?= (int) $p['id'] ?>"
                        <?= (int) ($data['period_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= e($p['period_code'] . ' — ' . $p['period_name'] . ' [' . $p['status'] . ']') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('period_id') ?>
    </div>

    <div class="field">
        <label for="preferred_room_type_id">Preferred room type</label>
        <select id="preferred_room_type_id" name="preferred_room_type_id">
            <option value="">-- any room type --</option>
            <?php foreach ($roomTypes as $rt): ?>
                <option value="<?= (int) $rt['room_type_id'] ?>"
                        <?= (int) ($data['preferred_room_type_id'] ?? 0) === (int) $rt['room_type_id'] ? 'selected' : '' ?>>
                    <?= e($rt['type_name'] . ' (' . number_format((float) $rt['monthly_fee'], 0, ',', '.') . ' VND/mo)') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('preferred_room_type_id') ?>
    </div>

    <div class="field">
        <label for="priority_criteria_id">Priority criterion (max 1)</label>
        <select id="priority_criteria_id" name="priority_criteria_id">
            <option value="">-- none (0 points) --</option>
            <?php foreach ($criteriaList as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                        <?= (int) ($data['priority_criteria_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['criteria_code'] . ' — ' . $c['criteria_name'] . ' (+' . (int) $c['points'] . ' pts)') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('priority_criteria_id') ?>
    </div>

    <div class="field">
        <label for="proof_document_id">Proof document (optional)</label>
        <select id="proof_document_id" name="proof_document_id">
            <option value="">-- none --</option>
            <?php foreach ($documents as $doc): ?>
                <option value="<?= (int) $doc['id'] ?>"
                        data-student="<?= (int) $doc['student_id'] ?>"
                        <?= (int) ($data['proof_document_id'] ?? 0) === (int) $doc['id'] ? 'selected' : '' ?>>
                    <?= e($doc['student_code'] . ' | ' . $doc['document_type'] . ' — ' . $doc['file_name'] . ' [' . $doc['status'] . ']') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Proof document must belong to the selected student.</span>
        <?= $err('proof_document_id') ?>
    </div>

    <div class="field">
        <label for="applied_at">Applied date &amp; time *</label>
        <input id="applied_at" name="applied_at" type="datetime-local"
               value="<?= e(RegistrationPeriod::toInputDateTime($data['applied_at'] ?? date('Y-m-d H:i:s'))) ?>" required>
        <?= $err('applied_at') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach ($statusOptions as $st): ?>
                <option value="<?= e($st) ?>" <?= ($data['status'] ?? 'pending') === $st ? 'selected' : '' ?>>
                    <?= e(ucfirst($st)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Approved and rejected statuses can only be set via the Approve / Reject buttons.</span>
        <?= $err('status') ?>
    </div>

    <div class="field field-full">
        <label for="note">Note</label>
        <input id="note" name="note" value="<?= old($data, 'note') ?>" maxlength="255"
               placeholder="Optional note about this application">
        <?= $err('note') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/room-applications') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>

<script>
(function () {
    var studentSel = document.getElementById('student_id');
    var docSel = document.getElementById('proof_document_id');
    if (!studentSel || !docSel) return;

    function filterDocs() {
        var sid = studentSel.value;
        var selectedOption = docSel.options[docSel.selectedIndex];
        if (selectedOption && selectedOption.dataset.student && sid && selectedOption.dataset.student !== sid) {
            docSel.value = '';
        }
        Array.prototype.forEach.call(docSel.options, function (opt) {
            if (!opt.dataset.student) return;
            opt.hidden = sid !== '' && opt.dataset.student !== sid;
        });
    }

    studentSel.addEventListener('change', filterDocs);
    filterDocs();
})();
</script>
