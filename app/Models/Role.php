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
        }

        if (mb_strlen((string) ($data['description'] ?? '')) > 255) {
            $errors['description'] = 'Description is at most 255 characters.';
        }

        return $errors;
    }
}
