<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['bed_id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['bed_id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="room_id">Room *</label>
        <select id="room_id" name="room_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($rooms as $r): ?>
                <option value="<?= (int) $r['room_id'] ?>"
                    <?= (int) ($data['room_id'] ?? 0) === (int) $r['room_id'] ? 'selected' : '' ?>>
                    <?= e($r['building_code']) ?> - Room <?= e($r['room_number']) ?> (Floor <?= (int) $r['floor_number'] ?>, <?= e($r['gender_type']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('room_id') ?>
    </div>

    <div class="field">
        <label for="bed_number">Bed number *</label>
        <input id="bed_number" name="bed_number" type="number" min="1" max="50"
               value="<?= old($data, 'bed_number', 1) ?>" required>
        <?= $err('bed_number') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (Bed::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'AVAILABLE') === $st ? 'selected' : '' ?>>
                    <?= $st ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="field">
        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" rows="3" maxlength="1000"><?= old($data, 'notes') ?></textarea>
        <?= $err('notes') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/beds') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>