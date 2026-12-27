<?php
// Documents list. Pending rows get Approve / Reject buttons, each its own POST form.
// Danh sách giấy tờ. Dòng pending có nút Approve / Reject, mỗi nút là 1 form POST riêng.
?>
<div class="page-head">
    <h1>Student documents</h1>
    <a class="btn btn-primary" href="<?= url('/documents/create') ?>">+ Add document</a>
</div>

<form method="get" action="<?= url('/documents') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by student code, name or file">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (StudentDocument::STATUSES as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Student</th><th>Type</th><th>File</th><th>Submitted</th><th>Status</th><th>Note</th><th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($documents)): ?>
        <tr><td colspan="7" class="muted">No documents found.</td></tr>
    <?php endif; ?>
    <?php foreach ($documents as $d): ?>
        <tr>
            <td><?= e($d['student_code'] . ' - ' . $d['full_name']) ?></td>
            <td><?= e(str_replace('_', ' ', $d['document_type'])) ?></td>
            <td><?= e($d['file_name']) ?></td>
            <td><?= e($d['submitted_date']) ?></td>
            <td><span class="badge badge-<?= e($d['status']) ?>"><?= e($d['status']) ?></span></td>
            <td><?= e($d['note'] ?? '') ?></td>
            <td class="actions">
                <?php if ($d['status'] === 'pending'): ?>
                    <a class="btn btn-small" href="<?= url('/documents/edit?id=' . (int) $d['id']) ?>">Edit</a>

                    <form method="post" action="<?= url('/documents/approve') ?>" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button type="submit" class="btn btn-small btn-primary">Approve</button>
                    </form>

                    <!-- Reject needs a reason: the input is required in the browser, PHP checks again -->
                    <!-- Từ chối phải có lý do: ô nhập bắt buộc ở trình duyệt, PHP kiểm tra lại -->
                    <form method="post" action="<?= url('/documents/reject') ?>" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <input name="reason" placeholder="Reason" required maxlength="255">
                        <button type="submit" class="btn btn-small">Reject</button>
                    </form>
                <?php endif; ?>

                <form method="post" action="<?= url('/documents/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete <?= e($d['file_name']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
