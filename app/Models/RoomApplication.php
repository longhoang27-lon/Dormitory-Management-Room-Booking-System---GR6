<?php
/**
 * RoomApplication model (Module 3 - Viet).
 * Manages student room applications (each may select 1 priority criterion).
 */
class RoomApplication extends Model
{
    protected string $table = 'room_applications';
    protected array $fillable = [
        'application_code', 'student_id', 'period_id',
        'preferred_room_type_id', 'priority_criteria_id', 'proof_document_id',
        'status', 'applied_at', 'note',
    ];

    public const STATUSES          = ['pending', 'approved', 'rejected', 'cancelled'];
    public const MANUAL_STATUSES   = ['pending', 'cancelled'];
    public const WORKFLOW_STATUSES = ['approved', 'rejected'];

    public function allWithDetails(string $keyword = '', string $status = '', int $periodId = 0): array
    {
        $sql = 'SELECT ra.*,
                       s.student_code, s.full_name AS student_name, s.gender AS student_gender, s.status AS student_status,
                       rp.period_code, rp.period_name, rp.academic_year, rp.semester,
                       rt.type_name AS preferred_room_type_name,
                       pc.criteria_code, pc.criteria_name, pc.points AS priority_points,
                       sd.document_type, sd.file_name AS proof_file_name, sd.status AS proof_status
                  FROM room_applications ra
                  JOIN students s ON s.id = ra.student_id
                  JOIN registration_periods rp ON rp.id = ra.period_id
                  LEFT JOIN room_types rt ON rt.room_type_id = ra.preferred_room_type_id
                  LEFT JOIN priority_criteria pc ON pc.id = ra.priority_criteria_id
                  LEFT JOIN student_documents sd ON sd.id = ra.proof_document_id';

        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(ra.application_code LIKE ? OR s.student_code LIKE ? OR s.full_name LIKE ?)';
            $like = "%$keyword%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'ra.status = ?';
            $params[] = $status;
        }

