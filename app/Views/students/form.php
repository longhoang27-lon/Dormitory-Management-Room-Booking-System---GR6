<?php
// One form for both Add and Edit.
// $data = typed values (or the row from DB), $errors = messages from the Model.
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '<small class="error"></small>';
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" class="card form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($data['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
    <?php endif; ?>

    <div class="field">
        <label for="student_code">Student code *</label>
        <input id="student_code" name="student_code" value="<?= old($data, 'student_code') ?>"
               required pattern="[0-9]{8}" data-message="Student code must be exactly 8 digits.">
        <?= $err('student_code') ?>
    </div>

    <div class="field">
        <label for="full_name">Full name *</label>
        <input id="full_name" name="full_name" value="<?= old($data, 'full_name') ?>" required maxlength="100">
        <?= $err('full_name') ?>
    </div>

    <div class="field">
        <label for="gender">Gender *</label>
        <select id="gender" name="gender" required>
            <option value="">-- choose --</option>
            <?php foreach (Student::GENDERS as $g): ?>
                <option value="<?= $g ?>" <?= ($data['gender'] ?? '') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('gender') ?>
    </div>

    <div class="field">
        <label for="date_of_birth">Date of birth *</label>
        <input id="date_of_birth" name="date_of_birth" type="date" value="<?= old($data, 'date_of_birth') ?>" required>
        <?= $err('date_of_birth') ?>
    </div>

    <div class="field">
        <label for="email">Email *</label>
        <input id="email" name="email" type="email" value="<?= old($data, 'email') ?>" required maxlength="100">
        <?= $err('email') ?>
    </div>

    <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" value="<?= old($data, 'phone') ?>"
               pattern="0[0-9]{9}" data-message="Phone must be 10 digits and start with 0.">
        <?= $err('phone') ?>
    </div>

    <div class="field">
        <label for="faculty_id">Faculty *</label>
        <select id="faculty_id" name="faculty_id" required>
            <option value="">-- choose --</option>
            <?php foreach ($faculties as $f): ?>
                <option value="<?= (int) $f['id'] ?>" <?= (int) ($data['faculty_id'] ?? 0) === (int) $f['id'] ? 'selected' : '' ?>>
                    <?= e($f['faculty_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $err('faculty_id') ?>
    </div>

    <div class="field">
        <label for="intake_year">Intake year *</label>
        <input id="intake_year" name="intake_year" type="number" min="2000" max="<?= date('Y') + 1 ?>"
               value="<?= old($data, 'intake_year', date('Y')) ?>" required>
        <?= $err('intake_year') ?>
    </div>

    <div class="field">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (Student::STATUSES as $st): ?>
                <option value="<?= $st ?>" <?= ($data['status'] ?? 'active') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= url('/students') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>
