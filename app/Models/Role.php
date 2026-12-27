<?php
/**
 * Role model - table "roles" (admin, student).
 * Model Role - bảng "roles" (admin, student).
 *
 * Used now by the users form (role dropdown) and later by CRUD roles (GĐ3B).
 * Bây giờ dùng cho ô chọn vai trò trong form users, sau này dùng lại cho CRUD roles (GĐ3B).
 */
class Role extends Model
{
    protected string $table = 'roles';
    protected array $fillable = ['role_name', 'description'];

    // The code checks these names (Auth::isAdmin() looks for 'admin'),
    // so they can never be renamed or deleted.
    // Code kiểm tra đúng các tên này (Auth::isAdmin() tìm 'admin'),
    // nên không bao giờ được đổi tên hay xoá.
    public const SYSTEM_ROLES = ['admin', 'student'];

    // List with how many accounts use each role (LEFT JOIN so a role with 0 accounts still shows)
    // Danh sách kèm số tài khoản đang dùng mỗi vai trò (LEFT JOIN để vai trò 0 tài khoản vẫn hiện)
    public function allWithUserCount(): array
    {
        return $this->db->query(
            'SELECT r.*, COUNT(u.id) AS user_count
               FROM roles r
               LEFT JOIN users u ON u.role_id = r.id
              GROUP BY r.id
              ORDER BY r.id'
        )->fetchAll();
    }

    public function isSystemRole(array $role): bool
    {
        return in_array($role['role_name'], self::SYSTEM_ROLES, true);
    }

    // Server-side rules for a role / Kiểm tra dữ liệu phía server cho 1 vai trò
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $name = trim($data['role_name'] ?? '');
        // Lowercase letters and "_" only, because Auth compares the name in code ('admin')
        // Chỉ chữ thường và "_", vì Auth so sánh tên vai trò trong code ('admin')
        if (!preg_match('/^[a-z_]{2,30}$/', $name)) {
            $errors['role_name'] = 'Role name: 2-30 lowercase letters or "_".';
        } elseif ($this->existsValue('role_name', $name, $id)) {
            $errors['role_name'] = 'This role name already exists.';
        } elseif ($id !== null) {
            // A system role keeps its name / Vai trò hệ thống giữ nguyên tên
            $old = $this->find($id);
            if ($old !== null && $this->isSystemRole($old) && $old['role_name'] !== $name) {
                $errors['role_name'] = 'The role "' . $old['role_name'] . '" is used by the code and cannot be renamed.';
            }
        }

        if (mb_strlen((string) ($data['description'] ?? '')) > 255) {
            $errors['description'] = 'Description is at most 255 characters.';
        }

        return $errors;
    }
}
