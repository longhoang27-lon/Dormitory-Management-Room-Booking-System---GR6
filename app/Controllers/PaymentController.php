
<?php
/**
 * PaymentController - CRUD for payments.
 */
class PaymentController extends Controller
{
    private Payment $payments;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->payments = new Payment();
    }

    public function index(): void
    {
        $this->view('payments/index', [
            'payments' => $this->payments->allWithInvoice(),
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->payments->validate($data);

            if (empty($errors)) {
                try {
                    $this->payments->create($data);

                    // Update the related invoice status.
                    $this->payments->syncInvoiceStatus(
                        (int) $data['invoice_id']
                    );

                    flash('success', 'Payment added.');
                    $this->redirect('/payments');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1452) {
                        $errors['invoice_id'] = 'The selected invoice does not exist.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('payments/form', [
            'title' => 'Add payment',
            'action' => url('/payments/create'),
            'data' => $data,
            'errors' => $errors,
            'invoices' => $this->payments->getInvoices(),
        ]);
    }

    public function edit(): void
    {
        $id = (int) (
            $_SERVER['REQUEST_METHOD'] === 'POST'
                ? $this->postId()
                : ($_GET['id'] ?? 0)
        );

        $payment = $this->payments->find($id);

        if ($payment === null) {
            flash('error', 'Payment not found.');
            $this->redirect('/payments');
        }

        $data = $payment;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData() + ['id' => $id];
            $errors = $this->payments->validate($data, $id);

            if (empty($errors)) {
                try {
                    // Remember the old invoice before updating.
                    $oldInvoiceId = (int) $payment['invoice_id'];
                    $newInvoiceId = (int) $data['invoice_id'];

                    $this->payments->update($id, $data);

                    // Recalculate the old invoice status.
                    $this->payments->syncInvoiceStatus($oldInvoiceId);

                    // Also recalculate the new invoice if it changed.
                    if ($newInvoiceId !== $oldInvoiceId) {
                        $this->payments->syncInvoiceStatus($newInvoiceId);
                    }

                    flash('success', 'Payment updated.');
                    $this->redirect('/payments');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1452) {
                        $errors['invoice_id'] = 'The selected invoice does not exist.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('payments/form', [
            'title' => 'Edit payment',
            'action' => url('/payments/edit'),
            'data' => $data,
            'errors' => $errors,
            'invoices' => $this->payments->getInvoices(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();

        $id = $this->postId();

        // Get the invoice ID before deleting the payment.
        $payment = $this->payments->find($id);

        if ($payment === null) {
            flash('error', 'Payment not found.');
            $this->redirect('/payments');
        }

        $invoiceId = (int) $payment['invoice_id'];

        if ($this->payments->delete($id)) {
            // Recalculate invoice status after deletion.
            $this->payments->syncInvoiceStatus($invoiceId);

            flash('success', 'Payment deleted.');
        } else {
            flash('error', 'Payment not found.');
        }

        $this->redirect('/payments');
    }

    private function formData(): array
    {
        return [
            'invoice_id' => (int) ($_POST['invoice_id'] ?? 0),
            'amount' => trim($_POST['amount'] ?? ''),
            'paid_at' => str_replace('T', ' ', trim($_POST['paid_at'] ?? '')),
            'method' => $_POST['method'] ?? '',
        ];
    }
}
