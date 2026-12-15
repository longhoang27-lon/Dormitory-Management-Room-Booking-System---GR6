<h1>My profile</h1>
<?php if ($student === null): ?>
    <p class="muted">Your account is not linked to a student profile yet. Please contact the dormitory office.</p>
<?php else: ?>
    <div class="card">
        <dl class="details">
            <dt>Student code</dt><dd><?= e($student['student_code']) ?></dd>
            <dt>Full name</dt><dd><?= e($student['full_name']) ?></dd>
            <dt>Gender</dt><dd><?= e(ucfirst($student['gender'])) ?></dd>
            <dt>Date of birth</dt><dd><?= e($student['date_of_birth']) ?></dd>
            <dt>Email</dt><dd><?= e($student['email']) ?></dd>
            <dt>Phone</dt><dd><?= e($student['phone'] ?? '-') ?></dd>
            <dt>Faculty</dt><dd><?= e($student['faculty_name']) ?></dd>
            <dt>Status</dt><dd><?= e($student['status']) ?></dd>
        </dl>
    </div>
<?php endif; ?>
