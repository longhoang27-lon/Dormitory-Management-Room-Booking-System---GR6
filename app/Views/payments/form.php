
<?php
$paidAtValue = $data['paid_at'] ?? '';

if ($paidAtValue !== '') {
    $paidAtValue = str_replace(' ', 'T', substr($paidAtValue, 0, 16));
}
?>

<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Enter payment information below.</p>
    </div>

    <a href="<?= url('/payments') ?>" class="btn">
        Back to Payments
    </a>
</div>

<div class="form-wrap">
    <form method="POST" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrf_field() ?>

        <?php if (!empty($data['id'])): ?>
            <input
                type="hidden"
                name="id"
                value="<?= (int) $data['id'] ?>"
            >
        <?php endif; ?>

        <div class="form-group">
            <label for="invoice_id">Invoice</label>

            <select
                id="invoice_id"
                name="invoice_id"
                required
            >
                <option value="">-- Select Invoice --</option>

                <?php foreach ($invoices as $invoice): ?>
                    <option
                        value="<?= (int) $invoice['id'] ?>"
                        <?= (int) ($data['invoice_id'] ?? 0) === (int) $invoice['id'] ? 'selected' : '' ?>
                    >
                        <?= e($invoice['invoice_code']) ?>
                        - <?= e($invoice['student_code']) ?>
                        (Remaining:
                        <?= number_format((float) $invoice['remaining_amount'], 0, ',', '.') ?>
                        VND)
                    </option>
                <?php endforeach; ?>
            </select>

            <small class="error"><?= e($errors['invoice_id'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="amount">Payment Amount (VND)</label>

            <input
                type="number"
                id="amount"
                name="amount"
                min="0.01"
                step="0.01"
                value="<?= e($data['amount'] ?? '') ?>"
                required
            >

            <small class="error"><?= e($errors['amount'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="paid_at">Payment Date and Time</label>

            <input
                type="datetime-local"
                id="paid_at"
                name="paid_at"
                value="<?= e($paidAtValue) ?>"
                required
            >

            <small class="error"><?= e($errors['paid_at'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="method">Payment Method</label>

            <select id="method" name="method" required>
                <option value="">-- Select Method --</option>

                <?php foreach (Payment::METHODS as $method): ?>
                    <option
                        value="<?= e($method) ?>"
                        <?= ($data['method'] ?? '') === $method ? 'selected' : '' ?>
                    >
                        <?= e(ucwords(str_replace('_', ' ', $method))) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <small class="error"><?= e($errors['method'] ?? '') ?></small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Save Payment
            </button>

            <a href="<?= url('/payments') ?>" class="btn">
                Cancel
            </a>
        </div>
    </form>
</div>
