
<?php

/**
 * InvoiceController - CRUD and monthly invoice generation.
 */
class InvoiceController extends Controller
{
    private Invoice $invoices;
    private Payment $payments;

    public function __construct()
    {
        Auth::requireRole('admin');

        $this->invoices = new Invoice();
        $this->payments = new Payment();
    }

    // Display all invoices
    public function index(): void
    {
        $this->view('invoices/index', [
            'invoices' => $this->invoices->allWithContract(),
        ]);
    }

    // Generate monthly invoices automatically
    public function generate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/invoices');
        }

        csrf_check();

        $billingMonthInput = trim($_POST['billing_month'] ?? '');
        $dueDate = trim($_POST['due_date'] ?? '');

        // Convert YYYY-MM from the month input to YYYY-MM-01
        $monthDate = DateTime::createFromFormat(
            '!Y-m-d',
            $billingMonthInput . '-01'
        );

        if (
            !$monthDate ||
            $monthDate->format('Y-m') !== $billingMonthInput
        ) {
            flash('error', 'Please select a valid billing month.');
            $this->redirect('/invoices');
        }

        $billingMonth = $monthDate->format('Y-m-d');

        // Validate due date
        $dueDateObject = DateTime::createFromFormat('!Y-m-d', $dueDate);

        if (
            !$dueDateObject ||
            $dueDateObject->format('Y-m-d') !== $dueDate
        ) {
            flash('error', 'Please enter a valid due date.');
            $this->redirect('/invoices');
        }

        if ($dueDateObject < $monthDate) {
            flash('error', 'Due date cannot be earlier than the billing month.');
            $this->redirect('/invoices');
        }

        
try {
    $result = $this->invoices->generateMonthlyInvoices(
        $billingMonth,
        $dueDate
    );

    $createdCount = $result['created_count'];
    $skipped = $result['skipped'];
    $alreadyExistsCount = $result['already_exists_count'];

    if ($createdCount > 0) {
        flash(
            'success',
            $createdCount . ' invoice(s) generated successfully.'
        );
    }

    if (!empty($skipped)) {
        $messages = [];

        foreach ($skipped as $item) {
            $missing = implode(' and ', $item['missing']);

            $messages[] = 'Contract ' . $item['contract_code']
                . ': Room ' . $item['room_id']
                . ' has no ' . $missing
                . ' reading for this month.';
        }

        flash(
            'error',
            count($skipped) . ' contract(s) skipped: '
            . implode(' ', $messages)
        );
    }

    if (
        $createdCount === 0 &&
        empty($skipped) &&
        $alreadyExistsCount > 0
    ) {
        flash(
            'error',
            'No new invoices generated. All eligible contracts already have invoices for this month.'
        );
    }

    if (
        $createdCount === 0 &&
        empty($skipped) &&
        $alreadyExistsCount === 0
    ) {
        flash(
            'error',
            'No eligible contracts found for this billing month.'
        );
    }
} catch (PDOException $e) {
    flash('error', 'Unable to generate invoices. Please check the database information.');
    error_log($e->getMessage());
} catch (Throwable $e) {
    flash('error', 'An unexpected error occurred while generating invoices.');
    error_log($e->getMessage());
}


        $this->redirect('/invoices');
    }

    // Add a new invoice
    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->invoices->validate($data);

            if (empty($errors)) {
                try {
                    // New invoices use the database default status: unpaid
                    $this->invoices->create($data);

                    flash('success', 'Invoice added.');
                    $this->redirect('/invoices');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['invoice_code'] =
                            'Invoice code or contract billing month already exists.';
                    } elseif (($e->errorInfo[1] ?? 0) == 1452) {
                        $errors['contract_id'] =
                            'The selected contract does not exist.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('invoices/form', [
            'title'     => 'Add invoice',
            'action'    => url('/invoices/create'),
            'data'      => $data,
            'errors'    => $errors,
            'contracts' => $this->invoices->getContracts(),
        ]);
    }

    // Edit an existing invoice
    public function edit(): void
    {
        $id = (int) (
            $_SERVER['REQUEST_METHOD'] === 'POST'
                ? $this->postId()
                : ($_GET['id'] ?? 0)
        );

        $invoice = $this->invoices->find($id);

        if ($invoice === null) {
            flash('error', 'Invoice not found.');
            $this->redirect('/invoices');
        }

        $data = $invoice;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData() + ['id' => $id];
            $errors = $this->invoices->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->invoices->update($id, $data);

                    // Recalculate invoice status after editing
                    $this->payments->syncInvoiceStatus($id);

                    flash('success', 'Invoice updated.');
                    $this->redirect('/invoices');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['invoice_code'] =
                            'Invoice code or contract billing month already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('invoices/form', [
            'title'     => 'Edit invoice',
            'action'    => url('/invoices/edit'),
            'data'      => $data,
            'errors'    => $errors,
            'contracts' => $this->invoices->getContracts(),
        ]);
    }

    // Delete an invoice (POST only)
    public function delete(): void
    {
        csrf_check();

        $id = $this->postId();

        try {
            if ($this->invoices->delete($id)) {
                flash('success', 'Invoice deleted.');
            } else {
                flash('error', 'Invoice not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash(
                    'error',
                    'Cannot delete this invoice because it has related payments.'
                );
            } else {
                throw $e;
            }
        }

        $this->redirect('/invoices');
    }

    // Read only fields belonging to this form
    private function formData(): array
    {
        return [
            'invoice_code'  => trim($_POST['invoice_code'] ?? ''),
            'contract_id'   => (int) ($_POST['contract_id'] ?? 0),
            'billing_month' => trim($_POST['billing_month'] ?? ''),
            'total_amount'  => trim($_POST['total_amount'] ?? ''),
            'due_date'      => trim($_POST['due_date'] ?? ''),
        ];
    }
}
