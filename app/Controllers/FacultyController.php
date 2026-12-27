<?php
/**
 * FacultyController - CRUD for table "faculties". Admin only.
 * FacultyController - CRUD bảng "faculties". Chỉ admin dùng.
 * Routes / Các route: GET /faculties, GET|POST /faculties/create, GET|POST /faculties/edit, POST /faculties/delete
 */
class FacultyController extends Controller
{
    private Faculty $faculties;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->faculties = new Faculty();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('faculties/index', [
            'faculties' => $this->faculties->allWithStudentCount($keyword),
            'keyword'   => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->faculties->validate($data);

            if (empty($errors)) {
                $this->faculties->create($data);
                flash('success', 'Faculty added.');
                $this->redirect('/faculties');
            }
        }

        $this->view('faculties/form', [
            'title' => 'Add faculty', 'action' => url('/faculties/create'),
            'data' => $data, 'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $faculty = $this->faculties->find($id);
        if ($faculty === null) {
            flash('error', 'Faculty not found.');
            $this->redirect('/faculties');
        }

        $data = $faculty;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['id' => $id];
            $errors = $this->faculties->validate($data, $id);

            if (empty($errors)) {
                $this->faculties->update($id, $data);
                flash('success', 'Faculty updated.');
                $this->redirect('/faculties');
            }
        }

        $this->view('faculties/form', [
            'title' => 'Edit faculty', 'action' => url('/faculties/edit'),
            'data' => $data, 'errors' => $errors,
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        try {
            if ($this->faculties->delete($this->postId())) {
                flash('success', 'Faculty deleted.');
            } else {
                flash('error', 'Faculty not found.');
            }
        } catch (PDOException $e) {
            // 1451 = students still belong to this faculty (students.faculty_id is ON DELETE RESTRICT)
            // 1451 = còn sinh viên thuộc khoa này (students.faculty_id để ON DELETE RESTRICT)
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: some students still belong to this faculty.');
            } else {
                throw $e;
            }
        }
        $this->redirect('/faculties');
    }

    // Read only the fields this form owns / Chỉ đọc các ô của form này
    private function formData(): array
    {
        return [
            'faculty_code' => strtoupper(trim($_POST['faculty_code'] ?? '')),
            'faculty_name' => trim($_POST['faculty_name'] ?? ''),
        ];
    }
}
