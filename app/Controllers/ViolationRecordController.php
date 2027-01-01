
<?php

/**
 * ViolationRecordController - CRUD for student violation records.
 */
class ViolationRecordController extends Controller
{
    private ViolationRecord $records;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->records = new ViolationRecord();
    }

    /**
     * Display all violation records.
     */
    public function index(): void
    {
        $this->view('violation_records/index', [
            'records' => $this->records->allWithDetails(),
        ]);
    }

    /**
     * Create a violation record.
     */
    public function create(): void
    {
        $data = [
            'student_id' => '',
            'violation_type_id' => '',
            'violation_date' => date('Y-m-d\TH:i'),
            'description' => '',
            'status' => 'recorded',
        ];

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->records->validate($data);

            if (empty($errors)) {
                $saveData = $data;
                $saveData['recorded_by'] = Auth::user()['id'];
                $saveData['violation_date'] = str_replace(
                    'T',
                    ' ',
                    $data['violation_date']
                ) . ':00';

                $this->records->create($saveData);

                // Recalculate points and update contract status.
                $this->records->syncContractStatusForStudent(
                    (int) $data['student_id']
                );

                flash('success', 'Violation record added.');
                $this->redirect('/violation-records');
            }
        }

        $this->view('violation_records/form', [
            'title' => 'Add violation record',
            'action' => url('/violation-records/create'),
            'data' => $data,
            'errors' => $errors,
            'students' => $this->records->getStudents(),
            'violationTypes' => $this->records->getActiveTypes(),
        ]);
    }

    /**
     * Edit a violation record.
     */
    public function edit(): void
    {
        $id = (int) (
            $_SERVER['REQUEST_METHOD'] === 'POST'
                ? $this->postId()
                : ($_GET['id'] ?? 0)
        );

        $record = $this->records->find($id);

        if ($record === null) {
            flash('error', 'Violation record not found.');
            $this->redirect('/violation-records');
        }

        $data = $record;
        $data['violation_date'] = date(
            'Y-m-d\TH:i',
            strtotime($record['violation_date'])
        );

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->records->validate($data, $id);

            if (empty($errors)) {
                // Keep the original student ID before updating.
                $oldStudentId = (int) $record['student_id'];

                $saveData = $data;
                $saveData['violation_date'] = str_replace(
                    'T',
                    ' ',
                    $data['violation_date']
                ) . ':00';

                $this->records->update($id, $saveData);

                // Synchronize the original student's contracts.
                $this->records->syncContractStatusForStudent(
                    $oldStudentId
                );

                // Synchronize the new student's contracts if changed.
                $newStudentId = (int) $data['student_id'];

                if ($newStudentId !== $oldStudentId) {
                    $this->records->syncContractStatusForStudent(
                        $newStudentId
                    );
                }

                flash('success', 'Violation record updated.');
                $this->redirect('/violation-records');
            }
        }

        $this->view('violation_records/form', [
            'title' => 'Edit violation record',
            'action' => url('/violation-records/edit'),
            'data' => $data,
            'errors' => $errors,
            'students' => $this->records->getStudents(),
            'violationTypes' => $this->records->getAllTypes(),
        ]);
    }

    /**
     * Delete a violation record.
     */
    public function delete(): void
    {
        csrf_check();

        $id = $this->postId();
        $record = $this->records->find($id);

        if ($record === null) {
            flash('error', 'Violation record not found.');
            $this->redirect('/violation-records');
        }

        try {
            // Save the student ID before deleting the record.
            $studentId = (int) $record['student_id'];

            $this->records->delete($id);

            // Recalculate points after deletion.
            $this->records->syncContractStatusForStudent(
                $studentId
            );

            flash('success', 'Violation record deleted.');
        } catch (PDOException $e) {
            flash(
                'error',
                'Cannot delete this violation record because it is being used elsewhere.'
            );
        }

        $this->redirect('/violation-records');
    }

    /**
     * Collect form data.
     */
    private function formData(): array
    {
        return [
            'student_id' => (int) ($_POST['student_id'] ?? 0),
            'violation_type_id' => (int) ($_POST['violation_type_id'] ?? 0),
            'violation_date' => trim($_POST['violation_date'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'status' => trim($_POST['status'] ?? 'recorded'),
        ];
    }
}
