
<?php

class Invoice extends Model
{
    protected string $table = 'invoices';

    protected array $fillable = [
        'invoice_code',
        'contract_id',
        'billing_month',
        'total_amount',
        'due_date',
    ];

    /**
     * Get all invoices with related contract information.
     */
    public function allWithContract(): array
    {
        $sql = 'SELECT
            i.*,
            c.contract_code,
            c.student_id,
            s.student_code,
            s.full_name,
            b.room_id
        FROM invoices i
        JOIN contracts c ON c.id = i.contract_id
        JOIN students s ON s.id = c.student_id
        JOIN beds b ON b.bed_id = c.bed_id
        ORDER BY i.billing_month DESC, i.id DESC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get contracts for the invoice form.
     */
    public function getContracts(): array
    {
        $sql = 'SELECT
            c.id,
            c.contract_code,
            c.student_id,
            s.student_code,
            s.full_name,
            b.room_id,
            c.status
        FROM contracts c
        JOIN students s ON s.id = c.student_id
        JOIN beds b ON b.bed_id = c.bed_id
        ORDER BY c.id DESC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Validate invoice data.
     */
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        // Invoice code
        $invoiceCode = trim($data['invoice_code'] ?? '');

        if ($invoiceCode === '') {
            $errors['invoice_code'] = 'Invoice code is required.';
        } elseif (strlen($invoiceCode) > 20) {
            $errors['invoice_code'] = 'Invoice code must not exceed 20 characters.';
        } elseif ($this->existsValue('invoice_code', $invoiceCode, $id)) {
            $errors['invoice_code'] = 'This invoice code already exists.';
        }

        // Contract
        $contractId = (int) ($data['contract_id'] ?? 0);

        if ($contractId <= 0) {
            $errors['contract_id'] = 'Please select a contract.';
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM contracts WHERE id = ?'
            );
            $stmt->execute([$contractId]);

            if ((int) $stmt->fetchColumn() === 0) {
                $errors['contract_id'] = 'Selected contract does not exist.';
            }
        }

        // Billing month must be the first day of the month
        $month = trim($data['billing_month'] ?? '');
        $monthDate = DateTime::createFromFormat('!Y-m-d', $month);

        if (
            !$monthDate ||
            $monthDate->format('Y-m-d') !== $month ||
            $monthDate->format('d') !== '01'
        ) {
            $errors['billing_month'] = 'Billing month must be a valid date and the first day of the month.';
        }

        // Total amount
        $amount = $data['total_amount'] ?? '';

        if ($amount === '' || !is_numeric($amount) || (float) $amount < 0) {
            $errors['total_amount'] = 'Total amount must be a non-negative number.';
        } elseif (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string) $amount)
        ) {
            $errors['total_amount'] = 'Total amount must have up to 10 digits before the decimal point and 2 decimal places.';
        } elseif ($id !== null) {
            // Prevent total amount from being lower than payments already made
            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(amount), 0)
                 FROM payments
                 WHERE invoice_id = ?'
            );
            $stmt->execute([$id]);

            $paidAmount = (float) $stmt->fetchColumn();

            if (
                round((float) $amount * 100) <
                round($paidAmount * 100)
            ) {
                $errors['total_amount'] = 'Total amount cannot be lower than the amount already paid.';
            }
        }

        // Prevent duplicate invoice for the same contract and month
        if (
            $contractId > 0 &&
            !isset($errors['contract_id']) &&
            !isset($errors['billing_month'])
        ) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM invoices
                 WHERE contract_id = ?
                 AND billing_month = ?
                 AND id != ?'
            );

            $stmt->execute([
                $contractId,
                $month,
                $id ?? 0
            ]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors['billing_month'] = 'An invoice already exists for this contract and billing month.';
            }
        }

        // Due date
        $dueDate = trim($data['due_date'] ?? '');
        $dueDateObject = DateTime::createFromFormat('!Y-m-d', $dueDate);

        if (
            !$dueDateObject ||
            $dueDateObject->format('Y-m-d') !== $dueDate
        ) {
            $errors['due_date'] = 'Please enter a valid due date.';
        } elseif (
            $monthDate &&
            $monthDate->format('Y-m-d') === $month &&
            $dueDateObject < $monthDate
        ) {
            $errors['due_date'] = 'Due date cannot be earlier than the billing month.';
        }

        return $errors;
    }
}
