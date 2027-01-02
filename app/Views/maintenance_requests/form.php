<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';

$toInputDt = fn($val) => !empty($val) ? str_replace(' ', 'T', substr((string) $val, 0, 16)) : '';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['request_id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['request_id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="room_id">Room *</label>
        <select id="room_id" name="room_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($rooms as $r): ?>
                <option value="<?= (int) $r['room_id'] ?>"
                    <?= (int) ($data['room_id'] ?? 0) === (int) $r['room_id'] ? 'selected' : '' ?>>
                    <?= e($r['building_code']) ?> - Room <?= e($r['room_number']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('room_id') ?>
    </div>

    <div class="field">
        <label for="category">Category *</label>
        <select id="category" name="category" required>
            <option value="">-- choose --</option>
            <?php foreach (MaintenanceRequest::CATEGORIES as $c): ?>
                <option value="<?= $c ?>" <?= ($data['category'] ?? '') === $c ? 'selected' : '' ?>>
                    <?= $c ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('category') ?>
    </div>

    <div class="field">
        <label for="reported_by_user_id">Reported by *</label>
        <select id="reported_by_user_id" name="reported_by_user_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>"
                    <?= (int) ($data['reported_by_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>>
                    <?= e($u['username']) ?> (<?= e($u['role_name']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('reported_by_user_id') ?>
    </div>

    <div class="field">
        <label for="assigned_to_user_id">Assigned to</label>
        <select id="assigned_to_user_id" name="assigned_to_user_id">
            <option value="">-- unassigned --</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>"
                    <?= (int) ($data['assigned_to_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>>
                    <?= e($u['username']) ?> (<?= e($u['role_name']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('assigned_to_user_id') ?>
    </div>

    <div class="field">
        <label for="title">Title *</label>
        <input id="title" name="title" value="<?= old($data, 'title') ?>" required maxlength="150">
        <?= $err('title') ?>
    </div>

    <div class="field">
        <label for="priority">Priority *</label>
        <select id="priority" name="priority" required>
            <?php foreach (MaintenanceRequest::PRIORITIES as $p): ?>
                <option value="<?= $p ?>" <?= ($data['priority'] ?? 'MEDIUM') === $p ? 'selected' : '' ?>>
                    <?= $p ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('priority') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (MaintenanceRequest::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'PENDING') === $st ? 'selected' : '' ?>>
                    <?= $st ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="field">
        <label for="scheduled_date">Scheduled date</label>
        <input id="scheduled_date" name="scheduled_date" type="datetime-local"
               value="<?= e($toInputDt($data['scheduled_date'] ?? null)) ?>">
        <?= $err('scheduled_date') ?>
    </div>

    <div class="field">
        <label for="completed_at">Completed at</label>
        <input id="completed_at" name="completed_at" type="datetime-local"
               value="<?= e($toInputDt($data['completed_at'] ?? null)) ?>">
        <?= $err('completed_at') ?>
    </div>

    <div class="field">
        <label for="description">Description *</label>
        <textarea id="description" name="description" rows="3" required maxlength="2000"><?= old($data, 'description') ?></textarea>
        <?= $err('description') ?>
    </div>

    <div class="field">
        <label for="resolution_notes">Resolution notes</label>
        <textarea id="resolution_notes" name="resolution_notes" rows="3" maxlength="2000"><?= old($data, 'resolution_notes') ?></textarea>
        <?= $err('resolution_notes') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/maintenance-requests') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>