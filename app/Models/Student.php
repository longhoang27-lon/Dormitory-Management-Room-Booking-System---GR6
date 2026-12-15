<?php
/**
 * Student model - SAMPLE TABLE for the whole group.
 * Copy this file when you build the model for your own table.
 */
class Student extends Model
{
    protected string $table = 'students';
    protected array $fillable = [
        'student_code', 'full_name', 'gender', 'date_of_birth', 'email',
        'phone', 'faculty_id', 'intake_year', 'status',
    ];

    public const GENDERS  = ['male', 'female'];
    public const STATUSES = ['active', 'suspended', 'graduated'];

    // List with the faculty name (JOIN) and an optional keyword search
    public function allWithFaculty(string $keyword = ''): array
    {
        $sql = 'SELECT s.*, f.faculty_name
                  FROM students s
                  JOIN faculties f ON f.id = s.faculty_id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE s.student_code LIKE ? OR s.full_name LIKE ?';
            $params = ["%$keyword%", "%$keyword%"];
        }
        $sql .= ' ORDER BY s.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Profile of the logged-in student (role "student")
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, f.faculty_name
               FROM students s
               JOIN faculties f ON f.id = s.faculty_id
              WHERE s.user_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Server-side validation (the JS checks in the browser can be bypassed,
    // so PHP must check everything again)
    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim($data['student_code'] ?? '');
        if (!preg_match('/^[0-9]{8}$/', $code)) {
            $errors['student_code'] = 'Student code must be exactly 8 digits.';
        } elseif ($this->existsValue('student_code', $code, $id)) {
            $errors['student_code'] = 'This student code already exists.';
        }

        $name = trim($data['full_name'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['full_name'] = 'Full name is required (max 100 characters).';
        }

        if (!in_array($data['gender'] ?? '', self::GENDERS, true)) {
            $errors['gender'] = 'Please choose a gender.';
        }

        $dob = DateTime::createFromFormat('Y-m-d', $data['date_of_birth'] ?? '');
        if (!$dob || $dob->format('Y-m-d') !== ($data['date_of_birth'] ?? '')) {
            $errors['date_of_birth'] = 'Date of birth is not a valid date.';
        } else {
            $age = $dob->diff(new DateTime('today'))->y;
            if ($age < 16 || $age > 60) {
                $errors['date_of_birth'] = 'Age must be between 16 and 60.';
            }
        }

        $email = trim($data['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email is not valid.';
        } elseif ($this->existsValue('email', $email, $id)) {
            $errors['email'] = 'This email is already used.';
        }

        $phone = trim((string) ($data['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^0[0-9]{9}$/', $phone)) {
            $errors['phone'] = 'Phone must be 10 digits and start with 0.';
        }

        $facultyId = (int) ($data['faculty_id'] ?? 0);
        if ($facultyId <= 0 || (new Faculty())->find($facultyId) === null) {
            $errors['faculty_id'] = 'Please choose a faculty.';
        }

        $year = (int) ($data['intake_year'] ?? 0);
        $maxYear = (int) date('Y') + 1;
        if ($year < 2000 || $year > $maxYear) {
            $errors['intake_year'] = "Intake year must be between 2000 and $maxYear.";
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a status.';
        }

        return $errors;
    }
}
