<?php
/**
 * Room model - Module 2 (Van).
 * Table: rooms (PK: room_id), UNIQUE(building_id, room_number), CHECK(floor_number >= 1).
 * Phase 4: room occupancy summary, capacity protection, and automatic status sync.
 */
class Room extends Model
{
    protected string $table = 'rooms';
    protected string $primaryKey = 'room_id';
    protected array $fillable = [
        'building_id',
        'room_type_id',
        'floor_number',
        'room_number',
        'gender_type',
        'area_m2',
        'status',
        'description',
    ];

    public const GENDER_TYPES = ['MALE', 'FEMALE'];
    public const STATUSES     = ['AVAILABLE', 'OCCUPIED', 'MAINTENANCE', 'INACTIVE'];

    // List rooms joined with building, room type, and live bed counts
    public function allWithDetails(string $keyword = ''): array
    {
        $sql = "SELECT r.*,
                       b.building_code,
                       b.building_name,
                       rt.type_name,
                       rt.capacity,
                       rt.monthly_fee,
                       (SELECT COUNT(*) FROM beds bd WHERE bd.room_id = r.room_id) AS total_beds,
                       (SELECT COUNT(*) FROM beds bd WHERE bd.room_id = r.room_id AND bd.status = 'OCCUPIED') AS occupied_beds,
                       (SELECT COUNT(*) FROM beds bd WHERE bd.room_id = r.room_id AND bd.status = 'AVAILABLE') AS available_beds
                  FROM rooms r
                  JOIN buildings b ON b.building_id = r.building_id
                  JOIN room_types rt ON rt.room_type_id = r.room_type_id";
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE r.room_number LIKE ?
                         OR b.building_code LIKE ?
                         OR b.building_name LIKE ?
                         OR rt.type_name LIKE ?';
            $like = "%$keyword%";
            $params = [$like, $like, $like, $like];
        }

        $sql .= ' ORDER BY r.room_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Automatically sync room status (AVAILABLE <-> OCCUPIED) based on its beds and capacity.
     * Rooms marked MAINTENANCE or INACTIVE are kept unchanged.
     * Single source of truth: called by Bed model/controller and Module 3 (contracts).
     */
    public function syncStatus(int $roomId): void
    {
        $stmt = $this->db->prepare(
            'SELECT r.status, rt.capacity
               FROM rooms r
               JOIN room_types rt ON rt.room_type_id = r.room_type_id
              WHERE r.room_id = ?'
        );
        $stmt->execute([$roomId]);
        $room = $stmt->fetch();

        if ($room === false || in_array($room['status'], ['MAINTENANCE', 'INACTIVE'], true)) {
            return;
        }

        $countStmt = $this->db->prepare(
            "SELECT SUM(CASE WHEN status = 'OCCUPIED' THEN 1 ELSE 0 END) AS occupied_beds,
                    SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) AS available_beds
               FROM beds
              WHERE room_id = ?"
        );
        $countStmt->execute([$roomId]);
        $counts = $countStmt->fetch();

        $occupied  = (int) ($counts['occupied_beds'] ?? 0);
        $available = (int) ($counts['available_beds'] ?? 0);
        $capacity  = (int) $room['capacity'];

        $newStatus = ($occupied > 0 && ($available === 0 || $occupied >= $capacity))
            ? 'OCCUPIED'
            : 'AVAILABLE';

        if ($newStatus !== $room['status']) {
            $update = $this->db->prepare('UPDATE rooms SET status = ? WHERE room_id = ?');
            $update->execute([$newStatus, $roomId]);
        }
    }

    public function allBuildings(): array
    {
        return $this->db->query(
            'SELECT building_id, building_code, building_name, status
               FROM buildings
              ORDER BY building_code ASC'
        )->fetchAll();
    }

    public function allRoomTypes(): array
    {
        return $this->db->query(
            'SELECT room_type_id, type_name, capacity, monthly_fee, is_active
               FROM room_types
              ORDER BY type_name ASC'
        )->fetchAll();
    }

    private function buildingExists(int $buildingId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM buildings WHERE building_id = ?');
        $stmt->execute([$buildingId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function getRoomTypeCapacity(int $roomTypeId): ?int
    {
        $stmt = $this->db->prepare('SELECT capacity FROM room_types WHERE room_type_id = ?');
        $stmt->execute([$roomTypeId]);
        $val = $stmt->fetchColumn();
        return $val === false ? null : (int) $val;
    }

    private function countBedsInRoom(int $roomId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM beds WHERE room_id = ?');
        $stmt->execute([$roomId]);
        return (int) $stmt->fetchColumn();
    }

    // Check composite UNIQUE(building_id, room_number)
    private function existsInBuilding(int $buildingId, string $roomNumber, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM rooms WHERE building_id = ? AND room_number = ?';
        $params = [$buildingId, $roomNumber];
        if ($exceptId !== null) {
            $sql .= ' AND room_id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $buildingId = (int) ($data['building_id'] ?? 0);
        if ($buildingId <= 0 || !$this->buildingExists($buildingId)) {
            $errors['building_id'] = 'Please choose a valid building.';
        }

        $roomTypeId = (int) ($data['room_type_id'] ?? 0);
        $newCapacity = $roomTypeId > 0 ? $this->getRoomTypeCapacity($roomTypeId) : null;
        if ($newCapacity === null) {
            $errors['room_type_id'] = 'Please choose a valid room type.';
        } elseif ($id !== null) {
            $currentBeds = $this->countBedsInRoom($id);
            if ($currentBeds > $newCapacity) {
                $errors['room_type_id'] = "Cannot change room type: this room currently has $currentBeds beds, which exceeds the capacity ($newCapacity).";
            }
        }

        $floor = (int) ($data['floor_number'] ?? 0);
        if ($floor < 1 || $floor > 100) {
            $errors['floor_number'] = 'Floor number must be between 1 and 100.';
        }

        $roomNumber = trim((string) ($data['room_number'] ?? ''));
        if ($roomNumber === '' || mb_strlen($roomNumber) > 20) {
            $errors['room_number'] = 'Room number is required (max 20 characters).';
        } elseif ($buildingId > 0 && $this->existsInBuilding($buildingId, $roomNumber, $id)) {
            $errors['room_number'] = 'This room number already exists in the selected building.';
        }

        if (!in_array($data['gender_type'] ?? '', self::GENDER_TYPES, true)) {
            $errors['gender_type'] = 'Please choose a gender type (MALE or FEMALE).';
        }

        if ($data['area_m2'] !== null && $data['area_m2'] !== '') {
            if (!is_numeric($data['area_m2'])) {
                $errors['area_m2'] = 'Area must be a valid number.';
            } else {
                $area = (float) $data['area_m2'];
                if ($area <= 0 || $area > 999999.99) {
                    $errors['area_m2'] = 'Area must be greater than 0 and at most 999999.99 m2.';
                }
            }
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        if ($data['description'] !== null && mb_strlen((string) $data['description']) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }

        return $errors;
    }
}