
<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Enter invoice information below.</p>
    </div>

    <a href="<?= url('/invoices') ?>" class="btn">
        Back to Invoices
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
            <label for="invoice_code">Invoice Code</label>
            <input
                type="text"
                id="invoice_code"
                name="invoice_code"
                maxlength="20"
                value="<?= e($data['invoice_code'] ?? '') ?>"
                required
            >
            <small class="error"><?= e($errors['invoice_code'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="contract_id">Contract</label>
            <select id="contract_id" name="contract_id" required>
                <option value="">-- Select Contract --</option>

                <?php foreach ($contracts as $contract): ?>
                    <option
                        value="<?= (int) $contract['id'] ?>"
                        <?= (string) ($data['contract_id'] ?? '') === (string) $contract['id'] ? 'selected' : '' ?>
                    >
                        <?= e($contract['contract_code']) ?>
                        - <?= e($contract['student_code']) ?>
                        - <?= e($contract['full_name']) ?>
                        (Room <?= e($contract['room_id']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['contract_id'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="billing_month">Billing Month</label>
            <input
                type="date"
                id="billing_month"
                name="billing_month"
                value="<?= e($data['billing_month'] ?? '') ?>"
                required
            >
            <small class="error"><?= e($errors['billing_month'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="total_amount">Total Amount (VND)</label>
            <input
                type="number"
                id="total_amount"
                name="total_amount"
                min="0"
                step="0.01"
                value="<?= e($data['total_amount'] ?? '') ?>"
                required
            >
            <small class="error"><?= e($errors['total_amount'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="due_date">Due Date</label>
            <input
                type="date"
                id="due_date"
                name="due_date"
                value="<?= e($data['due_date'] ?? '') ?>"
                required
            >
            <small class="error"><?= e($errors['due_date'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="">-- Select Status --</option>

                <?php foreach (Invoice::STATUSES as $status): ?>
                    <option
                        value="<?= e($status) ?>"
                        <?= ($data['status'] ?? 'unpaid') === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="error"><?= e($errors['status'] ?? '') ?></small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Save Invoice
            </button>

            <a href="<?= url('/invoices') ?>" class="btn">
                Cancel
            </a>
        </div>
    </form>
</div>
