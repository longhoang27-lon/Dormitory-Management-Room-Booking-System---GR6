<?php
// One form for Add and Edit. No "status" box: status changes only through Approve / Reject.
// 1 form cho Thêm và Sửa. Không có ô "status": trạng thái chỉ đổi qua nút Approve / Reject.
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="student_id">Student *</label>
        <select id="student_id" name="student_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($students as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) ($data['student_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>>
                    <?= e($s['student_code'] . ' - ' . $s['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('student_id') ?>
    </div>

    <div class="field">
        <label for="document_type">Document type *</label>
        <select id="document_type" name="document_type" required>
            <option value="">-- choose --</option>
            <?php foreach (StudentDocument::TYPES as $t): ?>
                <option value="<?= $t ?>" <?= ($data['document_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $t)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('document_type') ?>
    </div>

    <div class="field">
        <label for="file_name">File name *</label>
        <input id="file_name" name="file_name" value="<?= old($data, 'file_name') ?>" required maxlength="255"
               placeholder="cccd_23070601.pdf" pattern="<?= StudentDocument::FILE_PATTERN ?>"
               data-message="File name must end in .pdf, .jpg, .jpeg or .png (no spaces).">
        <?= $err('file_name') ?>
    </div>

    <div class="field">
        <label for="submitted_date">Submitted date *</label>
        <input id="submitted_date" name="submitted_date" type="date" max="<?= date('Y-m-d') ?>"
               value="<?= old($data, 'submitted_date') ?>" required>
        <?= $err('submitted_date') ?>
    </div>

    <div class="field">
        <label for="note">Note</label>
        <input id="note" name="note" value="<?= old($data, 'note') ?>" maxlength="255">
        <?= $err('note') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/documents') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
