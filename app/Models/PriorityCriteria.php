<?php
/**
 * PriorityCriteria model (Module 3 - Viet).
 * Manages priority categories and point weights used during room allocation.
 */
class PriorityCriteria extends Model
{
    protected string $table = 'priority_criteria';
    protected array $fillable = [
        'criteria_code', 'criteria_name', 'points', 'description', 'is_active',
    ];

    public function allFiltered(string $keyword = '', string $activeFilter = ''): array
    {
        $sql = 'SELECT pc.*, COUNT(ra.id) AS application_count
                  FROM priority_criteria pc
                  LEFT JOIN room_applications ra ON ra.priority_criteria_id = pc.id';
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(pc.criteria_code LIKE ? OR pc.criteria_name LIKE ? OR pc.description LIKE ?)';
            $like = "%$keyword%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($activeFilter === '1' || $activeFilter === '0') {
            $where[] = 'pc.is_active = ?';
            $params[] = (int) $activeFilter;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY pc.id ORDER BY pc.is_active DESC, pc.points DESC, pc.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim((string) ($data['criteria_code'] ?? ''));
        if ($code === '' || strlen($code) > 20 || !preg_match('/^[A-Za-z0-9_-]{2,20}$/', $code)) {
            $errors['criteria_code'] = 'Criteria code must be 2-20 characters (letters, numbers, - or _).';
        } elseif ($this->existsValue('criteria_code', $code, $id)) {
            $errors['criteria_code'] = 'This criteria code already exists.';
        }

        $name = trim((string) ($data['criteria_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['criteria_name'] = 'Criteria name is required (max 150 characters).';
        }

        $pointsRaw = $data['points'] ?? '';
        if ($pointsRaw === '' || filter_var($pointsRaw, FILTER_VALIDATE_INT) === false) {
            $errors['points'] = 'Points must be a whole number.';
        } else {
            $points = (int) $pointsRaw;
            if ($points <= 0 || $points > 1000) {
                $errors['points'] = 'Points must be between 1 and 1000.';
            }
        }

        $description = (string) ($data['description'] ?? '');
        if ($description !== '' && mb_strlen($description) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }

        $isActive = (string) ($data['is_active'] ?? '');
        if (!in_array($isActive, ['0', '1'], true)) {
            $errors['is_active'] = 'Please choose a valid active status.';
        }

        return $errors;
    }
}
