<?php
/**
 * Contract model (Module 3 - Viet).
 * Schema-locked for Module 4 (My's billing/invoice calculation):
 *   bed_id, start_date, end_date, monthly_fee, status ('active','under_review','ended','cancelled').
 */
class Contract extends Model
{
    protected string $table = 'contracts';
    protected array $fillable = [
        'contract_code', 'student_id', 'bed_id',
        'start_date', 'end_date', 'monthly_fee', 'status',
    ];

    public const STATUSES           = ['active', 'under_review', 'ended', 'cancelled'];
    public const OCCUPYING_STATUSES = ['active', 'under_review'];

    public function allWithDetails(string $keyword = '', string $status = ''): array
    {
        $sql = 'SELECT c.*,
                       s.student_code, s.full_name AS student_name, s.gender AS student_gender,
                       b.bed_number,
                       r.room_number, r.gender_type,
                       bl.building_code,
                       rt.type_name AS room_type_name,
                       COUNT(cr.id) AS check_count
                  FROM contracts c
                  JOIN students s ON s.id = c.student_id
                  JOIN beds b ON b.bed_id = c.bed_id
                  JOIN rooms r ON r.room_id = b.room_id
                  JOIN buildings bl ON bl.building_id = r.building_id
                  JOIN room_types rt ON rt.room_type_id = r.room_type_id
                  LEFT JOIN check_records cr ON cr.contract_id = c.id';

        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(c.contract_code LIKE ? OR s.student_code LIKE ? OR s.full_name LIKE ? OR r.room_number LIKE ?)';
            $like = "%$keyword%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY c.id ORDER BY c.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Full details of a single contract for the printable PDF view
    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*,
                    s.student_code, s.full_name AS student_name, s.gender AS student_gender,
                    s.date_of_birth, s.email AS student_email, s.phone AS student_phone, s.intake_year,
                    f.faculty_code, f.faculty_name,
                    b.bed_number,
                    r.room_number, r.floor_number, r.gender_type,
                    bl.building_code, bl.building_name, bl.address AS building_address,
                    rt.type_name AS room_type_name, rt.capacity
               FROM contracts c
               JOIN students s ON s.id = c.student_id
               JOIN faculties f ON f.id = s.faculty_id
               JOIN beds b ON b.bed_id = c.bed_id
               JOIN rooms r ON r.room_id = b.room_id
               JOIN buildings bl ON bl.building_id = r.building_id
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function getCheckRecordsForContract(int $contractId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM check_records WHERE contract_id = ? ORDER BY record_date ASC, id ASC'
        );
        $stmt->execute([$contractId]);
        return $stmt->fetchAll();
    }

    // Summary stats adapted from Midterm Q3 + Module 4 billing basis (active + under_review)
    public function getSummaryStats(): array
    {
        $row = $this->db->query(
            "SELECT
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) AS under_review_count,
                COALESCE(SUM(CASE WHEN status IN ('active', 'under_review') THEN monthly_fee ELSE 0 END), 0) AS billable_monthly_total,
                COUNT(*) AS total_count
               FROM contracts"
        )->fetch();

