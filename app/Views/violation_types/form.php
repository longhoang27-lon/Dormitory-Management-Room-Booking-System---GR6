
<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Enter violation type information below.</p>
    </div>
</div>

<div class="form-wrap">
    <form method="POST" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrf_field() ?>

        <?php if (!empty($data['id'])): ?>
            <input type="hidden" name="id" value="<?= e($data['id']) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="violation_code">Violation Code</label>
            <input
                type="text"
                id="violation_code"
                name="violation_code"
                maxlength="20"
                value="<?= e($data['violation_code'] ?? '') ?>"
                required
            >
            <?php if (!empty($errors['violation_code'])): ?>
                <small class="error"><?= e($errors['violation_code']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="violation_name">Violation Name</label>
            <input
                type="text"
                id="violation_name"
                name="violation_name"
                maxlength="150"
                value="<?= e($data['violation_name'] ?? '') ?>"
                required
            >
            <?php if (!empty($errors['violation_name'])): ?>
                <small class="error"><?= e($errors['violation_name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="points">Penalty Points</label>
            <input
                type="number"
                id="points"
                name="points"
                min="1"
                step="1"
                value="<?= e($data['points'] ?? '') ?>"
                required
            >
            <?php if (!empty($errors['points'])): ?>
                <small class="error"><?= e($errors['points']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
            ><?= e($data['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="is_active">Status</label>
            <select id="is_active" name="is_active">
                <option value="1"
                    <?= (string) ($data['is_active'] ?? '1') === '1'
                        ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="0"
                    <?= (string) ($data['is_active'] ?? '1') === '0'
                        ? 'selected' : '' ?>>
                    Inactive
                </option>
            </select>
            <?php if (!empty($errors['is_active'])): ?>
                <small class="error"><?= e($errors['is_active']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="<?= url('/violation-types') ?>" class="btn">Cancel</a>
        </div>
    </form>
</div>
