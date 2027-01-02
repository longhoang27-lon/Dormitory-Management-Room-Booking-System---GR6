<?php
/**
 * Bed model - Module 2 (Van).
 * Table: beds (PK: bed_id), UNIQUE(room_id, bed_number).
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

    // List beds with room and building information + optional keyword search
    public function allWithRoom(string $keyword = ''): array
    {
        $sql = 'SELECT bd.*,
                       r.room_number,
                       r.floor_number,
                       r.gender_type,
                       b.building_code,
                       b.building_name
                  FROM beds bd
                  JOIN rooms r ON r.room_id = bd.room_id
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
                    b.building_code, b.building_name
               FROM rooms r
               JOIN buildings b ON b.building_id = r.building_id
              ORDER BY b.building_code ASC, r.room_number ASC'
        )->fetchAll();
    }

    private function roomExists(int $roomId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM rooms WHERE room_id = ?');
        $stmt->execute([$roomId]);
        return (int) $stmt->fetchColumn() > 0;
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

        $roomId = (int) ($data['room_id'] ?? 0);
        if ($roomId <= 0 || !$this->roomExists($roomId)) {
            $errors['room_id'] = 'Please choose a valid room.';
        }

        $bedNumber = (int) ($data['bed_number'] ?? 0);
        if ($bedNumber < 1 || $bedNumber > 50) {
            $errors['bed_number'] = 'Bed number must be between 1 and 50.';
        } elseif ($roomId > 0 && $this->existsInRoom($roomId, $bedNumber, $id)) {
            $errors['bed_number'] = 'This bed number already exists in the selected room.';
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        if ($data['notes'] !== null && mb_strlen((string) $data['notes']) > 1000) {
            $errors['notes'] = 'Notes must be at most 1000 characters.';
        }

        return $errors;
    }
}