        return [
            'total_count'            => (int) ($row['total_count'] ?? 0),
            'active_count'           => (int) ($row['active_count'] ?? 0),
            'under_review_count'     => (int) ($row['under_review_count'] ?? 0),
            'billable_monthly_total' => (float) ($row['billable_monthly_total'] ?? 0),
        ];
    }

    public function suggestNextCode(): string
    {
        $year = date('Y');
        $prefix = "HD-{$year}-";
        $stmt = $this->db->prepare('SELECT contract_code FROM contracts WHERE contract_code LIKE ?');
        $stmt->execute([$prefix . '%']);
        $max = 0;
        foreach ($stmt->fetchAll() as $row) {
            if (preg_match('/^HD-' . preg_quote($year, '/') . '-(\d+)$/', $row['contract_code'], $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return sprintf('%s%04d', $prefix, $max + 1);
    }

    public function getStudents(): array
    {
        return $this->db->query(
            'SELECT id, student_code, full_name, gender, status FROM students ORDER BY student_code ASC'
        )->fetchAll();
    }

    public function getBedsForForm(?int $exceptContractId = null): array
    {
        $exceptId = $exceptContractId ?? 0;
        $stmt = $this->db->prepare(
            "SELECT b.bed_id, b.bed_number, b.status AS bed_status,
                    r.room_id, r.room_number, r.gender_type, r.status AS room_status,
                    bl.building_code, bl.status AS building_status,
                    rt.type_name, rt.monthly_fee,
                    (SELECT COUNT(*)
                       FROM contracts c
                      WHERE c.bed_id = b.bed_id
                        AND c.status IN ('active', 'under_review')
                        AND c.id <> ?) AS active_contract_count
               FROM beds b
               JOIN rooms r ON r.room_id = b.room_id
               JOIN buildings bl ON bl.building_id = r.building_id
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              ORDER BY bl.building_code ASC, r.room_number ASC, b.bed_number ASC"
        );
        $stmt->execute([$exceptId]);
        return $stmt->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim((string) ($data['contract_code'] ?? ''));
        if ($code === '' || strlen($code) > 50 || !preg_match('/^[A-Za-z0-9_-]{3,50}$/', $code)) {
            $errors['contract_code'] = 'Contract code must be 3-50 characters (letters, numbers, - or _).';
        } elseif ($this->existsValue('contract_code', $code, $id)) {
            $errors['contract_code'] = 'This contract code already exists.';
        }

        $studentId = (int) ($data['student_id'] ?? 0);
        $student = null;
        if ($studentId > 0) {
            $stmt = $this->db->prepare('SELECT id, gender, status FROM students WHERE id = ?');
            $stmt->execute([$studentId]);
            $row = $stmt->fetch();
            $student = $row === false ? null : $row;
        }
        if ($student === null) {
            $errors['student_id'] = 'Please choose a valid student.';
        }

        $bedId = (int) ($data['bed_id'] ?? 0);
        $bed = null;
        if ($bedId > 0) {
            $stmt = $this->db->prepare(
                'SELECT b.bed_id, b.status AS bed_status, r.gender_type, r.status AS room_status, bl.status AS building_status
                   FROM beds b
                   JOIN rooms r ON r.room_id = b.room_id
                   JOIN buildings bl ON bl.building_id = r.building_id
                  WHERE b.bed_id = ?'
            );
            $stmt->execute([$bedId]);
            $row = $stmt->fetch();
            $bed = $row === false ? null : $row;
        }
        if ($bed === null) {
            $errors['bed_id'] = 'Please choose a valid bed.';
        }

        $startDate = trim((string) ($data['start_date'] ?? ''));
        $endDate   = trim((string) ($data['end_date'] ?? ''));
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

        $feeRaw = $data['monthly_fee'] ?? '';
        if ($feeRaw === '' || !is_numeric($feeRaw) || (float) $feeRaw <= 0 || (float) $feeRaw > 9999999999.99) {
            $errors['monthly_fee'] = 'Monthly fee must be a positive number.';
        }

        $status = (string) ($data['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        // Cross-entity domain checks
        if ($student !== null && $bed !== null) {
            if (strtoupper($student['gender']) !== strtoupper($bed['gender_type'])) {
                $errors['bed_id'] = 'Room gender (' . $bed['gender_type'] . ') does not match student gender (' . $student['gender'] . ').';
            }
        }

        if (in_array($status, self::OCCUPYING_STATUSES, true)) {
            if ($student !== null) {
                if ($id === null && $student['status'] !== 'active') {
                    $errors['student_id'] = 'New active/under-review contracts require an active student.';
                }
                if ($this->hasOtherOccupyingContract('student_id', $studentId, $id)) {
                    $errors['student_id'] = 'This student already has another active or under-review contract.';
                }
            }

            if ($bed !== null && !isset($errors['bed_id'])) {
                if (in_array($bed['bed_status'], ['MAINTENANCE', 'INACTIVE'], true)
                    || in_array($bed['room_status'], ['MAINTENANCE', 'INACTIVE'], true)
                    || $bed['building_status'] !== 'ACTIVE') {
                    $errors['bed_id'] = 'Selected bed, room, or building is under maintenance or inactive.';
                } elseif ($this->hasOtherOccupyingContract('bed_id', $bedId, $id)) {
                    $errors['bed_id'] = 'This bed is already occupied by another active or under-review contract.';
                } elseif ($bed['bed_status'] === 'OCCUPIED') {
                    // Allow keeping the current bed on edit; block selecting a manually marked OCCUPIED bed on create/switch
                    $existing = $id !== null ? $this->find($id) : null;
                    if ($existing === null || (int) $existing['bed_id'] !== $bedId) {
                        $errors['bed_id'] = 'Selected bed is currently marked OCCUPIED.';
                    }
                }
            }
        }

        return $errors;
    }

    public function createWithBedSync(array $data): int
    {
        try {
            $this->db->beginTransaction();
            $data['monthly_fee'] = number_format((float) $data['monthly_fee'], 2, '.', '');
            $newId = $this->create($data);
            self::syncBedAndRoomStatus($this->db, (int) $data['bed_id']);
            $this->db->commit();
            return $newId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateWithBedSync(int $id, array $data): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        $oldBedId = (int) $existing['bed_id'];
        $newBedId = (int) $data['bed_id'];

        try {
            $this->db->beginTransaction();
            $data['monthly_fee'] = number_format((float) $data['monthly_fee'], 2, '.', '');
            $ok = $this->update($id, $data);
            self::syncBedAndRoomStatus($this->db, $newBedId);
            if ($oldBedId !== $newBedId) {
                self::syncBedAndRoomStatus($this->db, $oldBedId);
            }
            $this->db->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteWithBedSync(int $id): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        $bedId = (int) $existing['bed_id'];

        try {
            $this->db->beginTransaction();
            $deleted = $this->delete($id);
            if ($deleted) {
                self::syncBedAndRoomStatus($this->db, $bedId);
            }
            $this->db->commit();
            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Keep beds.status and rooms.status aligned with active/under_review contracts.
     * Does not override MAINTENANCE or INACTIVE beds/rooms.
     *
     * Coordination note (Module 2 - Van / Module 3 - Viet):
     * All M3 bed/room occupancy updates go through this single helper so that
     * if Module 2 introduces a shared Bed status service in Phase 4, only this
     * method needs to delegate to it (single source of truth).
     */
    public static function syncBedAndRoomStatus(PDO $db, int $bedId): void
    {
        $stmtBed = $db->prepare('SELECT bed_id, room_id, status FROM beds WHERE bed_id = ? FOR UPDATE');
        $stmtBed->execute([$bedId]);
        $bed = $stmtBed->fetch();
        if ($bed === false) {
            return;
        }

        if (in_array($bed['status'], ['AVAILABLE', 'OCCUPIED'], true)) {
            $stmtCount = $db->prepare(
                "SELECT COUNT(*) FROM contracts WHERE bed_id = ? AND status IN ('active', 'under_review')"
            );
            $stmtCount->execute([$bedId]);
            $hasOccupying = (int) $stmtCount->fetchColumn() > 0;
            $targetBedStatus = $hasOccupying ? 'OCCUPIED' : 'AVAILABLE';

            if ($bed['status'] !== $targetBedStatus) {
                $stmtUpd = $db->prepare('UPDATE beds SET status = ? WHERE bed_id = ?');
                $stmtUpd->execute([$targetBedStatus, $bedId]);
            }
        }

        $roomId = (int) $bed['room_id'];
        $stmtRoom = $db->prepare('SELECT room_id, status FROM rooms WHERE room_id = ? FOR UPDATE');
        $stmtRoom->execute([$roomId]);
        $room = $stmtRoom->fetch();
        if ($room !== false && in_array($room['status'], ['AVAILABLE', 'OCCUPIED'], true)) {
            $stmtFree = $db->prepare("SELECT COUNT(*) FROM beds WHERE room_id = ? AND status = 'AVAILABLE'");
            $stmtFree->execute([$roomId]);
            $freeBeds = (int) $stmtFree->fetchColumn();
            $targetRoomStatus = $freeBeds > 0 ? 'AVAILABLE' : 'OCCUPIED';

            if ($room['status'] !== $targetRoomStatus) {
                $stmtUpdRoom = $db->prepare('UPDATE rooms SET status = ? WHERE room_id = ?');
                $stmtUpdRoom->execute([$targetRoomStatus, $roomId]);
            }
        }
    }

    private function hasOtherOccupyingContract(string $column, int $value, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM contracts WHERE {$column} = ? AND status IN ('active', 'under_review')";
        $params = [$value];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}
