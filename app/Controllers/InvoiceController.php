
<?php

/**
 * InvoiceController - CRUD for invoices.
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
