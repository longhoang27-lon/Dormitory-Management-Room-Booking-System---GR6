
<div class="page-head">
    <div>
        <h1>Payments</h1>
        <p>Manage student invoice payments.</p>
    </div>

    <a href="<?= url('/payments/create') ?>" class="btn btn-primary">
        Add Payment
    </a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Invoice Code</th>
                <th>Contract Code</th>
                <th>Student</th>
                <th>Amount (VND)</th>
                <th>Paid At</th>
                <th>Method</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($payments)): ?>
                <tr>
                    <td colspan="7" class="text-center">
                        No payments found.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= e($payment['invoice_code']) ?></td>
                        <td><?= e($payment['contract_code']) ?></td>
                        <td>
                            <?= e($payment['student_code']) ?>
                            - <?= e($payment['full_name']) ?>
                        </td>
                        <td>
                            <?= number_format((float) $payment['amount'], 0, ',', '.') ?>
                        </td>
                        <td><?= e($payment['paid_at']) ?></td>
                        <td><?= e(ucwords(str_replace('_', ' ', $payment['method']))) ?></td>
                        <td>
                            <a
                                href="<?= url('/payments/edit?id=' . (int) $payment['id']) ?>"
                                class="btn btn-sm"
                            >
                                Edit
                            </a>

                            <form
                                method="POST"
                                action="<?= url('/payments/delete') ?>"
                                style="display:inline"
                                onsubmit="return confirm('Are you sure you want to delete this payment?');"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $payment['id'] ?>"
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