        if ($periodId > 0) {
            $where[] = 'ra.period_id = ?';
            $params[] = $periodId;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // Pending applications appear first, ordered by highest priority points then earliest submission
        $sql .= " ORDER BY FIELD(ra.status, 'pending', 'approved', 'rejected', 'cancelled'),
                           COALESCE(pc.points, 0) DESC,
                           ra.applied_at ASC,
                           ra.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function suggestNextCode(): string
    {
        $stmt = $this->db->query("SELECT application_code FROM room_applications WHERE application_code LIKE 'APP-%'");
        $max = 0;
        foreach ($stmt->fetchAll() as $row) {
            if (preg_match('/^APP-(\d+)$/', $row['application_code'], $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return sprintf('APP-%04d', $max + 1);
    }

    // Read-only lookups (keeps M3 self-contained without colliding with M1/M2 models)
    public function getStudents(): array
    {
        return $this->db->query(
            'SELECT id, student_code, full_name, gender, status FROM students ORDER BY student_code ASC'
        )->fetchAll();
    }

    public function getPeriods(): array
    {
        return $this->db->query(
            'SELECT id, period_code, period_name, academic_year, semester, status
               FROM registration_periods
              ORDER BY open_at DESC, id DESC'
        )->fetchAll();
    }

    public function getRoomTypes(): array
    {
        return $this->db->query(
            'SELECT room_type_id, type_name, capacity, monthly_fee, is_active
               FROM room_types
              ORDER BY is_active DESC, monthly_fee ASC, type_name ASC'
        )->fetchAll();
    }

    public function getPriorityCriteria(?int $includeId = null): array
    {
        if ($includeId !== null && $includeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT id, criteria_code, criteria_name, points, is_active
                   FROM priority_criteria
                  WHERE is_active = 1 OR id = ?
                  ORDER BY points DESC, criteria_name ASC'
            );
            $stmt->execute([$includeId]);
            return $stmt->fetchAll();
        }
        return $this->db->query(
            'SELECT id, criteria_code, criteria_name, points, is_active
               FROM priority_criteria
              WHERE is_active = 1
              ORDER BY points DESC, criteria_name ASC'
        )->fetchAll();
    }

    public function getStudentDocuments(): array
    {
        return $this->db->query(
            'SELECT d.id, d.student_id, s.student_code, s.full_name, d.document_type, d.file_name, d.status
               FROM student_documents d
               JOIN students s ON s.id = d.student_id
              ORDER BY s.student_code ASC, d.id DESC'
        )->fetchAll();
    }

    public function existsStudentPeriod(int $studentId, int $periodId, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM room_applications WHERE student_id = ? AND period_id = ?';
        $params = [$studentId, $periodId];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim((string) ($data['application_code'] ?? ''));
        if ($code === '' || strlen($code) > 20 || !preg_match('/^[A-Za-z0-9_-]{3,20}$/', $code)) {
            $errors['application_code'] = 'Application code must be 3-20 characters (letters, numbers, - or _).';
        } elseif ($this->existsValue('application_code', $code, $id)) {
            $errors['application_code'] = 'This application code already exists.';
        }

        $studentId = (int) ($data['student_id'] ?? 0);
        if ($studentId <= 0 || !$this->rowExists('students', 'id', $studentId)) {
            $errors['student_id'] = 'Please choose a valid student.';
        }

        $periodId = (int) ($data['period_id'] ?? 0);
        if ($periodId <= 0 || !$this->rowExists('registration_periods', 'id', $periodId)) {
            $errors['period_id'] = 'Please choose a valid registration period.';
        }

        if ($studentId > 0 && $periodId > 0 && !isset($errors['student_id']) && !isset($errors['period_id'])) {
            if ($this->existsStudentPeriod($studentId, $periodId, $id)) {
                $errors['period_id'] = 'This student already has an application in the selected registration period.';
            }
        }

        $roomTypeId = $data['preferred_room_type_id'] ?? null;
        if ($roomTypeId !== null && $roomTypeId !== '' && (int) $roomTypeId > 0) {
            if (!$this->rowExists('room_types', 'room_type_id', (int) $roomTypeId)) {
                $errors['preferred_room_type_id'] = 'Selected room type does not exist.';
            }
        }

        $criteriaId = $data['priority_criteria_id'] ?? null;
        if ($criteriaId !== null && $criteriaId !== '' && (int) $criteriaId > 0) {
            if (!$this->rowExists('priority_criteria', 'id', (int) $criteriaId)) {
                $errors['priority_criteria_id'] = 'Selected priority criterion does not exist.';
            }
        }

        $docId = $data['proof_document_id'] ?? null;
        if ($docId !== null && $docId !== '' && (int) $docId > 0) {
            $stmt = $this->db->prepare('SELECT student_id FROM student_documents WHERE id = ?');
            $stmt->execute([(int) $docId]);
            $docStudentId = $stmt->fetchColumn();
            if ($docStudentId === false) {
                $errors['proof_document_id'] = 'Selected proof document does not exist.';
            } elseif ($studentId > 0 && (int) $docStudentId !== $studentId) {
                $errors['proof_document_id'] = 'Proof document must belong to the selected student.';
            }
        }

        // Prevent setting 'approved' or 'rejected' manually via Create/Edit forms
        $status = (string) ($data['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        } elseif (in_array($status, self::WORKFLOW_STATUSES, true)) {
            $oldStatus = null;
            if ($id !== null) {
                $existing = $this->find($id);
                $oldStatus = $existing['status'] ?? null;
            }
            if ($status !== $oldStatus) {
                $errors['status'] = 'Please use the Approve / Reject button instead of setting approved or rejected manually.';
            }
        }

        $appliedAt = (string) ($data['applied_at'] ?? '');
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $appliedAt);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $appliedAt) {
            $errors['applied_at'] = 'Applied date/time must be valid.';
        }

        $note = (string) ($data['note'] ?? '');
        if ($note !== '' && mb_strlen($note) > 255) {
            $errors['note'] = 'Note must be at most 255 characters.';
        }

        return $errors;
    }

    private function rowExists(string $table, string $pkColumn, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$pkColumn} = ?");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
