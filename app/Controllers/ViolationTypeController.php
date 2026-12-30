
<?php
/**
 * ViolationTypeController - CRUD for violation types.
 */
class ViolationTypeController extends Controller
{
    private ViolationType $violationTypes;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->violationTypes = new ViolationType();
    }

    public function index(): void
    {
        $this->view('violation_types/index', [
            'violationTypes' => $this->violationTypes->all(),
        ]);
    }

    public function create(): void
    {
        $data = [
            'violation_code' => '',
            'violation_name' => '',
            'points' => '',
            'description' => '',
            'is_active' => 1,
        ];

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->violationTypes->validate($data);

            if (empty($errors)) {
                try {
                    $this->violationTypes->create($data);

                    flash('success', 'Violation type added.');
                    $this->redirect('/violation-types');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['violation_code'] = 'This violation code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('violation_types/form', [
            'title' => 'Add violation type',
            'action' => url('/violation-types/create'),
            'data' => $data,
            'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id = (int) (
            $_SERVER['REQUEST_METHOD'] === 'POST'
                ? $this->postId()
                : ($_GET['id'] ?? 0)
        );

        $violationType = $this->violationTypes->find($id);

        if ($violationType === null) {
            flash('error', 'Violation type not found.');
            $this->redirect('/violation-types');
        }

        $data = $violationType;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData() + ['id' => $id];
            $errors = $this->violationTypes->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->violationTypes->update($id, $data);

                    flash('success', 'Violation type updated.');
                    $this->redirect('/violation-types');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['violation_code'] = 'This violation code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('violation_types/form', [
            'title' => 'Edit violation type',
            'action' => url('/violation-types/edit'),
            'data' => $data,
            'errors' => $errors,
        ]);
    }

    public function toggle(): void
    {
        csrf_check();

        $id = $this->postId();
        $violationType = $this->violationTypes->find($id);

        if ($violationType === null) {
            flash('error', 'Violation type not found.');
            $this->redirect('/violation-types');
        }

        $newStatus = (int) $violationType['is_active'] === 1 ? 0 : 1;

        $this->violationTypes->update($id, [
            'is_active' => $newStatus,
        ]);

        flash(
            'success',
            $newStatus === 1
                ? 'Violation type activated.'
                : 'Violation type deactivated.'
        );

        $this->redirect('/violation-types');
    }

    public function delete(): void
    {
        csrf_check();

        $id = $this->postId();
        $violationType = $this->violationTypes->find($id);

        if ($violationType === null) {
            flash('error', 'Violation type not found.');
            $this->redirect('/violation-types');
        }

        try {
            $this->violationTypes->delete($id);

            flash('success', 'Violation type deleted.');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash(
                    'error',
                    'Loại vi phạm đã có biên bản, hãy chuyển Inactive thay vì xoá'
                );
            } else {
                throw $e;
            }
        }

        $this->redirect('/violation-types');
    }

    private function formData(): array
    {
        return [
            'violation_code' => strtoupper(trim($_POST['violation_code'] ?? '')),
            'violation_name' => trim($_POST['violation_name'] ?? ''),
            'points' => trim($_POST['points'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'is_active' => $_POST['is_active'] ?? '1',
        ];
    }
}
