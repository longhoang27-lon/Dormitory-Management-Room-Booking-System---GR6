<?php
/**
 * Faculty model - table "faculties" (study programs, also used by room allocation).
 * Model Faculty - bảng "faculties" (khoa / chương trình học, cũng dùng khi xếp phòng).
 */
class Faculty extends Model
{
    protected string $table = 'faculties';
    protected array $fillable = ['faculty_code', 'faculty_name'];

    // List with how many students each faculty has, optional search
    // Danh sách kèm số sinh viên của mỗi khoa, có tìm kiếm
    public function allWithStudentCount(string $keyword = ''): array
    {
        $sql = 'SELECT f.*, COUNT(s.id) AS student_count
                  FROM faculties f
                  LEFT JOIN students s ON s.faculty_id = f.id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE f.faculty_code LIKE ? OR f.faculty_name LIKE ?';
            $params = ["%$keyword%", "%$keyword%"];
        }
        $sql .= ' GROUP BY f.id ORDER BY f.faculty_code';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Server-side validation / Kiểm tra phía server
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        // Code: 2-10 capital letters or digits, e.g. MIS / Mã: 2-10 chữ in hoa hoặc số, vd. MIS
        $code = trim($data['faculty_code'] ?? '');
        if (!preg_match('/^[A-Z0-9]{2,10}$/', $code)) {
            $errors['faculty_code'] = 'Code: 2-10 capital letters or digits (e.g. MIS).';
        } elseif ($this->existsValue('faculty_code', $code, $id)) {
            $errors['faculty_code'] = 'This code already exists.';
        }

        $name = trim($data['faculty_name'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['faculty_name'] = 'Name is required (max 100 characters).';
        }

        return $errors;
    }
}
