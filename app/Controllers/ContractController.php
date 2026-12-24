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

    // Bonus (Phase 5): Export filtered contracts to Excel-compatible UTF-8 CSV
    public function export(): void
    {
        $keyword   = trim($_GET['q'] ?? '');
        $status    = trim($_GET['status'] ?? '');
        $contracts = $this->contracts->allWithDetails($keyword, $status);

        $filename = 'contracts_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM so Microsoft Excel displays Vietnamese characters correctly
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Contract Code', 'Student Code', 'Student Name', 'Gender',
            'Building', 'Room', 'Bed #', 'Room Type',
            'Start Date', 'End Date', 'Monthly Fee (VND)', 'Status', 'Check Records',
        ]);

        $safeCsv = static function ($value): string {
            $str = (string) ($value ?? '');
            // Guard against CSV formula injection in Excel (=, +, -, @)
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        foreach ($contracts as $c) {
            fputcsv($out, [
                $safeCsv($c['contract_code']),
                $safeCsv($c['student_code']),
                $safeCsv($c['student_name']),
                $safeCsv($c['student_gender']),
                $safeCsv($c['building_code']),
                $safeCsv($c['room_number']),
                (int) $c['bed_number'],
                $safeCsv($c['room_type_name']),
                $safeCsv($c['start_date']),
                $safeCsv($c['end_date']),
                number_format((float) $c['monthly_fee'], 2, '.', ''),
                $safeCsv($c['status']),
                (int) $c['check_count'],
            ]);
        }

        fclose($out);
        exit;
    }

    // Bonus (Phase 5): Printable / Save-as-PDF Dormitory Contract sheet
    public function printContract(): void
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $contract = $this->contracts->findWithDetails($id);
        if ($contract === null) {
            flash('error', 'Contract not found.');
            $this->redirect('/contracts');
        }

        $this->view('contracts/print', [
            'title'        => 'Contract ' . $contract['contract_code'],
            'contract'     => $contract,
            'checkRecords' => $this->contracts->getCheckRecordsForContract($id),
        ]);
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
