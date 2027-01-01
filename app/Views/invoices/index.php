<div class="page-head">
    <div>
        <h1>Invoices</h1>
        <p>Manage student invoices and monthly payments.</p>
    </div>

    <a href="<?= url('/invoices/create') ?>" class="btn btn-primary">
        Add Invoice
    </a>
</div>

<div class="form-wrap">
    <h2>Generate Monthly Invoices</h2>
    <p>
        Generate invoices automatically based on active contracts
        and monthly electricity and water readings.
    </p>

    <form
        method="POST"
        action="<?= url('/invoices/generate') ?>"
    >
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="billing_month">Billing Month</label>
            <input
                type="month"
                id="billing_month"
                name="billing_month"
                required
            >
        </div>

        <div class="form-group">
            <label for="due_date">Due Date</label>
            <input
                type="date"
                id="due_date"
                name="due_date"
                required
            >
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Generate Invoices
            </button>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Invoice Code</th>
                <th>Contract Code</th>
                <th>Student</th>
                <th>Room</th>
                <th>Billing Month</th>
                <th>Total Amount</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($invoices)): ?>
                <tr>
                    <td colspan="9">No invoices found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($invoices as $i): ?>
                    <tr>
                        <td><?= e($i['invoice_code']) ?></td>

                        <td><?= e($i['contract_code']) ?></td>

                        <td>
                            <?= e($i['student_code']) ?>
                            - <?= e($i['full_name']) ?>
                        </td>

                        <td><?= e($i['room_id']) ?></td>

                        <td>
                            <?= date('m/Y', strtotime($i['billing_month'])) ?>
                        </td>

                        <td>
                            <?= number_format((float) $i['total_amount'], 0, ',', '.') ?> VND
                        </td>

                        <td>
                            <?= date('d/m/Y', strtotime($i['due_date'])) ?>
                        </td>

                        <td><?= e(ucfirst($i['status'])) ?></td>

                        <td>
                            <a
                                href="<?= url('/invoices/edit?id=' . (int) $i['id']) ?>"
                                class="btn btn-sm"
                            >
                                Edit
                            </a>

                            <form
                                method="POST"
                                action="<?= url('/invoices/delete') ?>"
                                style="display: inline;"
                                onsubmit="return confirm('Are you sure you want to delete this invoice?');"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $i['id'] ?>"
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