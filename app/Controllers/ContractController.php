<?php
/**
 * ContractController (Module 3 - Viet).
 * Full CRUD for contracts adapted from Midterm (dormitory_24070651),
 * strictly matching database.sql columns and keeping beds/rooms synced.
 */
class ContractController extends Controller
{
    private Contract $contracts;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->contracts = new Contract();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $status  = trim($_GET['status'] ?? '');

        $this->view('contracts/index', [
            'title'     => 'Contracts',
            'contracts' => $this->contracts->allWithDetails($keyword, $status),
            'summary'   => $this->contracts->getSummaryStats(),
            'keyword'   => $keyword,
            'status'    => $status,
        ]);
    }

    public function create(): void
    {
        $data = [
            'contract_code' => $this->contracts->suggestNextCode(),
            'start_date'    => date('Y-m-d'),
            'end_date'      => date('Y-m-d', strtotime('+5 months')),
            'status'        => 'active',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData();
            $errors = $this->contracts->validate($data);

            if (empty($errors)) {
                try {
                    $this->contracts->createWithBedSync($data);
                    flash('success', 'Contract added.');
                    $this->redirect('/contracts');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['contract_code'] = 'This contract code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('contracts/form', [
            'title'    => 'Add Contract',
            'action'   => url('/contracts/create'),
            'data'     => $data,
            'errors'   => $errors,
            'students' => $this->contracts->getStudents(),
            'beds'     => $this->contracts->getBedsForForm(),
        ]);
    }

    public function edit(): void
    {
        $id       = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $contract = $this->contracts->find($id);
        if ($contract === null) {
            flash('error', 'Contract not found.');
            $this->redirect('/contracts');
        }

        $data   = $contract;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData() + ['id' => $id];
            $errors = $this->contracts->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->contracts->updateWithBedSync($id, $data);
                    flash('success', 'Contract updated.');
                    $this->redirect('/contracts');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['contract_code'] = 'This contract code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('contracts/form', [
            'title'    => 'Edit Contract',
            'action'   => url('/contracts/edit'),
            'data'     => $data,
            'errors'   => $errors,
            'students' => $this->contracts->getStudents(),
            'beds'     => $this->contracts->getBedsForForm($id),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->contracts->deleteWithBedSync($id)) {
                flash('success', 'Contract deleted.');
            } else {
                flash('error', 'Contract not found.');
            }
        } catch (PDOException $e) {
            // 1451 = invoices still point to this contract (FK ON DELETE RESTRICT)
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this contract still has invoices linked to it.');
            } else {
                throw $e;
            }
        }
        $this->redirect('/contracts');
    }

    private function formData(): array
    {
        return [
            'contract_code' => trim($_POST['contract_code'] ?? ''),
            'student_id'    => (int) ($_POST['student_id'] ?? 0),
            'bed_id'        => (int) ($_POST['bed_id'] ?? 0),
            'start_date'    => trim($_POST['start_date'] ?? ''),
            'end_date'      => trim($_POST['end_date'] ?? ''),
            'monthly_fee'   => trim((string) ($_POST['monthly_fee'] ?? '')),
            'status'        => $_POST['status'] ?? 'active',
        ];
    }
}
