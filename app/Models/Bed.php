<?php
/**
 * Bed model - Module 2 (Van).
 * Table: beds (PK: bed_id), UNIQUE(room_id, bed_number).
 * Fixes:
 *  - Enforce room_types.capacity when adding/editing beds.
 *  - Block changing status/room of a bed that has an active or under_review contract.
 *  - Provide occupyBed() / releaseBed() / findAvailableBeds() for Phase 4.
 */
class Bed extends Model
{
    protected string $table = 'beds';
    protected string $primaryKey = 'bed_id';
    protected array $fillable = [
        'room_id',
        'bed_number',
        'status',
        'notes',
    ];

    public const STATUSES = ['AVAILABLE', 'OCCUPIED', 'MAINTENANCE', 'INACTIVE'];

    // List beds with room, building, and room capacity details + optional keyword search
    public function allWithRoom(string $keyword = ''): array
    {
        $sql = 'SELECT bd.*,
                       r.room_number,
                       r.floor_number,
                       r.gender_type,
                       r.status AS room_status,
                       rt.capacity AS room_capacity,
                       b.building_code,
                       b.building_name
                  FROM beds bd
                  JOIN rooms r ON r.room_id = bd.room_id
                  JOIN room_types rt ON rt.room_type_id = r.room_type_id
                  JOIN buildings b ON b.building_id = r.building_id';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE r.room_number LIKE ?
                         OR b.building_code LIKE ?
                         OR b.building_name LIKE ?
                         OR CAST(bd.bed_number AS CHAR) LIKE ?
                         OR bd.status LIKE ?';
            $like = "%$keyword%";
            $params = [$like, $like, $like, $like, $like];
        }

        $sql .= ' ORDER BY bd.bed_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allRoomsForSelect(): array
    {
        return $this->db->query(
            'SELECT r.room_id, r.room_number, r.floor_number, r.gender_type,
                    rt.capacity,
                    b.building_code, b.building_name
               FROM rooms r
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
               JOIN buildings b ON b.building_id = r.building_id
              ORDER BY b.building_code ASC, r.room_number ASC'
        )->fetchAll();
    }

    // Check if this bed currently has an active or under_review contract
    public function hasActiveContract(int $bedId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM contracts
              WHERE bed_id = ?
                AND LOWER(status) IN ('active', 'under_review')"
        );
        $stmt->execute([$bedId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Find available beds eligible for room allocation (reusable by Module 3).
     */
    public function findAvailableBeds(?string $genderType = null, ?int $roomTypeId = null): array
    {
        $sql = "SELECT bd.bed_id, bd.room_id, bd.bed_number,
                       r.room_number, r.floor_number, r.gender_type, r.room_type_id,
                       rt.type_name, rt.capacity, rt.monthly_fee,
                       b.building_code, b.building_name
                  FROM beds bd
                  JOIN rooms r ON r.room_id = bd.room_id
                  JOIN room_types rt ON rt.room_type_id = r.room_type_id
                  JOIN buildings b ON b.building_id = r.building_id
                 WHERE bd.status = 'AVAILABLE'
                   AND r.status = 'AVAILABLE'
                   AND b.status = 'ACTIVE'
                   AND (SELECT COUNT(*) FROM beds b2 WHERE b2.room_id = r.room_id AND b2.status = 'OCCUPIED') < rt.capacity";
        $params = [];

        if ($genderType !== null && $genderType !== '') {
            $sql .= ' AND r.gender_type = ?';
            $params[] = strtoupper($genderType);
        }

        if ($roomTypeId !== null && $roomTypeId > 0) {
            $sql .= ' AND r.room_type_id = ?';
            $params[] = $roomTypeId;
        }

        $sql .= ' ORDER BY b.building_code ASC, r.floor_number ASC, r.room_number ASC, bd.bed_number ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mark a bed as OCCUPIED and sync its room status.
     */
    public function occupyBed(int $bedId): array
    {
        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT bd.bed_id, bd.room_id, bd.status AS bed_status,
                        r.status AS room_status, r.room_number,
                        b.status AS building_status,
                        rt.capacity
                   FROM beds bd
                   JOIN rooms r ON r.room_id = bd.room_id
                   JOIN buildings b ON b.building_id = r.building_id
                   JOIN room_types rt ON rt.room_type_id = r.room_type_id
                  WHERE bd.bed_id = ?
                  FOR UPDATE'
            );
            $stmt->execute([$bedId]);
            $row = $stmt->fetch();

            if ($row === false) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Bed not found.'];
            }

            if ($row['bed_status'] !== 'AVAILABLE') {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => "Cannot assign: this bed is currently {$row['bed_status']}."];
            }

            if ($row['building_status'] !== 'ACTIVE') {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Cannot assign: the building of this room is INACTIVE.'];
            }

            if (in_array($row['room_status'], ['MAINTENANCE', 'INACTIVE'], true)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => "Cannot assign: room {$row['room_number']} is currently {$row['room_status']}."];
            }

            $roomId   = (int) $row['room_id'];
            $capacity = (int) $row['capacity'];
            $occupied = $this->countOccupiedInRoom($roomId);

