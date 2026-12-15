<?php
class Faculty extends Model
{
    protected string $table = 'faculties';
    protected array $fillable = ['faculty_code', 'faculty_name'];

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];
        $code = trim($data['faculty_code'] ?? '');
        if ($code === '' || strlen($code) > 10) {
            $errors['faculty_code'] = 'Code is required (max 10 characters).';
        } elseif ($this->existsValue('faculty_code', $code, $id)) {
            $errors['faculty_code'] = 'This code already exists.';
        }
        if (trim($data['faculty_name'] ?? '') === '') {
            $errors['faculty_name'] = 'Name is required.';
        }
        return $errors;
    }
}
