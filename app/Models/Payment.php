
<?php

class Payment extends Model
{
    protected string $table = 'payments';

    protected array $fillable = [
        'invoice_id',
        'amount',
        'paid_at',
        'method',
    ];

    public const METHODS = [
        'cash',
        'transfer',
        'e_wallet',
    ];

    /**
     * Get all payments with related invoice and student information.
     */
    public function allWithInvoice(): array
    {
        $sql = 'SELECT
            p.*,
            i.invoice_code,
            i.total_amount AS invoice_total,
            c.contract_code,
            s.student_code,
            s.full_name
        FROM payments p
        JOIN invoices i ON i.id = p.invoice_id
        JOIN contracts c ON c.id = i.contract_id
        JOIN students s ON s.id = c.student_id
        ORDER BY p.paid_at DESC, p.id DESC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get invoices and their remaining balances for the payment form.
     */
    public function getInvoices(): array
    {
        $sql = 'SELECT
            i.id,
            i.invoice_code,
            i.total_amount,
            c.contract_code,
            s.student_code,
            s.full_name,
            COALESCE(SUM(p.amount), 0) AS paid_total,
            i.total_amount - COALESCE(SUM(p.amount), 0) AS remaining_amount
        FROM invoices i
        JOIN contracts c ON c.id = i.contract_id
        JOIN students s ON s.id = c.student_id
        LEFT JOIN payments p ON p.invoice_id = i.id
        GROUP BY
            i.id,
            i.invoice_code,
            i.total_amount,
            c.contract_code,
            s.student_code,
            s.full_name
        ORDER BY i.billing_month DESC, i.id DESC';

        return $this->db->query($sql)->fetchAll();
    }
    /**
     * Recalculate invoice status based on its payments and due date.
     */
    public function syncInvoiceStatus(int $invoiceId): void
    {
        $sql = "UPDATE invoices i
                SET i.status = CASE
                    WHEN COALESCE(
                        (
                            SELECT SUM(p.amount)
                            FROM payments p
                            WHERE p.invoice_id = i.id
                        ), 0
                    ) >= i.total_amount
                    THEN 'paid'

                    WHEN i.due_date < CURDATE()
                    THEN 'overdue'

                    ELSE 'unpaid'
                END
                WHERE i.id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$invoiceId]);
    }

    /**
     * Validate payment data and prevent overpayment.
     */
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $invoiceId = (int) ($data['invoice_id'] ?? 0);

        if ($invoiceId <= 0) {
            $errors['invoice_id'] = 'Please select an invoice.';
        } else {
            $stmt = $this->db->prepare(
                'SELECT total_amount FROM invoices WHERE id = ?'
            );
            $stmt->execute([$invoiceId]);

            if ($stmt->fetchColumn() === false) {
                $errors['invoice_id'] = 'Selected invoice does not exist.';
            }
        }

        $amount = $data['amount'] ?? '';

        if ($amount === '' || !is_numeric($amount) || (float) $amount <= 0) {
            $errors['amount'] = 'Payment amount must be greater than zero.';
        } elseif (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string) $amount)) {
            $errors['amount'] = 'Payment amount must have up to 10 digits before the decimal point and 2 decimal places.';
        }

        $paidAt = trim($data['paid_at'] ?? '');
        $paidAtObject = DateTime::createFromFormat('!Y-m-d H:i', $paidAt);

        if (
            !$paidAtObject ||
            $paidAtObject->format('Y-m-d H:i') !== $paidAt
        ) {
            $errors['paid_at'] = 'Please enter a valid payment date and time.';
        }

        $method = $data['method'] ?? '';

        if (!in_array($method, self::METHODS, true)) {
            $errors['method'] = 'Please select a valid payment method.';
        }

        // Check that total payments do not exceed the invoice amount.
        if (
            $invoiceId > 0 &&
            !isset($errors['invoice_id']) &&
            !isset($errors['amount'])
        ) {
            $stmt = $this->db->prepare(
                'SELECT
                    i.total_amount,
                    COALESCE(SUM(p.amount), 0) AS paid_total
                FROM invoices i
                LEFT JOIN payments p
                    ON p.invoice_id = i.id
                    AND p.id != ?
                WHERE i.id = ?
                GROUP BY i.id, i.total_amount'
            );

            $stmt->execute([$id ?? 0, $invoiceId]);
            $invoice = $stmt->fetch();

            if ($invoice) {
                $remaining = (float) $invoice['total_amount']
                    - (float) $invoice['paid_total'];

                if ((float) $amount > $remaining) {
                    $errors['amount'] = 'Payment amount cannot exceed the remaining invoice balance.';
                }
            }
        }

        return $errors;
    }
}