            if ($occupied >= $capacity) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => "Cannot assign: room {$row['room_number']} has reached its maximum capacity ($capacity beds)."];
            }

            $update = $this->db->prepare("UPDATE beds SET status = 'OCCUPIED' WHERE bed_id = ?");
            $update->execute([$bedId]);

            $roomModel = new Room();
            if (method_exists($roomModel, 'syncStatus')) {
                $roomModel->syncStatus($roomId);
            }

            if ($startedTx) {
                $this->db->commit();
            }

            return ['ok' => true, 'message' => 'Bed assigned (OCCUPIED). Room status updated automatically.'];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mark an OCCUPIED bed back to AVAILABLE and sync its room status.
     * Blocks release if the bed still has an active or under_review contract.
     */
    public function releaseBed(int $bedId): array
    {
        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT bed_id, room_id, status
                   FROM beds
                  WHERE bed_id = ?
                  FOR UPDATE'
            );
            $stmt->execute([$bedId]);
            $row = $stmt->fetch();

            if ($row === false) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Bed not found.'];
            }

            if ($row['status'] !== 'OCCUPIED') {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => "Cannot release: this bed is currently {$row['status']}, not OCCUPIED."];
            }

            if ($this->hasActiveContract($bedId)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Cannot release: this bed still has an active or under-review contract.'];
            }

            $update = $this->db->prepare("UPDATE beds SET status = 'AVAILABLE' WHERE bed_id = ?");
            $update->execute([$bedId]);

            $roomModel = new Room();
            if (method_exists($roomModel, 'syncStatus')) {
                $roomModel->syncStatus((int) $row['room_id']);
            }

            if ($startedTx) {
                $this->db->commit();
            }

            return ['ok' => true, 'message' => 'Bed released (AVAILABLE). Room status updated automatically.'];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function getRoomWithCapacity(int $roomId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.room_id, r.room_number, r.status, rt.capacity
               FROM rooms r
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              WHERE r.room_id = ?'
        );
        $stmt->execute([$roomId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    private function countBedsInRoom(int $roomId, ?int $exceptId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM beds WHERE room_id = ?';
        $params = [$roomId];
        if ($exceptId !== null) {
            $sql .= ' AND bed_id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function countOccupiedInRoom(int $roomId, ?int $exceptId = null): int
    {
        $sql = "SELECT COUNT(*) FROM beds WHERE room_id = ? AND status = 'OCCUPIED'";
        $params = [$roomId];
        if ($exceptId !== null) {
            $sql .= ' AND bed_id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // Check composite UNIQUE(room_id, bed_number)
    private function existsInRoom(int $roomId, int $bedNumber, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM beds WHERE room_id = ? AND bed_number = ?';
        $params = [$roomId, $bedNumber];
        if ($exceptId !== null) {
            $sql .= ' AND bed_id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $currentBed = $id !== null ? $this->find($id) : null;
        $hasActiveContract = $id !== null ? $this->hasActiveContract($id) : false;

        $roomId = (int) ($data['room_id'] ?? 0);
        $room = $roomId > 0 ? $this->getRoomWithCapacity($roomId) : null;
        if ($room === null) {
            $errors['room_id'] = 'Please choose a valid room.';
        } else {
            if ($hasActiveContract && $currentBed !== null && (int) $currentBed['room_id'] !== $roomId) {
                $errors['room_id'] = 'Cannot move this bed to another room while it has an active or under-review contract.';
            } else {
                $capacity = (int) $room['capacity'];
                $existingBeds = $this->countBedsInRoom($roomId, $id);
                if ($existingBeds >= $capacity) {
                    $errors['room_id'] = "Cannot add bed: room {$room['room_number']} has reached its maximum capacity ($capacity beds).";
                }
            }
        }

        $bedNumber = (int) ($data['bed_number'] ?? 0);
        if ($bedNumber < 1 || $bedNumber > 50) {
            $errors['bed_number'] = 'Bed number must be between 1 and 50.';
        } elseif ($room !== null && $this->existsInRoom($roomId, $bedNumber, $id)) {
            $errors['bed_number'] = 'This bed number already exists in the selected room.';
        }

        $status = $data['status'] ?? '';
        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        } elseif ($hasActiveContract && $currentBed !== null && $status !== $currentBed['status']) {
            $errors['status'] = 'Cannot change bed status while it has an active or under-review contract.';
        } elseif ($status === 'OCCUPIED' && $room !== null) {
            if (in_array($room['status'], ['MAINTENANCE', 'INACTIVE'], true)) {
                $errors['status'] = "Cannot set bed to OCCUPIED while room {$room['room_number']} is {$room['status']}.";
            } elseif ($this->countOccupiedInRoom($roomId, $id) >= (int) $room['capacity']) {
                $errors['status'] = "Cannot set bed to OCCUPIED: room capacity ({$room['capacity']} beds) is full.";
            }
        }

        if ($data['notes'] !== null && mb_strlen((string) $data['notes']) > 1000) {
            $errors['notes'] = 'Notes must be at most 1000 characters.';
        }

        return $errors;
    }
}