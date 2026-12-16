<?php
/**
 * StudentController - SAMPLE full CRUD for the whole group.
 * Routes (see public/index.php):
 *   GET  /students          index()   list + search
 *   GET  /students/create   create()  empty form
 *   POST /students/create   create()  validate + insert
 *   GET  /students/edit     edit()    form filled with ?id=
 *   POST /students/edit     edit()    validate + update
 *   POST /students/delete   delete()  delete (POST only, never a GET link)
 * Only the admin role may use these pages.
 */
class StudentController extends Controller
{
    private Student $students;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->students = new Student();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('students/index', [
            'students' => $this->students->allWithFaculty($keyword),
            'keyword'  => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->students->validate($data);

            if (empty($errors)) {
                $this->students->create($data);
                flash('success', 'Student added.');
                $this->redirect('/students');
            }
            // errors: fall through and show the form again with the typed values
        }

        $this->view('students/form', [
            'title'     => 'Add student',
            'action'    => url('/students/create'),
            'data'      => $data,
            'errors'    => $errors,
            'faculties' => (new Faculty())->all('faculty_name'),
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $student = $this->students->find($id);
        if ($student === null) {
            flash('error', 'Student not found.');
            $this->redirect('/students');
        }

        $data = $student;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['id' => $id];
            $errors = $this->students->validate($data, $id); // $id: ignore itself in UNIQUE checks

            if (empty($errors)) {
                $this->students->update($id, $data);
                flash('success', 'Student updated.');
                $this->redirect('/students');
            }
        }

        $this->view('students/form', [
            'title'     => 'Edit student',
            'action'    => url('/students/edit'),
            'data'      => $data,
            'errors'    => $errors,
            'faculties' => (new Faculty())->all('faculty_name'),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->students->delete($id)) {
                flash('success', 'Student deleted.');
            } else {
                flash('error', 'Student not found.'); // wrong or already deleted id
            }
        } catch (PDOException $e) {
            // 1451 = a child row still points here (FK ON DELETE RESTRICT)
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this student still has contracts, applications or violations.');
            } else {
                throw $e; // other errors go to the 500 page
            }
        }
        $this->redirect('/students');
    }

    // Read only the fields this form owns (never trust the whole $_POST)
    private function formData(): array
    {
        return [
            'student_code'  => trim($_POST['student_code'] ?? ''),
            'full_name'     => trim($_POST['full_name'] ?? ''),
            'gender'        => $_POST['gender'] ?? '',
            'date_of_birth' => $_POST['date_of_birth'] ?? '',
            'email'         => trim($_POST['email'] ?? ''),
            'phone'         => trim($_POST['phone'] ?? '') ?: null,
            'faculty_id'    => (int) ($_POST['faculty_id'] ?? 0),
            'intake_year'   => (int) ($_POST['intake_year'] ?? 0),
            'status'        => $_POST['status'] ?? '',
        ];
    }
}
