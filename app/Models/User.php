<?php
class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['role_id', 'username', 'password_hash', 'status'];

    // Account + role name in one query (JOIN roles)
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, r.role_name
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE u.username = ?'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];
        if (trim($data['username'] ?? '') === '') {
            $errors['username'] = 'Username is required.';
        } elseif ($this->existsValue('username', $data['username'], $id)) {
            $errors['username'] = 'This username is already used.';
        }
        return $errors;
    }
}
