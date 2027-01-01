<?php
/**
 * RegistrationPeriodController (Module 3 - Viet).
 * Full CRUD for registration_periods (admin only).
 */
class RegistrationPeriodController extends Controller
{
    private RegistrationPeriod $periods;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->periods = new RegistrationPeriod();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $status  = trim($_GET['status'] ?? '');

        $this->view('registration_periods/index', [
            'title'   => 'Registration Periods',
            'periods' => $this->periods->allFiltered($keyword, $status),
            'keyword' => $keyword,
            'status'  => $status,
        ]);
    }

    public function create(): void
    {
        $data   = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData();
            $errors = $this->periods->validate($data);

            if (empty($errors)) {
                try {
                    $this->periods->create($data);
                    flash('success', 'Registration period added.');
                    $this->redirect('/registration-periods');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['period_code'] = 'This period code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('registration_periods/form', [
            'title'  => 'Add Registration Period',
            'action' => url('/registration-periods/create'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id     = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $period = $this->periods->find($id);
        if ($period === null) {
            flash('error', 'Registration period not found.');
            $this->redirect('/registration-periods');
        }

        $data   = $period;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData() + ['id' => $id];
            $errors = $this->periods->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->periods->update($id, $data);
                    flash('success', 'Registration period updated.');
                    $this->redirect('/registration-periods');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['period_code'] = 'This period code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('registration_periods/form', [
            'title'  => 'Edit Registration Period',
            'action' => url('/registration-periods/edit'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->periods->delete($id)) {
                flash('success', 'Registration period deleted.');
            } else {
                flash('error', 'Registration period not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this registration period already has room applications.');
            } else {
                throw $e;
            }
        }
        $this->redirect('/registration-periods');
    }

    private function formData(): array
    {
        return [
            'period_code'   => trim($_POST['period_code'] ?? ''),
            'period_name'   => trim($_POST['period_name'] ?? ''),
            'academic_year' => trim($_POST['academic_year'] ?? ''),
            'semester'      => $_POST['semester'] ?? '',
            'open_at'       => RegistrationPeriod::normalizeDateTime($_POST['open_at'] ?? ''),
            'close_at'      => RegistrationPeriod::normalizeDateTime($_POST['close_at'] ?? ''),
            'status'        => $_POST['status'] ?? 'closed',
        ];
    }
}
