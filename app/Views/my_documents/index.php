<?php
// Student view: own documents + a small hand-in form. No student picker, no status box.
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
?>
<h1>My documents</h1>

<?php if ($student === null): ?>
    <p class="muted">Your account is not linked to a student profile yet. Please contact the dormitory office.</p>
<?php else: ?>
    <form method="post" action="<?= url('/my/documents/create') ?>" class="card form-grid" data-validate novalidate>
        <?= csrf_field() ?>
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
                   placeholder="cccd_<?= e($student['student_code']) ?>.pdf" pattern="<?= StudentDocument::FILE_PATTERN ?>"
                   data-message="File name must end in .pdf, .jpg, .jpeg or .png (no spaces).">
            <?= $err('file_name') ?>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Hand in</button>
        </div>
    </form>

    <div class="table-wrap">
    <table>
        <thead>
        <tr><th>Type</th><th>File</th><th>Submitted</th><th>Status</th><th>Office note</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($documents)): ?>
            <tr><td colspan="6" class="muted">You have not handed in any document yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($documents as $d): ?>
            <tr>
                <td><?= e(str_replace('_', ' ', $d['document_type'])) ?></td>
                <td><?= e($d['file_name']) ?></td>
                <td><?= e($d['submitted_date']) ?></td>
                <td><span class="badge badge-<?= e($d['status']) ?>"><?= e($d['status']) ?></span></td>
                <td><?= e($d['note'] ?? '') ?></td>
                <td class="actions">
                    <?php if ($d['status'] === 'pending'): ?>
                        <form method="post" action="<?= url('/my/documents/delete') ?>" class="inline"
                              onsubmit="return confirm('Remove <?= e($d['file_name']) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" class="btn btn-small btn-danger">Remove</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
