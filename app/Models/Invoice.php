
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
     * Generate monthly invoices automatically.
     */
   public function generateMonthlyInvoices(string $billingMonth, string $dueDate): array
{
    $monthDate = new DateTime($billingMonth);

    $lastDay = (clone $monthDate)
        ->modify('last day of this month')
        ->format('Y-m-d');

    $sql = 'SELECT
                c.id AS contract_id,
                c.contract_code,
                c.monthly_fee,
                b.room_id,
                e.current_reading - e.previous_reading AS electricity_usage,
                w.current_reading - w.previous_reading AS water_usage,
                CASE WHEN e.id IS NULL THEN 1 ELSE 0 END AS missing_electricity,
                CASE WHEN w.id IS NULL THEN 1 ELSE 0 END AS missing_water,
                eligible.contract_count
            FROM contracts c
            JOIN beds b
                ON b.bed_id = c.bed_id
            LEFT JOIN meter_readings e
                ON e.room_id = b.room_id
                AND e.meter_type = "electricity"
                AND e.reading_month = ?
            LEFT JOIN meter_readings w
                ON w.room_id = b.room_id
                AND w.meter_type = "water"
                AND w.reading_month = ?
            JOIN (
                SELECT
                    b.room_id,
                    COUNT(*) AS contract_count
                FROM contracts c
                JOIN beds b
                    ON b.bed_id = c.bed_id
                WHERE c.status IN ("active", "under_review")
                    AND c.start_date <= ?
                    AND c.end_date >= ?
                GROUP BY b.room_id
            ) eligible
                ON eligible.room_id = b.room_id
            WHERE c.status IN ("active", "under_review")
                AND c.start_date <= ?
                AND c.end_date >= ?
            ORDER BY c.id';

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        $billingMonth,
        $billingMonth,
        $lastDay,
        $billingMonth,
        $lastDay,
        $billingMonth,
    ]);

    $contracts = $stmt->fetchAll();

    $createdCount = 0;
    $alreadyExistsCount = 0;
    $skipped = [];

    $this->db->beginTransaction();

    try {
        foreach ($contracts as $contract) {
            $contractId = (int) $contract['contract_id'];

            // Check whether an invoice already exists.
            $check = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM invoices
                 WHERE contract_id = ?
                 AND billing_month = ?'
            );

            $check->execute([
                $contractId,
                $billingMonth,
            ]);

            if ((int) $check->fetchColumn() > 0) {
                $alreadyExistsCount++;
                continue;
            }

            // Identify missing meter readings.
            $missing = [];

            if ((int) $contract['missing_electricity'] === 1) {
                $missing[] = 'electricity';
            }

            if ((int) $contract['missing_water'] === 1) {
                $missing[] = 'water';
            }

            if (!empty($missing)) {
                $skipped[] = [
                    'contract_code' => $contract['contract_code'],
                    'room_id' => (int) $contract['room_id'],
                    'missing' => $missing,
                ];

                continue;
            }

            // Calculate electricity and water charges.
            $electricityFee =
                (float) $contract['electricity_usage'] * ELECTRICITY_PRICE;

            $waterFee =
                (float) $contract['water_usage'] * WATER_PRICE;

            // Split utility costs equally among eligible contracts.
            $utilityFee = round(
                ($electricityFee + $waterFee)
                / (int) $contract['contract_count']
            );

            // Add monthly room rent.
            $totalAmount = (float) $contract['monthly_fee'] + $utilityFee;

            // Generate invoice code.
            $invoiceCode = 'INV'
                . date('ym', strtotime($billingMonth))
                . '-'
                . $contractId;

            $insert = $this->db->prepare(
                'INSERT INTO invoices (
                    invoice_code,
                    contract_id,
                    billing_month,
                    total_amount,
                    due_date
                ) VALUES (?, ?, ?, ?, ?)'
            );

            $insert->execute([
                $invoiceCode,
                $contractId,
                $billingMonth,
                $totalAmount,
                $dueDate,
            ]);

            $createdCount++;
        }

        $this->db->commit();

        return [
            'created_count' => $createdCount,
            'already_exists_count' => $alreadyExistsCount,
            'eligible_count' => count($contracts),
            'skipped' => $skipped,
        ];
    } catch (Throwable $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        throw $e;
    }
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

        // Billing month must be the first day of the month.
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
            // Prevent total amount from being lower than payments already made.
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

        // Prevent duplicate invoice for the same contract and month.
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
