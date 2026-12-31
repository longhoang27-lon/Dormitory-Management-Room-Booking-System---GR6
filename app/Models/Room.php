<?php
/**
 * Room model - Module 2 (Van).
 * Table: rooms (PK: room_id), UNIQUE(building_id, room_number), CHECK(floor_number >= 1).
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

    // List rooms joined with building and room type details + optional keyword search
    public function allWithDetails(string $keyword = ''): array
    {
        $sql = 'SELECT r.*,
                       b.building_code,
                       b.building_name,
                       rt.type_name,
                       rt.capacity,
                       rt.monthly_fee
                  FROM rooms r
                  JOIN buildings b ON b.building_id = r.building_id
                  JOIN room_types rt ON rt.room_type_id = r.room_type_id';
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

    // Dropdown data for buildings (table CRUD belongs to Phase 3B)
    public function allBuildings(): array
    {
        return $this->db->query(
            'SELECT building_id, building_code, building_name, status
               FROM buildings
              ORDER BY building_code ASC'
        )->fetchAll();
    }

    // Dropdown data for room types (table CRUD belongs to Phase 3B)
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

    private function roomTypeExists(int $roomTypeId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM room_types WHERE room_type_id = ?');
        $stmt->execute([$roomTypeId]);
        return (int) $stmt->fetchColumn() > 0;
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
        if ($roomTypeId <= 0 || !$this->roomTypeExists($roomTypeId)) {
            $errors['room_type_id'] = 'Please choose a valid room type.';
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