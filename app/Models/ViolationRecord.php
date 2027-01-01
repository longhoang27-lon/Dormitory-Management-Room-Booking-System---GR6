
<?php

/**
 * ViolationRecord - CRUD for student violation records.
 */
class ViolationRecord extends Model
{
    protected string $table = 'violation_records';

    protected array $fillable = [
        'student_id',
        'violation_type_id',
        'recorded_by',
        'violation_date',
        'description',
        'status',
    ];

    /**
     * Get all violation records with related information.
     */
    public function allWithDetails(): array
    {
        $sql = 'SELECT
                    vr.*,
                    s.student_code,
                    s.full_name,
                    vt.violation_code,
                    vt.violation_name,
                    vt.points,
                    u.username AS recorded_by_name
                FROM violation_records vr
                INNER JOIN students s
                    ON s.id = vr.student_id
                INNER JOIN violation_types vt
                    ON vt.id = vr.violation_type_id
                INNER JOIN users u
                    ON u.id = vr.recorded_by
                ORDER BY vr.violation_date DESC, vr.id DESC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get active students for the form.
     */
    public function getStudents(): array
    {
        $sql = "SELECT id, student_code, full_name
                FROM students
                WHERE status = 'active'
                ORDER BY student_code ASC";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get active violation types.
     */
    public function getActiveTypes(): array
    {
        $sql = 'SELECT id, violation_code, violation_name, points
                FROM violation_types
                WHERE is_active = 1
                ORDER BY violation_code ASC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get all violation types, including inactive ones.
     */
    public function getAllTypes(): array
    {
        $sql = 'SELECT id, violation_code, violation_name, points, is_active
                FROM violation_types
                ORDER BY violation_code ASC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Check whether a student exists.
     */
    private function studentExists(int $studentId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM students WHERE id = ?'
        );

        $stmt->execute([$studentId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Check whether a violation type exists.
     */
    private function violationTypeExists(int $typeId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM violation_types WHERE id = ?'
        );

        $stmt->execute([$typeId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Check whether a violation type is active.
     */
    private function violationTypeIsActive(int $typeId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM violation_types
             WHERE id = ? AND is_active = 1'
        );

        $stmt->execute([$typeId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Recalculate violation points and synchronize contract status.
     */
    public function syncContractStatusForStudent(int $studentId): void
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(vt.points), 0)
             FROM violation_records vr
             INNER JOIN violation_types vt
                 ON vt.id = vr.violation_type_id
             WHERE vr.student_id = ?
               AND vr.status = 'recorded'"
        );

        $stmt->execute([$studentId]);

        $totalPoints = (int) $stmt->fetchColumn();

        $newStatus = $totalPoints >= VIOLATION_THRESHOLD
            ? 'under_review'
            : 'active';

        $update = $this->db->prepare(
            "UPDATE contracts
             SET status = ?
             WHERE student_id = ?
               AND status IN ('active', 'under_review')"
        );

        $update->execute([$newStatus, $studentId]);
    }

    /**
     * Validate violation record data.
     */
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $studentId = (int) ($data['student_id'] ?? 0);
        $typeId = (int) ($data['violation_type_id'] ?? 0);
        $date = trim($data['violation_date'] ?? '');
        $status = $data['status'] ?? '';

        // Student
        if ($studentId <= 0) {
            $errors['student_id'] = 'Please select a student.';
        } elseif (!$this->studentExists($studentId)) {
            $errors['student_id'] = 'Selected student does not exist.';
        }

        // Violation type
        if ($typeId <= 0) {
            $errors['violation_type_id'] = 'Please select a violation type.';
        } elseif (!$this->violationTypeExists($typeId)) {
            $errors['violation_type_id'] = 'Selected violation type does not exist.';
        } elseif (
            $id === null &&
            !$this->violationTypeIsActive($typeId)
        ) {
            $errors['violation_type_id'] = 'Cannot select an inactive violation type.';
        }

        // Violation date
        if ($date === '') {
            $errors['violation_date'] = 'Violation date is required.';
        } else {
            $parsedDate = DateTime::createFromFormat('Y-m-d\TH:i', $date);

            if (
                !$parsedDate ||
                $parsedDate->format('Y-m-d\TH:i') !== $date
            ) {
                $errors['violation_date'] = 'Invalid violation date and time.';
            } else {
                // Compare up to minutes because datetime-local has minute precision
                $currentDate = new DateTime(date('Y-m-d\TH:i'));

                if ($parsedDate > $currentDate) {
                    $errors['violation_date'] = 'Violation date and time cannot be in the future.';
                }
            }
        }

        // Status
        if (!in_array($status, ['recorded', 'appealed', 'cancelled'], true)) {
            $errors['status'] = 'Invalid violation status.';
        }

        return $errors;
    }
}
