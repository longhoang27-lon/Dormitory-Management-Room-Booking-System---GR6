
<div class="page-head">
    <div>
        <h1>Violation Types</h1>
        <p>Manage dormitory violation categories and penalty points.</p>
    </div>

    <a href="<?= url('/violation-types/create') ?>" class="btn btn-primary">
        Add Violation Type
    </a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Violation Name</th>
                <th>Points</th>
                <th>Description</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($violationTypes)): ?>
                <tr>
                    <td colspan="6">No violation types found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($violationTypes as $type): ?>
                    <tr>
                        <td><?= e($type['violation_code']) ?></td>
                        <td><?= e($type['violation_name']) ?></td>
                        <td><?= e($type['points']) ?></td>
                        <td><?= e($type['description'] ?? '') ?></td>
                        <td>
                            <?php if ((int) $type['is_active'] === 1): ?>
                                <span class="status status-active">Active</span>
                            <?php else: ?>
                                <span class="status status-inactive">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="<?= url('/violation-types/edit?id=' . $type['id']) ?>"
                                   class="btn btn-sm">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="<?= url('/violation-types/toggle') ?>"
                                      onsubmit="return confirm('Change this violation type status?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id"
                                           value="<?= e($type['id']) ?>">
                                    <button type="submit" class="btn btn-sm">
                                        <?= (int) $type['is_active'] === 1
                                            ? 'Deactivate'
                                            : 'Activate' ?>
                                    </button>
                                </form>

                                <form method="POST"
                                      action="<?= url('/violation-types/delete') ?>"
                                      onsubmit="return confirm('Are you sure you want to delete this violation type?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id"
                                           value="<?= e($type['id']) ?>">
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
