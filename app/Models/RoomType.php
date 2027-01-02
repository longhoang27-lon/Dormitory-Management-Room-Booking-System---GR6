<?php
/**
 * RoomType model - Module 2 (Van).
 * Table: room_types (PK: room_type_id), UNIQUE(type_name), CHECK(capacity > 0).
 */
class RoomType extends Model
{
    protected string $table = 'room_types';
    protected string $primaryKey = 'room_type_id';
    protected array $fillable = [
        'type_name',
        'capacity',
        'monthly_fee',
        'description',
        'is_active',
    ];

    // List room types with optional keyword search
    public function search(string $keyword = ''): array
    {
        $sql = 'SELECT * FROM room_types';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE type_name LIKE ?
                         OR description LIKE ?
                         OR CAST(capacity AS CHAR) LIKE ?';
            $like = "%$keyword%";
            $params = [$like, $like, $like];
        }

        $sql .= ' ORDER BY room_type_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $name = trim((string) ($data['type_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50) {
            $errors['type_name'] = 'Type name is required (max 50 characters).';
        } elseif ($this->existsValue('type_name', $name, $id)) {
            $errors['type_name'] = 'This room type name already exists.';
        }

        $capacityRaw = trim((string) ($data['capacity'] ?? ''));
        $capacity = filter_var($capacityRaw, FILTER_VALIDATE_INT);
        if ($capacity === false || $capacity < 1 || $capacity > 50) {
            $errors['capacity'] = 'Capacity must be an integer between 1 and 50.';
        }

        $feeRaw = trim((string) ($data['monthly_fee'] ?? ''));
        if ($feeRaw === '' || !is_numeric($feeRaw)) {
            $errors['monthly_fee'] = 'Monthly fee must be a valid number.';
        } else {
            $fee = (float) $feeRaw;
            if ($fee < 0 || $fee > 9999999999.99) {
                $errors['monthly_fee'] = 'Monthly fee must be between 0 and 9,999,999,999.99.';
            }
        }

        if ($data['description'] !== null && mb_strlen((string) $data['description']) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }

        if (!in_array((string) ($data['is_active'] ?? ''), ['0', '1'], true)) {
            $errors['is_active'] = 'Please choose Active or Inactive.';
        }

        return $errors;
    }
}