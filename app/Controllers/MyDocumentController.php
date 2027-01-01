<?php
/**
 * MyDocumentController - "My documents" for the STUDENT role.
 * A student sees only his/her own papers, hands in a new one (always pending)
 * and can take back a paper that is still pending. Approve / reject stay admin-only.
 * Routes (see public/index.php):
 *   GET  /my/documents         index()   own list + hand-in form
 *   POST /my/documents/create  create()  validate + insert (pending, today's date)
 *   POST /my/documents/delete  delete()  delete own PENDING document
 */
class MyDocumentController extends Controller
{
    private StudentDocument $documents;
    private ?array $student;

    public function __construct()
    {
        Auth::requireRole('student');
        $this->documents = new StudentDocument();
        // The student row comes from the logged-in account, never from the form
        $this->student = (new Student())->findByUserId(Auth::user()['id']);
    }

    public function index(): void
    {
        $this->showPage([], []);
    }

    public function create(): void
    {
        csrf_check();
        $this->requireProfile();

        $data = [
            'student_id'     => (int) $this->student['id'],  // own id, ignores any posted student_id
            'document_type'  => $_POST['document_type'] ?? '',
            'file_name'      => trim($_POST['file_name'] ?? ''),
            'submitted_date' => date('Y-m-d'),               // handed in today
            'note'           => null,                        // note is for the admin's reason
        ];
        $errors = $this->documents->validate($data);

        if (empty($errors)) {
            $this->documents->create($data); // status uses the DB default 'pending'
            flash('success', 'Document handed in. Please wait for the office to check it.');
            $this->redirect('/my/documents');
        }

        $this->showPage($data, $errors);
    }

    public function delete(): void
    {
        csrf_check();
        $this->requireProfile();

        if ($this->documents->deleteOwnPending($this->postId(), (int) $this->student['id'])) {
            flash('success', 'Document removed.');
        } else {
            flash('error', 'You can only remove your own pending documents.');
        }
        $this->redirect('/my/documents');
    }

    private function requireProfile(): void
    {
        if ($this->student === null) {
            flash('error', 'Your account is not linked to a student profile yet.');
            $this->redirect('/');
        }
    }

    private function showPage(array $data, array $errors): void
    {
        $this->view('my_documents/index', [
            'title'     => 'My documents',
            'student'   => $this->student,
            'documents' => $this->student ? $this->documents->allByStudent((int) $this->student['id']) : [],
            'data'      => $data,
            'errors'    => $errors,
        ]);
    }
}
