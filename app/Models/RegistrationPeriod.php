<?php
/**
 * RegistrationPeriod model (Module 3 - Viet).
 * Manages time windows when students may submit room applications.
 */
class RegistrationPeriod extends Model
{
    protected string $table = 'registration_periods';
    protected array $fillable = [
        'period_code', 'period_name', 'academic_year', 'semester',
        'open_at', 'close_at', 'status',
    ];

    public const SEMESTERS = ['1', '2', 'summer'];
    public const STATUSES  = ['open', 'closed'];

    // List periods with application counts and optional keyword/status filter
    public function allFiltered(string $keyword = '', string $status = ''): array
    {
        $sql = 'SELECT rp.*, COUNT(ra.id) AS application_count
                  FROM registration_periods rp
                  LEFT JOIN room_applications ra ON ra.period_id = rp.id';
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(rp.period_code LIKE ? OR rp.period_name LIKE ? OR rp.academic_year LIKE ?)';
            $like = "%$keyword%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'rp.status = ?';
            $params[] = $status;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY rp.id ORDER BY rp.open_at DESC, rp.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $code = trim((string) ($data['period_code'] ?? ''));
        if ($code === '' || strlen($code) > 20 || !preg_match('/^[A-Za-z0-9_-]{2,20}$/', $code)) {
            $errors['period_code'] = 'Period code must be 2-20 characters (letters, numbers, - or _).';
        } elseif ($this->existsValue('period_code', $code, $id)) {
            $errors['period_code'] = 'This period code already exists.';
        }

        $name = trim((string) ($data['period_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['period_name'] = 'Period name is required (max 100 characters).';
        }

        $year = trim((string) ($data['academic_year'] ?? ''));
        if (!preg_match('/^(\d{4})-(\d{4})$/', $year, $m)) {
            $errors['academic_year'] = 'Academic year must use format YYYY-YYYY (e.g. 2026-2027).';
        } else {
            $y1 = (int) $m[1];
            $y2 = (int) $m[2];
            if ($y1 < 2000 || $y1 > 2100 || $y2 !== $y1 + 1) {
                $errors['academic_year'] = 'Second year must equal first year + 1 (e.g. 2026-2027).';
            }
        }

        if (!in_array($data['semester'] ?? '', self::SEMESTERS, true)) {
            $errors['semester'] = 'Please choose a valid semester.';
        }

        $openRaw  = (string) ($data['open_at'] ?? '');
        $closeRaw = (string) ($data['close_at'] ?? '');
        $openDt   = $this->parseDateTime($openRaw);
        $closeDt  = $this->parseDateTime($closeRaw);

        if ($openDt === null) {
            $errors['open_at'] = 'Open date/time is required and must be valid.';
        }

        if ($closeDt === null) {
            $errors['close_at'] = 'Close date/time is required and must be valid.';
        } elseif ($openDt !== null && $closeDt <= $openDt) {
            $errors['close_at'] = 'Close date/time must be strictly after open date/time.';
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        return $errors;
    }

    // Normalize HTML datetime-local ("Y-m-d\TH:i") or SQL datetime to "Y-m-d H:i:s"
    public static function normalizeDateTime(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $normalized = str_replace('T', ' ', $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized)) {
            $normalized .= ':00';
        }
        return $normalized;
    }

    // Format SQL datetime for HTML <input type="datetime-local">
    public static function toInputDateTime(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', self::normalizeDateTime($value));
        return $dt ? $dt->format('Y-m-d\TH:i') : str_replace(' ', 'T', substr($value, 0, 16));
    }

    private function parseDateTime(string $value): ?DateTime
    {
        if ($value === '') {
            return null;
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $value) {
            return null;
        }
        return $dt;
    }
}
