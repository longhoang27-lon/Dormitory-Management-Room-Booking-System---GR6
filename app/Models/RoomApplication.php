<?php
/**
 * RoomApplication model (Module 3 - Viet).
 * Manages student room applications (each may select 1 priority criterion)
 * and handles the transactional "Approve & Assign Available Bed" workflow.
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
                       s.student_code, s.full_name AS student_name, s.gender AS student_gender,
                       s.status AS student_status, s.faculty_id,
                       f.faculty_code, f.faculty_name,
                       rp.period_code, rp.period_name, rp.academic_year, rp.semester,
                       rt.type_name AS preferred_room_type_name,
                       pc.criteria_code, pc.criteria_name, pc.points AS priority_points,
                       sd.document_type, sd.file_name AS proof_file_name, sd.status AS proof_status
                  FROM room_applications ra
                  JOIN students s ON s.id = ra.student_id
                  JOIN faculties f ON f.id = s.faculty_id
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

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ra.*,
                    s.student_code, s.full_name AS student_name, s.gender AS student_gender, s.status AS student_status,
                    rp.period_code, rp.period_name, rp.academic_year, rp.semester,
                    rt.type_name AS preferred_room_type_name, rt.monthly_fee AS preferred_monthly_fee,
                    pc.criteria_code, pc.criteria_name, pc.points AS priority_points,
                    sd.document_type, sd.file_name AS proof_file_name, sd.status AS proof_status
               FROM room_applications ra
               JOIN students s ON s.id = ra.student_id
               JOIN registration_periods rp ON rp.id = ra.period_id
               LEFT JOIN room_types rt ON rt.room_type_id = ra.preferred_room_type_id
               LEFT JOIN priority_criteria pc ON pc.id = ra.priority_criteria_id
               LEFT JOIN student_documents sd ON sd.id = ra.proof_document_id
              WHERE ra.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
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

    /**
     * Return beds available for assignment to a student:
     * - bed status is AVAILABLE, room is not MAINTENANCE/INACTIVE, building is ACTIVE
     * - room gender_type matches student gender
     * - no active or under_review contract currently occupies the bed
     * - room's current active/under_review contracts strictly < room_types.capacity
     * Beds matching preferred_room_type_id are listed first.
     */
    public function getAvailableBedsForStudent(string $studentGender, ?int $preferredRoomTypeId = null): array
    {
        $prefId = $preferredRoomTypeId ?? 0;
        $stmt = $this->db->prepare(
            "SELECT b.bed_id, b.bed_number,
                    r.room_id, r.room_number, r.floor_number, r.gender_type,
                    bl.building_code, bl.building_name,
                    rt.room_type_id, rt.type_name, rt.capacity, rt.monthly_fee
               FROM beds b
               JOIN rooms r ON r.room_id = b.room_id
               JOIN buildings bl ON bl.building_id = r.building_id
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              WHERE b.status = 'AVAILABLE'
                AND r.status IN ('AVAILABLE', 'OCCUPIED')
                AND bl.status = 'ACTIVE'
                AND UPPER(r.gender_type) = UPPER(?)
                AND NOT EXISTS (
                    SELECT 1
                      FROM contracts c
                     WHERE c.bed_id = b.bed_id
                       AND c.status IN ('active', 'under_review')
                )
                AND (
                    SELECT COUNT(*)
                      FROM contracts c2
                      JOIN beds b2 ON b2.bed_id = c2.bed_id
                     WHERE b2.room_id = r.room_id
                       AND c2.status IN ('active', 'under_review')
                ) < rt.capacity
              ORDER BY CASE WHEN rt.room_type_id = ? THEN 0 ELSE 1 END,
                       bl.building_code ASC,
                       r.room_number ASC,
                       b.bed_number ASC"
        );
        $stmt->execute([$studentGender, $prefId]);
        return $stmt->fetchAll();
    }

    /**
     * Pending applications ordered by allocation priority:
     * 1) Priority policy points DESC (priority_criteria.points)
     * 2) Earliest submission time ASC (applied_at, then id)
     */
    public function getPendingForAutoAssign(int $periodId = 0): array
    {
        $sql = "SELECT ra.*,
                       s.student_code, s.full_name AS student_name, s.gender AS student_gender,
                       s.status AS student_status, s.faculty_id,
                       f.faculty_code, f.faculty_name,
                       rp.period_code, rp.period_name,
                       rt.type_name AS preferred_room_type_name,
                       pc.criteria_code, pc.criteria_name,
                       COALESCE(pc.points, 0) AS priority_points
                  FROM room_applications ra
                  JOIN students s ON s.id = ra.student_id
                  JOIN faculties f ON f.id = s.faculty_id
                  JOIN registration_periods rp ON rp.id = ra.period_id
                  LEFT JOIN room_types rt ON rt.room_type_id = ra.preferred_room_type_id
                  LEFT JOIN priority_criteria pc ON pc.id = ra.priority_criteria_id
                 WHERE ra.status = 'pending'";
        $params = [];
        if ($periodId > 0) {
            $sql .= ' AND ra.period_id = ?';
            $params[] = $periodId;
        }
        $sql .= ' ORDER BY COALESCE(pc.points, 0) DESC, ra.applied_at ASC, ra.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Count currently allocatable beds per gender (respecting room capacity and active contracts).
     */
    public function getAvailableBedSummary(): array
    {
        $rows = $this->db->query(
            "SELECT UPPER(r.gender_type) AS gender_type, COUNT(*) AS free_beds
               FROM beds b
               JOIN rooms r ON r.room_id = b.room_id
               JOIN buildings bl ON bl.building_id = r.building_id
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              WHERE b.status = 'AVAILABLE'
                AND r.status IN ('AVAILABLE', 'OCCUPIED')
                AND bl.status = 'ACTIVE'
                AND NOT EXISTS (
                    SELECT 1
                      FROM contracts c
                     WHERE c.bed_id = b.bed_id
                       AND c.status IN ('active', 'under_review')
                )
                AND (
                    SELECT COUNT(*)
                      FROM contracts c2
                      JOIN beds b2 ON b2.bed_id = c2.bed_id
                     WHERE b2.room_id = r.room_id
                       AND c2.status IN ('active', 'under_review')
                ) < rt.capacity
              GROUP BY UPPER(r.gender_type)"
        )->fetchAll();

        $summary = ['MALE' => 0, 'FEMALE' => 0];
        foreach ($rows as $row) {
            $g = $row['gender_type'];
            if (isset($summary[$g])) {
                $summary[$g] = (int) $row['free_beds'];
            }
        }
        return $summary;
    }

    /**
     * Select the highest-ranked available bed for a student based on:
     * 1) Hard constraints: gender match, bed AVAILABLE, room/building active, no occupying contract, room count < capacity
     * 2) Preferred room type (preferred_room_type_id)
     * 3) Study program grouping (students.faculty_id):
     *      Tier 0: room already occupied exclusively by students of the SAME faculty
     *      Tier 1: empty room (starts a fresh room for this faculty)
     *      Tier 2: room has at least one roommate from the SAME faculty
     *      Tier 3: room with other faculties only (fallback)
     * 4) Deterministic tie-breaker: building_code, room_number, bed_number
     */
    public function findBestAvailableBedForAutoAssign(
        string $studentGender,
        int $facultyId,
        ?int $preferredRoomTypeId = null
    ): ?array {
        $prefId = $preferredRoomTypeId ?? 0;
        $stmt = $this->db->prepare(
            "SELECT *
               FROM (
                   SELECT b.bed_id, b.bed_number,
                          r.room_id, r.room_number, r.floor_number, r.gender_type,
                          bl.building_code, bl.building_name,
                          rt.room_type_id, rt.type_name, rt.capacity, rt.monthly_fee,
                          (SELECT COUNT(*)
                             FROM contracts c2
                             JOIN beds b2 ON b2.bed_id = c2.bed_id
                            WHERE b2.room_id = r.room_id
                              AND c2.status IN ('active', 'under_review')) AS occupied_count,
                          (SELECT COUNT(*)
                             FROM contracts c3
                             JOIN beds b3 ON b3.bed_id = c3.bed_id
                             JOIN students s3 ON s3.id = c3.student_id
                            WHERE b3.room_id = r.room_id
                              AND c3.status IN ('active', 'under_review')
                              AND s3.faculty_id = ?) AS same_faculty_count
                     FROM beds b
                     JOIN rooms r ON r.room_id = b.room_id
                     JOIN buildings bl ON bl.building_id = r.building_id
                     JOIN room_types rt ON rt.room_type_id = r.room_type_id
                    WHERE b.status = 'AVAILABLE'
                      AND r.status IN ('AVAILABLE', 'OCCUPIED')
                      AND bl.status = 'ACTIVE'
                      AND UPPER(r.gender_type) = UPPER(?)
                      AND NOT EXISTS (
                          SELECT 1
                            FROM contracts c
                           WHERE c.bed_id = b.bed_id
                             AND c.status IN ('active', 'under_review')
                      )
               ) AS candidates
              WHERE occupied_count < capacity
              ORDER BY CASE WHEN ? > 0 AND room_type_id = ? THEN 0 ELSE 1 END,
                       CASE
                           WHEN occupied_count > 0 AND same_faculty_count = occupied_count THEN 0
                           WHEN occupied_count = 0 THEN 1
                           WHEN same_faculty_count > 0 THEN 2
                           ELSE 3
                       END,
                       building_code ASC,
                       room_number ASC,
                       bed_number ASC
              LIMIT 1"
        );
        $stmt->execute([$facultyId, $studentGender, $prefId, $prefId]);
        $bed = $stmt->fetch();
        if ($bed === false) {
            return null;
        }

        // Build human-readable match explanation for the allocation report
        $reasons = [];
        if ($prefId > 0 && (int) $bed['room_type_id'] === $prefId) {
            $reasons[] = 'Preferred room type';
        }
        $occ  = (int) $bed['occupied_count'];
        $same = (int) $bed['same_faculty_count'];
        if ($occ > 0 && $same === $occ) {
            $reasons[] = 'Same study program room';
        } elseif ($occ === 0) {
            $reasons[] = 'Empty room (new program group)';
        } elseif ($same > 0) {
            $reasons[] = 'Room has same-program peers';
        } else {
            $reasons[] = 'Available gender-matched room';
        }
        $bed['match_reason'] = implode(' + ', $reasons);

        return $bed;
    }

    /**
     * GĐ4 Core Feature: Automatic Room Allocation.
     * Processes pending applications in priority order (points DESC, applied_at ASC),
     * assigns each eligible student the best valid bed (gender + study program + preference + capacity),
     * creates the contract and updates application/bed status atomically per application,
     * and reports any unassigned applications when beds run out or students are ineligible.
     */
    public function autoAssignPendingApplications(int $periodId, string $startDate, string $endDate): array
    {
        $errors = [];
        $startDt = DateTime::createFromFormat('Y-m-d', $startDate);
        $endDt   = DateTime::createFromFormat('Y-m-d', $endDate);

        if (!$startDt || $startDt->format('Y-m-d') !== $startDate) {
            $errors['start_date'] = 'Start date must be a valid date (YYYY-MM-DD).';
        }
        if (!$endDt || $endDt->format('Y-m-d') !== $endDate) {
            $errors['end_date'] = 'End date must be a valid date (YYYY-MM-DD).';
        } elseif ($startDt && $endDt <= $startDt) {
            $errors['end_date'] = 'End date must be strictly after start date.';
        }

        if ($periodId > 0 && !$this->rowExists('registration_periods', 'id', $periodId)) {
            $errors['period_id'] = 'Selected registration period does not exist.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $queue         = $this->getPendingForAutoAssign($periodId);
        $contractModel = new Contract();
        $assigned      = [];
        $unassigned    = [];

        foreach ($queue as $appItem) {
            $appId = (int) $appItem['id'];
            try {
                $this->db->beginTransaction();

                // 1. Lock application and verify it is still pending
                $stmtApp = $this->db->prepare('SELECT * FROM room_applications WHERE id = ? FOR UPDATE');
                $stmtApp->execute([$appId]);
                $app = $stmtApp->fetch();
                if ($app === false || $app['status'] !== 'pending') {
                    $this->db->rollBack();
                    continue;
                }

                // 2. Lock student and verify eligibility (active, no existing active/under_review contract)
                $stmtStudent = $this->db->prepare(
                    'SELECT id, student_code, full_name, gender, faculty_id, status FROM students WHERE id = ? FOR UPDATE'
                );
                $stmtStudent->execute([(int) $app['student_id']]);
                $student = $stmtStudent->fetch();
                if ($student === false || $student['status'] !== 'active') {
                    $this->db->rollBack();
                    $unassigned[] = $appItem + [
                        'reason' => 'Student status is "' . ($student['status'] ?? 'missing') . '" (must be active).',
                    ];
                    continue;
                }

                $stmtExisting = $this->db->prepare(
                    "SELECT COUNT(*) FROM contracts WHERE student_id = ? AND status IN ('active', 'under_review') FOR UPDATE"
                );
                $stmtExisting->execute([(int) $student['id']]);
                if ((int) $stmtExisting->fetchColumn() > 0) {
                    $this->db->rollBack();
                    $unassigned[] = $appItem + [
                        'reason' => 'Student already holds an active or under-review contract.',
                    ];
                    continue;
                }

                // 3. Pick best valid available bed (gender + faculty_id + preferred room type + capacity)
                $prefTypeId = $app['preferred_room_type_id'] !== null ? (int) $app['preferred_room_type_id'] : null;
                $bestBed = $this->findBestAvailableBedForAutoAssign(
                    $student['gender'],
                    (int) $student['faculty_id'],
                    $prefTypeId
                );

                if ($bestBed === null) {
                    $this->db->rollBack();
                    $unassigned[] = $appItem + [
                        'reason' => 'No available ' . strtoupper($student['gender']) . ' bed remaining within room capacity.',
                    ];
                    continue;
                }

                $bedId = (int) $bestBed['bed_id'];

                // 4. Lock chosen bed and re-verify bed availability & room capacity
                $stmtLockBed = $this->db->prepare(
                    "SELECT b.bed_id, b.status, rt.capacity
                       FROM beds b
                       JOIN rooms r ON r.room_id = b.room_id
                       JOIN room_types rt ON rt.room_type_id = r.room_type_id
                      WHERE b.bed_id = ?
                      FOR UPDATE"
                );
                $stmtLockBed->execute([$bedId]);
                $lockedBed = $stmtLockBed->fetch();

                $stmtBedOcc = $this->db->prepare(
                    "SELECT COUNT(*) FROM contracts WHERE bed_id = ? AND status IN ('active', 'under_review') FOR UPDATE"
                );
                $stmtBedOcc->execute([$bedId]);

                $stmtRoomOcc = $this->db->prepare(
                    "SELECT COUNT(*)
                       FROM contracts c
                       JOIN beds b ON b.bed_id = c.bed_id
                      WHERE b.room_id = ? AND c.status IN ('active', 'under_review')
                      FOR UPDATE"
                );
                $stmtRoomOcc->execute([(int) $bestBed['room_id']]);

                if ($lockedBed === false
                    || $lockedBed['status'] !== 'AVAILABLE'
                    || (int) $stmtBedOcc->fetchColumn() > 0
                    || (int) $stmtRoomOcc->fetchColumn() >= (int) $lockedBed['capacity']) {
                    $this->db->rollBack();
                    $unassigned[] = $appItem + [
                        'reason' => 'Selected bed was occupied concurrently; please retry.',
                    ];
                    continue;
                }

                // 5. Generate contract code and create schema-locked contract
                $contractCode = $contractModel->suggestNextCode();
                $monthlyFee   = number_format((float) $bestBed['monthly_fee'], 2, '.', '');

                $stmtInsert = $this->db->prepare(
                    "INSERT INTO contracts (contract_code, student_id, bed_id, start_date, end_date, monthly_fee, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'active')"
                );
                $stmtInsert->execute([
                    $contractCode,
                    (int) $student['id'],
                    $bedId,
                    $startDate,
                    $endDate,
                    $monthlyFee,
                ]);
                $contractId = (int) $this->db->lastInsertId();

                // 6. Approve application and sync bed/room status
                $stmtApprove = $this->db->prepare("UPDATE room_applications SET status = 'approved' WHERE id = ?");
                $stmtApprove->execute([$appId]);

                Contract::syncBedAndRoomStatus($this->db, $bedId);

                $this->db->commit();

                $assigned[] = $appItem + [
                    'contract_id'   => $contractId,
                    'contract_code' => $contractCode,
                    'building_code' => $bestBed['building_code'],
                    'room_number'   => $bestBed['room_number'],
                    'bed_number'    => (int) $bestBed['bed_number'],
                    'room_type'     => $bestBed['type_name'],
                    'monthly_fee'   => $monthlyFee,
                    'match_reason'  => $bestBed['match_reason'],
                ];
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        }

        return [
            'ok'         => true,
            'total'      => count($assigned) + count($unassigned),
            'assigned'   => $assigned,
            'unassigned' => $unassigned,
        ];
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

    /**
     * Core M3 Business Workflow (PDO transaction):
     * Approve a pending room application, verify bed availability and gender match,
     * create the resulting contract with schema-locked fields, and sync bed/room status.
     */
    public function approveAndCreateContract(int $applicationId, array $input): array
    {
        $errors = [];

        $contractCode = trim((string) ($input['contract_code'] ?? ''));
        if ($contractCode === '' || strlen($contractCode) > 50 || !preg_match('/^[A-Za-z0-9_-]{3,50}$/', $contractCode)) {
            $errors['contract_code'] = 'Contract code must be 3-50 characters (letters, numbers, - or _).';
        }

        $bedId = (int) ($input['bed_id'] ?? 0);
        if ($bedId <= 0) {
            $errors['bed_id'] = 'Please select an available bed.';
        }

        $startDate = trim((string) ($input['start_date'] ?? ''));
        $endDate   = trim((string) ($input['end_date'] ?? ''));
        $startDt   = DateTime::createFromFormat('Y-m-d', $startDate);
        $endDt     = DateTime::createFromFormat('Y-m-d', $endDate);

        if (!$startDt || $startDt->format('Y-m-d') !== $startDate) {
            $errors['start_date'] = 'Start date must be a valid date (YYYY-MM-DD).';
        }
        if (!$endDt || $endDt->format('Y-m-d') !== $endDate) {
            $errors['end_date'] = 'End date must be a valid date (YYYY-MM-DD).';
        } elseif ($startDt && $endDt <= $startDt) {
            $errors['end_date'] = 'End date must be strictly after start date.';
        }

        $feeRaw = $input['monthly_fee'] ?? '';
        if ($feeRaw === '' || !is_numeric($feeRaw) || (float) $feeRaw <= 0 || (float) $feeRaw > 9999999999.99) {
            $errors['monthly_fee'] = 'Monthly fee must be a positive number.';
        }

        $status = (string) ($input['status'] ?? 'active');
        if (!in_array($status, Contract::OCCUPYING_STATUSES, true)) {
            $errors['status'] = 'Approved contract status must be active or under_review.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        try {
            $this->db->beginTransaction();

            // 1. Lock and verify application is still pending
            $stmtApp = $this->db->prepare('SELECT * FROM room_applications WHERE id = ? FOR UPDATE');
            $stmtApp->execute([$applicationId]);
            $app = $stmtApp->fetch();
            if ($app === false) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['general' => 'Application not found.']];
            }
            if ($app['status'] !== 'pending') {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['general' => 'Only pending applications can be approved.']];
            }

            // 2. Lock and verify student is active and does not already hold an occupying contract
            $stmtStudent = $this->db->prepare('SELECT id, student_code, full_name, gender, status FROM students WHERE id = ? FOR UPDATE');
            $stmtStudent->execute([(int) $app['student_id']]);
            $student = $stmtStudent->fetch();
            if ($student === false) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['general' => 'Student profile not found.']];
            }
            if ($student['status'] !== 'active') {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['general' => 'Cannot approve: student status is "' . $student['status'] . '" (must be active).']];
            }

            $stmtStudentContract = $this->db->prepare(
                "SELECT COUNT(*) FROM contracts WHERE student_id = ? AND status IN ('active', 'under_review') FOR UPDATE"
            );
            $stmtStudentContract->execute([(int) $student['id']]);
            if ((int) $stmtStudentContract->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['general' => 'This student already has an active or under-review contract.']];
            }

            // 3. Check contract_code uniqueness inside transaction
            $stmtCode = $this->db->prepare('SELECT COUNT(*) FROM contracts WHERE contract_code = ?');
            $stmtCode->execute([$contractCode]);
            if ((int) $stmtCode->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['contract_code' => 'This contract code already exists.']];
            }

            // 4. Lock and verify bed is available, room/building active, gender matches, and capacity not exceeded
            $stmtBed = $this->db->prepare(
                'SELECT b.bed_id, b.room_id, b.status AS bed_status,
                        r.room_number, r.gender_type, r.status AS room_status,
                        bl.status AS building_status,
                        rt.capacity
                   FROM beds b
                   JOIN rooms r ON r.room_id = b.room_id
                   JOIN buildings bl ON bl.building_id = r.building_id
                   JOIN room_types rt ON rt.room_type_id = r.room_type_id
                  WHERE b.bed_id = ?
                  FOR UPDATE'
            );
            $stmtBed->execute([$bedId]);
            $bed = $stmtBed->fetch();
            if ($bed === false) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['bed_id' => 'Selected bed does not exist.']];
            }
            if ($bed['bed_status'] !== 'AVAILABLE'
                || !in_array($bed['room_status'], ['AVAILABLE', 'OCCUPIED'], true)
                || $bed['building_status'] !== 'ACTIVE') {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['bed_id' => 'Selected bed is no longer available.']];
            }
            if (strtoupper($student['gender']) !== strtoupper($bed['gender_type'])) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['bed_id' => 'Bed room gender (' . $bed['gender_type'] . ') does not match student gender (' . $student['gender'] . ').']];
            }

            $stmtBedContract = $this->db->prepare(
                "SELECT COUNT(*) FROM contracts WHERE bed_id = ? AND status IN ('active', 'under_review') FOR UPDATE"
            );
            $stmtBedContract->execute([$bedId]);
            if ((int) $stmtBedContract->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['bed_id' => 'Selected bed is already occupied by an active or under-review contract.']];
            }

            $stmtRoomCount = $this->db->prepare(
                "SELECT COUNT(*)
                   FROM contracts c
                   JOIN beds b ON b.bed_id = c.bed_id
                  WHERE b.room_id = ? AND c.status IN ('active', 'under_review')
                  FOR UPDATE"
            );
            $stmtRoomCount->execute([(int) $bed['room_id']]);
            if ((int) $stmtRoomCount->fetchColumn() >= (int) $bed['capacity']) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['bed_id' => 'Selected room has already reached its maximum capacity (' . (int) $bed['capacity'] . ' beds).']];
            }

            // 5. Create contract
            $stmtInsert = $this->db->prepare(
                'INSERT INTO contracts (contract_code, student_id, bed_id, start_date, end_date, monthly_fee, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtInsert->execute([
                $contractCode,
                (int) $student['id'],
                $bedId,
                $startDate,
                $endDate,
                number_format((float) $feeRaw, 2, '.', ''),
                $status,
            ]);
            $contractId = (int) $this->db->lastInsertId();

            // 6. Mark application approved
            $stmtUpdateApp = $this->db->prepare("UPDATE room_applications SET status = 'approved' WHERE id = ?");
            $stmtUpdateApp->execute([$applicationId]);

            // 7. Sync bed and room occupancy status
            Contract::syncBedAndRoomStatus($this->db, $bedId);

            $this->db->commit();
            return ['ok' => true, 'contract_id' => $contractId, 'contract_code' => $contractCode];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (($e->errorInfo[1] ?? 0) == 1062) {
                return ['ok' => false, 'errors' => ['contract_code' => 'This contract code already exists.']];
            }
            throw $e;
        }
    }

    public function rejectPending(int $applicationId): bool
    {
        $stmt = $this->db->prepare("UPDATE room_applications SET status = 'rejected' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$applicationId]);
        return $stmt->rowCount() > 0;
    }

    private function rowExists(string $table, string $pkColumn, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$pkColumn} = ?");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
