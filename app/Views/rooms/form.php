<?php
$err = fn(string $f) => isset($errors[$f])
    ? '<small class="error">' . e($errors[$f]) . '</small>'
    : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['room_id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['room_id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="building_id">Building *</label>
        <select id="building_id" name="building_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($buildings as $b): ?>
                <option value="<?= (int) $b['building_id'] ?>"
                    <?= (int) ($data['building_id'] ?? 0) === (int) $b['building_id'] ? 'selected' : '' ?>>
                    <?= e($b['building_code']) ?> - <?= e($b['building_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('building_id') ?>
    </div>

    <div class="field">
        <label for="room_type_id">Room type *</label>
        <select id="room_type_id" name="room_type_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($roomTypes as $rt): ?>
                <option value="<?= (int) $rt['room_type_id'] ?>"
                    <?= (int) ($data['room_type_id'] ?? 0) === (int) $rt['room_type_id'] ? 'selected' : '' ?>>
                    <?= e($rt['type_name']) ?> (<?= (int) $rt['capacity'] ?> beds)
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('room_type_id') ?>
    </div>

    <div class="field">
        <label for="floor_number">Floor number *</label>
        <input id="floor_number" name="floor_number" type="number" min="1" max="100"
               value="<?= old($data, 'floor_number', 1) ?>" required>
        <?= $err('floor_number') ?>
    </div>

    <div class="field">
        <label for="room_number">Room number *</label>
        <input id="room_number" name="room_number" value="<?= old($data, 'room_number') ?>"
               required maxlength="20" placeholder="e.g. A101">
        <?= $err('room_number') ?>
    </div>

    <div class="field">
        <label for="gender_type">Gender type *</label>
        <select id="gender_type" name="gender_type" required>
            <option value="">-- choose --</option>
            <?php foreach (Room::GENDER_TYPES as $g): ?>
                <option value="<?= $g ?>" <?= ($data['gender_type'] ?? '') === $g ? 'selected' : '' ?>>
                    <?= $g ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('gender_type') ?>
    </div>

    <div class="field">
        <label for="area_m2">Area (m&sup2;)</label>
        <input id="area_m2" name="area_m2" type="number" step="0.01" min="0.01" max="999999.99"
               value="<?= old($data, 'area_m2') ?>" placeholder="e.g. 24.50">
        <?= $err('area_m2') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (Room::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'AVAILABLE') === $st ? 'selected' : '' ?>>
                    <?= $st ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"><?= old($data, 'description') ?></textarea>
        <?= $err('description') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/rooms') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>