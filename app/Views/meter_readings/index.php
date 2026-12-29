<div class="page-head">
    <div>
        <h1>Meter Readings</h1>
        <p>Manage monthly electricity and water readings.</p>
    </div>

    <a href="<?= url('/meter-readings/create') ?>" class="btn btn-primary">
        Add Meter Reading
    </a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Building / Room</th>
                <th>Floor</th>
                <th>Meter Type</th>
                <th>Reading Month</th>
                <th>Previous Reading</th>
                <th>Current Reading</th>
                <th>Consumption</th>
                <th>Recorded At</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($readings)): ?>
                <tr>
                    <td colspan="9">No meter readings found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($readings as $r): ?>
                    <?php
                    $consumption = (float) $r['current_reading']
                        - (float) $r['previous_reading'];
                    ?>

                    <tr>
                        <td>
                            Building <?= e($r['building_id']) ?>
                            - Room <?= e($r['room_number']) ?>
                        </td>

                        <td><?= e($r['floor_number']) ?></td>

                        <td><?= e(ucfirst($r['meter_type'])) ?></td>

                        <td>
                            <?= date('m/Y', strtotime($r['reading_month'])) ?>
                        </td>

                        <td>
                            <?= number_format((float) $r['previous_reading'], 2) ?>
                        </td>

                        <td>
                            <?= number_format((float) $r['current_reading'], 2) ?>
                        </td>

                        <td>
                            <?= number_format($consumption, 2) ?>
                        </td>

                        <td>
                            <?= date('d/m/Y H:i', strtotime($r['recorded_at'])) ?>
                        </td>

                        <td>
                            <a
                                href="<?= url('/meter-readings/edit?id=' . (int) $r['id']) ?>"
                                class="btn btn-sm"
                            >
                                Edit
                            </a>

                            <form
                                method="POST"
                                action="<?= url('/meter-readings/delete') ?>"
                                style="display: inline;"
                                onsubmit="return confirm('Are you sure you want to delete this reading?');"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $r['id'] ?>"
                                >

                                <button type="submit" class="btn btn-sm btn-danger">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>