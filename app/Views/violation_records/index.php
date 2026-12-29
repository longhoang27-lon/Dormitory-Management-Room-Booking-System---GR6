
<div class="page-head">
    <div>
        <h1>Violation Records</h1>
        <p>Manage student violation records and penalty points.</p>
    </div>

    <a href="<?= url('/violation-records/create') ?>" class="btn btn-primary">
        Add Violation Record
    </a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Violation Type</th>
                <th>Points</th>
                <th>Recorded By</th>
                <th>Violation Date</th>
                <th>Status</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($records)): ?>
                <tr>
                    <td colspan="8">No violation records found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td>
                            <?= e($record['student_code']) ?><br>
                            <?= e($record['full_name']) ?>
                        </td>

                        <td>
                            <?= e($record['violation_code']) ?><br>
                            <?= e($record['violation_name']) ?>
                        </td>

                        <td><?= e($record['points']) ?></td>

                        <td><?= e($record['recorded_by_name']) ?></td>

                        <td>
                            <?= e(date(
                                'd/m/Y H:i',
                                strtotime($record['violation_date'])
                            )) ?>
                        </td>

                        <td><?= e(ucfirst($record['status'])) ?></td>

                        <td><?= e($record['description'] ?? '') ?></td>

                        <td>
                            <div class="table-actions">
                                <a
                                    href="<?= url('/violation-records/edit?id=' . $record['id']) ?>"
                                    class="btn btn-sm"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="<?= url('/violation-records/delete') ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this violation record?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= e($record['id']) ?>"
                                    >

                                    <button type="submit" class="btn btn-sm">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
