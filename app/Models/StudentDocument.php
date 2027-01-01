<?php
/**
 * StudentDocument model - table "student_documents" (papers a student hands in).
 *
 * "status" is NOT in $fillable on purpose: a form can never set approved / rejected.
 * Only approve() and reject() below change it, and only for a pending document.
 */
class StudentDocument extends Model
{
    protected string $table = 'student_documents';
    protected array $fillable = ['student_id', 'document_type', 'file_name', 'submitted_date', 'note'];

    // Same values as the ENUMs in database.sql
    public const TYPES = ['id_card', 'health_certificate', 'photo', 'priority_proof'];
    public const STATUSES = ['pending', 'approved', 'rejected'];
    public const FILE_PATTERN = '[A-Za-z0-9_.\-]+\.(pdf|jpg|jpeg|png)';

    // List with the student code + name (JOIN), search and status filter
    public function allWithStudent(string $keyword = '', string $status = ''): array
    {
        $sql = 'SELECT d.*, s.student_code, s.full_name
                  FROM student_documents d
                  JOIN students s ON s.id = d.student_id';
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = '(s.student_code LIKE ? OR s.full_name LIKE ? OR d.file_name LIKE ?)';
            array_push($params, "%$keyword%", "%$keyword%", "%$keyword%");
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        // Pending first, so the admin sees what still needs a decision
        $sql .= " ORDER BY FIELD(d.status, 'pending', 'rejected', 'approved'), d.submitted_date DESC, d.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Documents of ONE student (the "My documents" page of the student role)
    public function allByStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM student_documents WHERE student_id = ? ORDER BY submitted_date DESC, id DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    // A student may delete only his/her OWN document and only while it is pending.
    // Both checks are in the WHERE, so a forged id from another student deletes nothing.
    public function deleteOwnPending(int $id, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM student_documents WHERE id = ? AND student_id = ? AND status = 'pending'"
        );
        $stmt->execute([$id, $studentId]);
        return $stmt->rowCount() > 0;
    }

    // Approve a PENDING document. false = not found or already decided.
    public function approve(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE student_documents SET status = 'approved' WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // Reject a PENDING document; the reason is saved in "note" so the student knows why.
    public function reject(int $id, string $reason): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE student_documents SET status = 'rejected', note = ? WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$reason, $id]);
        return $stmt->rowCount() > 0;
    }

    // Server-side validation for the Add / Edit form
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $studentId = (int) ($data['student_id'] ?? 0);
        if ($studentId <= 0 || (new Student())->find($studentId) === null) {
            $errors['student_id'] = 'Please choose a student.';
        }

        if (!in_array($data['document_type'] ?? '', self::TYPES, true)) {
            $errors['document_type'] = 'Please choose a document type.';
        }

        // Only the file name is stored (VARCHAR 255), there is no real upload yet
        $file = trim($data['file_name'] ?? '');
        if (mb_strlen($file) > 255 || !preg_match('/^' . self::FILE_PATTERN . '$/', $file)) {
            $errors['file_name'] = 'File name: letters, digits, "_", "-" or ".", ending in .pdf, .jpg, .jpeg or .png (lowercase).';
        }

        $date = $data['submitted_date'] ?? '';
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors['submitted_date'] = 'Submitted date is not a valid date.';
        } elseif ($date > date('Y-m-d')) {
            $errors['submitted_date'] = 'Submitted date cannot be in the future.';
        }

        if (mb_strlen((string) ($data['note'] ?? '')) > 255) {
            $errors['note'] = 'Note is at most 255 characters.';
        }

        return $errors;
    }
}
