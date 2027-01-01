
<?php

class ViolationType extends Model
{
    protected string $table = 'violation_types';

    protected array $fillable = [
        'violation_code',
        'violation_name',
        'points',
        'description',
        'is_active',
    ];

    /**
     * Get all violation types.
     */
    public function all(string $orderBy = ''): array
{
    $sql = 'SELECT *
            FROM violation_types
            ORDER BY id DESC';

    return $this->db->query($sql)->fetchAll();
}

    /**
     * Check whether a violation type is already used.
     */
    public function isUsed(int $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM violation_records
             WHERE violation_type_id = ?'
        );

        $stmt->execute([$id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Validate violation type data.
     */
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = strtoupper(trim($data['violation_code'] ?? ''));
        $name = trim($data['violation_name'] ?? '');
        $points = $data['points'] ?? '';

        if ($code === '') {
            $errors['violation_code'] = 'Violation code is required.';
        } elseif (strlen($code) > 20) {
            $errors['violation_code'] = 'Violation code cannot exceed 20 characters.';
        } elseif (!preg_match('/^[A-Z0-9_-]+$/', $code)) {
            $errors['violation_code'] = 'Violation code can only contain uppercase letters, numbers, hyphens and underscores.';
        } elseif ($this->existsValue('violation_code', $code, $id)) {
            $errors['violation_code'] = 'This violation code already exists.';
        }

        if ($name === '') {
            $errors['violation_name'] = 'Violation name is required.';
        } elseif (mb_strlen($name) > 150) {
            $errors['violation_name'] = 'Violation name cannot exceed 150 characters.';
        }

        if (
            $points === '' ||
            filter_var($points, FILTER_VALIDATE_INT) === false ||
            (int) $points <= 0
        ) {
            $errors['points'] = 'Points must be a positive integer.';
        }

        $isActive = $data['is_active'] ?? 1;

        if (!in_array((string) $isActive, ['0', '1'], true)) {
            $errors['is_active'] = 'Invalid active status.';
        }

        return $errors;
    }
}
