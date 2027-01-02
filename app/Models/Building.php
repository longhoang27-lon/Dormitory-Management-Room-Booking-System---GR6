<?php
/**
 * Building model - Module 2 (Van).
 * Table: buildings (PK: building_id), UNIQUE(building_code).
 */
class Building extends Model
{
    protected string $table = 'buildings';
    protected string $primaryKey = 'building_id';
    protected array $fillable = [
        'building_code',
        'building_name',
        'address',
        'description',
        'status',
    ];

    public const STATUSES = ['ACTIVE', 'INACTIVE'];

    // List buildings with optional keyword search
    public function search(string $keyword = ''): array
    {
        $sql = 'SELECT * FROM buildings';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE building_code LIKE ?
                         OR building_name LIKE ?
                         OR address LIKE ?
                         OR status LIKE ?';
            $like = "%$keyword%";
            $params = [$like, $like, $like, $like];
        }

        $sql .= ' ORDER BY building_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim((string) ($data['building_code'] ?? ''));
        if ($code === '' || mb_strlen($code) > 20) {
            $errors['building_code'] = 'Building code is required (max 20 characters).';
        } elseif ($this->existsValue('building_code', $code, $id)) {
            $errors['building_code'] = 'This building code already exists.';
        }

        $name = trim((string) ($data['building_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['building_name'] = 'Building name is required (max 100 characters).';
        }

        if ($data['address'] !== null && mb_strlen((string) $data['address']) > 255) {
            $errors['address'] = 'Address must be at most 255 characters.';
        }

        if ($data['description'] !== null && mb_strlen((string) $data['description']) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        return $errors;
    }
}