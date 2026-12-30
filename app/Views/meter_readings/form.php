
<?php
// Display PHP validation errors for each field
$err = function (string $field) use ($errors): void {
    if (!empty($errors[$field])) {
        echo '<small class="field-error">' . e($errors[$field]) . '</small>';
    }
};
?>

<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Enter electricity or water meter reading information.</p>
    </div>
</div>

<form method="POST"
      action="<?= e($action) ?>"
      class="card form-grid"
      data-validate
      novalidate>

    <?= csrf_field() ?>

    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <!-- Room -->
    <div class="field">
        <label for="room_id">Room</label>

        <select name="room_id" id="room_id" required>
            <option value="">-- Select Room --</option>

            <?php foreach ($rooms as $room): ?>
                <option
                    value="<?= (int) $room['room_id'] ?>"
                    <?= (string) ($data['room_id'] ?? '') === (string) $room['room_id'] ? 'selected' : '' ?>
                >
                    Building <?= e($room['building_id']) ?>
                    - Room <?= e($room['room_number']) ?>
                    (Floor <?= e($room['floor_number']) ?>)
                    - <?= e($room['status']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <small class="error"></small>
        <?php $err('room_id'); ?>
    </div>

    <!-- Meter Type -->
    <div class="field">
        <label for="meter_type">Meter Type</label>

        <select name="meter_type" id="meter_type" required>
            <option value="">-- Select Meter Type --</option>

            <option value="electricity"
                <?= ($data['meter_type'] ?? '') === 'electricity' ? 'selected' : '' ?>>
                Electricity
            </option>

            <option value="water"
                <?= ($data['meter_type'] ?? '') === 'water' ? 'selected' : '' ?>>
                Water
            </option>
        </select>

        <small class="error"></small>
        <?php $err('meter_type'); ?>
    </div>

    <!-- Reading Month -->
    <div class="field">
        <label for="reading_month">Reading Month</label>

        <input
            type="month"
            name="reading_month"
            id="reading_month"
            value="<?= e(substr((string) ($data['reading_month'] ?? ''), 0, 7)) ?>"
            required
        >

        <small class="error"></small>
        <?php $err('reading_month'); ?>
    </div>

    <!-- Previous Reading -->
    <div class="field">
        <label for="previous_reading">Previous Reading</label>

        <input
            type="number"
            name="previous_reading"
            id="previous_reading"
            value="<?= e($data['previous_reading'] ?? '') ?>"
            min="0"
            step="0.01"
            required
        >

        <small class="error"></small>
        <?php $err('previous_reading'); ?>
    </div>

    <!-- Current Reading -->
    <div class="field">
        <label for="current_reading">Current Reading</label>

        <input
            type="number"
            name="current_reading"
            id="current_reading"
            value="<?= e($data['current_reading'] ?? '') ?>"
            min="0"
            step="0.01"
            required
        >

        <small class="error"></small>
        <?php $err('current_reading'); ?>
    </div>

    <!-- Form Actions -->
    <div class="form-actions">
        <a href="<?= url('/meter-readings') ?>" class="btn">
            Cancel
        </a>

        <button type="submit" class="btn btn-primary">
            Save
        </button>
    </div>
</form>
