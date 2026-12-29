<?php
/**
 * User model - table "users" (login accounts).
 */
class User extends Model
{
    protected string $table = 'users';
    // "password" is NOT here: the controller turns it into password_hash first.
    protected array $fillable = ['role_id', 'username', 'password_hash', 'status'];

    public const STATUSES = ['active', 'locked'];

    // Account + role name in one query (JOIN roles) - used by login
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

    // List for the admin page: role name + linked student, optional search
    // password_hash is NOT selected, so it can never reach the view.
    public function allWithRole(string $keyword = ''): array
    {
        $sql = 'SELECT u.id, u.username, u.status, u.created_at, u.role_id,
                       r.role_name, s.student_code, s.full_name
                  FROM users u
                  JOIN roles r ON r.id = u.role_id
                  LEFT JOIN students s ON s.user_id = u.id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE u.username LIKE ? OR s.full_name LIKE ?';
            $params = ["%$keyword%", "%$keyword%"];
        }
        $sql .= ' ORDER BY u.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Server-side validation. $id = null when adding, the user id when editing.
     * $data['password'] / $data['password_confirm'] come from the form (plain text).
     */
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $username = trim($data['username'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
            $errors['username'] = 'Username: 3-50 letters, digits, "_" or ".".';
        } elseif ($this->existsValue('username', $username, $id)) {
            $errors['username'] = 'This username is already used.';
        }

        // The role must really exist in table roles
        $roleId = (int) ($data['role_id'] ?? 0);
        if ($roleId <= 0 || (new Role())->find($roleId) === null) {
            $errors['role_id'] = 'Please choose a role.';
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a status.';
        }

        // Password: required when adding; when editing, empty = keep the old one
        $password = (string) ($data['password'] ?? '');
        if ($id === null && $password === '') {
            $errors['password'] = 'Password is required.';
        } elseif ($password !== '') {
            // 72 = longest password bcrypt (PASSWORD_DEFAULT) really uses
            if (strlen($password) < 8 || strlen($password) > 72) {
                $errors['password'] = 'Password must be 8-72 characters.';
            } elseif ($password !== (string) ($data['password_confirm'] ?? '')) {
                $errors['password_confirm'] = 'Passwords do not match.';
            }
        }

        return $errors;
    }
}
