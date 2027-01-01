
<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Enter student violation information below.</p>
    </div>
</div>

<div class="form-wrap">
    <form method="POST" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrf_field() ?>

        <?php if (!empty($data['id'])): ?>
            <input type="hidden" name="id" value="<?= e($data['id']) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="student_id">Student</label>
            <select id="student_id" name="student_id" required>
                <option value="">Select student</option>

                <?php foreach ($students as $student): ?>
                    <option
                        value="<?= e($student['id']) ?>"
                        <?= (string) ($data['student_id'] ?? '') === (string) $student['id']
                            ? 'selected' : '' ?>
                    >
                        <?= e($student['student_code']) ?> -
                        <?= e($student['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!empty($errors['student_id'])): ?>
                <small class="error"><?= e($errors['student_id']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="violation_type_id">Violation Type</label>
            <select id="violation_type_id" name="violation_type_id" required>
                <option value="">Select violation type</option>

                <?php foreach ($violationTypes as $type): ?>
                    <option
                        value="<?= e($type['id']) ?>"
                        <?= (string) ($data['violation_type_id'] ?? '') === (string) $type['id']
                            ? 'selected' : '' ?>
                    >
                        <?= e($type['violation_code']) ?> -
                        <?= e($type['violation_name']) ?>
                        (<?= e($type['points']) ?> points)
                        <?= isset($type['is_active']) && (int) $type['is_active'] === 0
                            ? ' - Inactive' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!empty($errors['violation_type_id'])): ?>
                <small class="error"><?= e($errors['violation_type_id']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="violation_date">Violation Date</label>
            <input
                type="datetime-local"
                id="violation_date"
                name="violation_date"
                value="<?= e($data['violation_date'] ?? '') ?>"
                required
            >

            <?php if (!empty($errors['violation_date'])): ?>
                <small class="error"><?= e($errors['violation_date']) ?></small>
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
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="recorded"
                    <?= ($data['status'] ?? 'recorded') === 'recorded'
                        ? 'selected' : '' ?>>
                    Recorded
                </option>

                <option value="appealed"
                    <?= ($data['status'] ?? '') === 'appealed'
                        ? 'selected' : '' ?>>
                    Appealed
                </option>

                <option value="cancelled"
                    <?= ($data['status'] ?? '') === 'cancelled'
                        ? 'selected' : '' ?>>
                    Cancelled
                </option>
            </select>

            <?php if (!empty($errors['status'])): ?>
                <small class="error"><?= e($errors['status']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save</button>

            <a href="<?= url('/violation-records') ?>" class="btn">
                Cancel
            </a>
        </div>
    </form>
</div>
