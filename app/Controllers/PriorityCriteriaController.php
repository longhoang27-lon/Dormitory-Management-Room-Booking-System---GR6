<?php
/**
 * PriorityCriteriaController (Module 3 - Viet).
 * Full CRUD for priority_criteria (admin only).
 */
class PriorityCriteriaController extends Controller
{
    private PriorityCriteria $criteria;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->criteria = new PriorityCriteria();
    }

    public function index(): void
    {
        $keyword      = trim($_GET['q'] ?? '');
        $activeFilter = trim($_GET['is_active'] ?? '');

        $this->view('priority_criteria/index', [
            'title'        => 'Priority Criteria',
            'criteriaList' => $this->criteria->allFiltered($keyword, $activeFilter),
            'keyword'      => $keyword,
            'activeFilter' => $activeFilter,
        ]);
    }

    public function create(): void
    {
        $data   = ['is_active' => 1];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData();
            $errors = $this->criteria->validate($data);

            if (empty($errors)) {
                try {
                    $this->criteria->create($data);
                    flash('success', 'Priority criterion added.');
                    $this->redirect('/priority-criteria');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['criteria_code'] = 'This criteria code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('priority_criteria/form', [
            'title'  => 'Add Priority Criterion',
            'action' => url('/priority-criteria/create'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id   = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $item = $this->criteria->find($id);
        if ($item === null) {
            flash('error', 'Priority criterion not found.');
            $this->redirect('/priority-criteria');
        }

        $data   = $item;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data   = $this->formData() + ['id' => $id];
            $errors = $this->criteria->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->criteria->update($id, $data);
                    flash('success', 'Priority criterion updated.');
                    $this->redirect('/priority-criteria');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['criteria_code'] = 'This criteria code already exists.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('priority_criteria/form', [
            'title'  => 'Edit Priority Criterion',
            'action' => url('/priority-criteria/edit'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->criteria->delete($id)) {
                flash('success', 'Priority criterion deleted.');
            } else {
                flash('error', 'Priority criterion not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this priority criterion is used by existing room applications. Set it to Inactive instead.');
            } else {
                throw $e;
            }
        }
        $this->redirect('/priority-criteria');
    }

    private function formData(): array
    {
        $desc = trim($_POST['description'] ?? '');
        return [
            'criteria_code' => strtoupper(trim($_POST['criteria_code'] ?? '')),
            'criteria_name' => trim($_POST['criteria_name'] ?? ''),
            'points'        => trim((string) ($_POST['points'] ?? '')),
            'description'   => $desc === '' ? null : $desc,
            'is_active'     => (string) ($_POST['is_active'] ?? '1'),
        ];
    }
}
