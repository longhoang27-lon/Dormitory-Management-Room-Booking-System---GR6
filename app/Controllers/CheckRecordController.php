<?php
/**
 * CheckRecordController (Module 3 - Viet).
 * Full CRUD for check_records (check-in / check-out history linked to contracts).
 */
class CheckRecordController extends Controller
{
    private CheckRecord $records;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->records = new CheckRecord();
    }

    public function index(): void
    {
        $keyword    = trim($_GET['q'] ?? '');
        $recordType = trim($_GET['record_type'] ?? '');
        $contractId = (int) ($_GET['contract_id'] ?? 0);

        $this->view('check_records/index', [
            'title'      => 'Check-in / Check-out Records',
            'records'    => $this->records->allWithDetails($keyword, $recordType, $contractId),
            'contracts'  => $this->records->getContracts(),
            'keyword'    => $keyword,
            'recordType' => $recordType,
            'contractId' => $contractId,
        ]);
    }

    public function create(): void
    {
        $data = [
            'contract_id' => (int) ($_GET['contract_id'] ?? 0),
            'record_type' => 'check_in',
            'record_date' => date('Y-m-d H:i:s'),
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData();
            $errors = $this->records->validate($data);

            if (empty($errors)) {
                $this->records->create($data);
                flash('success', 'Check record added.');
                $this->redirect('/check-records');
            }
        }

        $this->view('check_records/form', [
            'title'     => 'Add Check Record',
            'action'    => url('/check-records/create'),
            'data'      => $data,
            'errors'    => $errors,
            'contracts' => $this->records->getContracts(),
        ]);
    }

    public function edit(): void
    {
        $id     = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $record = $this->records->find($id);
        if ($record === null) {
            flash('error', 'Check record not found.');
            $this->redirect('/check-records');
        }

        $data   = $record;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData() + ['id' => $id];
            $errors = $this->records->validate($data, $id);

            if (empty($errors)) {
                $this->records->update($id, $data);
                flash('success', 'Check record updated.');
                $this->redirect('/check-records');
            }
        }

        $this->view('check_records/form', [
            'title'     => 'Edit Check Record',
            'action'    => url('/check-records/edit'),
            'data'      => $data,
            'errors'    => $errors,
            'contracts' => $this->records->getContracts(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        if ($this->records->delete($id)) {
            flash('success', 'Check record deleted.');
        } else {
            flash('error', 'Check record not found.');
        }
        $this->redirect('/check-records');
    }

    private function formData(): array
    {
        $note = trim($_POST['note'] ?? '');
        return [
            'contract_id' => (int) ($_POST['contract_id'] ?? 0),
            'record_type' => $_POST['record_type'] ?? '',
            'record_date' => RegistrationPeriod::normalizeDateTime($_POST['record_date'] ?? ''),
            'note'        => $note === '' ? null : $note,
        ];
    }
}
