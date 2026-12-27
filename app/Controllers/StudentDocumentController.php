<?php
/**
 * StudentDocumentController - CRUD + approve / reject for "student_documents". Admin only.
 * StudentDocumentController - CRUD + duyệt / từ chối cho "student_documents". Chỉ admin dùng.
 * Routes (see public/index.php) / Các route (xem public/index.php):
 *   GET  /documents          index()    list, search, status filter / danh sách, tìm, lọc
 *   GET  /documents/create   create()   empty form                  / form trống
 *   POST /documents/create   create()   validate + insert (pending) / kiểm tra + thêm (pending)
 *   GET  /documents/edit     edit()     form, PENDING only          / form, chỉ khi pending
 *   POST /documents/edit     edit()     validate + update           / kiểm tra + cập nhật
 *   POST /documents/delete   delete()   delete                      / xoá
 *   POST /documents/approve  approve()  pending -> approved         / duyệt
 *   POST /documents/reject   reject()   pending -> rejected + reason / từ chối + lý do
 * Every change is a POST with csrf_check(), never a GET link.
 * Mọi thay đổi đều là POST có csrf_check(), không bao giờ dùng link GET.
 */
class StudentDocumentController extends Controller
{
    private StudentDocument $documents;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->documents = new StudentDocument();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? '';
        $this->view('documents/index', [
            'documents' => $this->documents->allWithStudent($keyword, $status),
            'keyword'   => $keyword,
            'status'    => $status,
        ]);
    }

    public function create(): void
    {
        $data = ['submitted_date' => date('Y-m-d')];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->documents->validate($data);

            if (empty($errors)) {
                // status is not sent, so MySQL uses its DEFAULT 'pending'
                // không gửi status, nên MySQL dùng giá trị mặc định 'pending'
                $this->documents->create($data);
                flash('success', 'Document added (pending).');
                $this->redirect('/documents');
            }
        }

        $this->showForm('Add document', '/documents/create', $data, $errors);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $doc = $this->documents->find($id);
        if ($doc === null) {
            flash('error', 'Document not found.');
            $this->redirect('/documents');
        }
        // A decided document is a record of the decision: edit only while pending.
        // Giấy tờ đã duyệt / từ chối là bằng chứng của quyết định: chỉ sửa khi còn pending.
        if ($doc['status'] !== 'pending') {
            flash('error', 'Only pending documents can be edited. Add a new document instead.');
            $this->redirect('/documents');
        }

        $data = $doc;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['id' => $id];
            $errors = $this->documents->validate($data, $id);

            if (empty($errors)) {
                $this->documents->update($id, $data);
                flash('success', 'Document updated.');
                $this->redirect('/documents');
            }
        }

        $this->showForm('Edit document', '/documents/edit', $data, $errors);
    }

    public function delete(): void
    {
        csrf_check();
        // room_applications.proof_document_id uses ON DELETE SET NULL:
        // an application that used this paper as proof only loses the link.
        // room_applications.proof_document_id để ON DELETE SET NULL:
        // đơn nào dùng giấy tờ này làm minh chứng chỉ mất liên kết.
        if ($this->documents->delete($this->postId())) {
            flash('success', 'Document deleted.');
        } else {
            flash('error', 'Document not found.');
        }
        $this->redirect('/documents');
    }

    public function approve(): void
    {
        csrf_check();
        if ($this->documents->approve($this->postId())) {
            flash('success', 'Document approved.');
        } else {
            flash('error', 'Only pending documents can be approved.');
        }
        $this->redirect('/documents');
    }

    public function reject(): void
    {
        csrf_check();
        $reason = trim($_POST['reason'] ?? '');
        // A reason is required, so the student knows what to fix
        // Bắt buộc ghi lý do, để sinh viên biết phải sửa gì
        if ($reason === '' || mb_strlen($reason) > 255) {
            flash('error', 'Please write a reason for rejecting (max 255 characters).');
        } elseif ($this->documents->reject($this->postId(), $reason)) {
            flash('success', 'Document rejected.');
        } else {
            flash('error', 'Only pending documents can be rejected.');
        }
        $this->redirect('/documents');
    }

    private function showForm(string $title, string $path, array $data, array $errors): void
    {
        $this->view('documents/form', [
            'title'    => $title,
            'action'   => url($path),
            'data'     => $data,
            'errors'   => $errors,
            'students' => (new Student())->all('student_code'),
        ]);
    }

    // Read only the fields this form owns. No "status" here on purpose.
    // Chỉ đọc các ô của form này. Cố ý không có "status".
    private function formData(): array
    {
        return [
            'student_id'     => (int) ($_POST['student_id'] ?? 0),
            'document_type'  => $_POST['document_type'] ?? '',
            'file_name'      => trim($_POST['file_name'] ?? ''),
            'submitted_date' => $_POST['submitted_date'] ?? '',
            'note'           => trim($_POST['note'] ?? '') ?: null,
        ];
    }
}
