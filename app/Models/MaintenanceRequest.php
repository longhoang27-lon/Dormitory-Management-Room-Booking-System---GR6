<?php
/**
 * MaintenanceRequest model - Module 2 (Van).
 * Table: maintenance_requests (PK: request_id).
 * Foreign keys: room_id -> rooms(room_id), reported_by_user_id & assigned_to_user_id -> users(id).
 */
class MaintenanceRequest extends Model
{
    protected string $table = 'maintenance_requests';
    protected string $primaryKey = 'request_id';
    protected array $fillable = [
        'room_id',
        'reported_by_user_id',
        'assigned_to_user_id',
        'category',
        'title',
        'description',
        'priority',
        'status',
        'scheduled_date',
        'completed_at',
        'resolution_notes',
    ];

    public const CATEGORIES = ['ELECTRICAL', 'WATER', 'FURNITURE', 'OTHER'];
    public const PRIORITIES = ['LOW', 'MEDIUM', 'HIGH', 'URGENT'];
    public const STATUSES   = ['PENDING', 'APPROVED', 'IN_PROGRESS', 'COMPLETED', 'REJECTED', 'CANCELLED'];

    // List requests joined with room, building, reporter and assignee usernames
    public function allWithDetails(string $keyword = ''): array
    {
        $sql = 'SELECT mr.*,
                       r.room_number,
                       b.building_code,
                       rep.username AS reporter_username,
                       asg.username AS assignee_username
                  FROM maintenance_requests mr
                  JOIN rooms r ON r.room_id = mr.room_id
                  JOIN buildings b ON b.building_id = r.building_id
                  JOIN users rep ON rep.id = mr.reported_by_user_id
                  LEFT JOIN users asg ON asg.id = mr.assigned_to_user_id';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' WHERE mr.title LIKE ?
                         OR r.room_number LIKE ?
                         OR b.building_code LIKE ?
                         OR rep.username LIKE ?
                         OR mr.category LIKE ?
                         OR mr.status LIKE ?';
            $like = "%$keyword%";
            $params = [$like, $like, $like, $like, $like, $like];
        }

        $sql .= ' ORDER BY mr.request_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allRoomsForSelect(): array
    {
        return $this->db->query(
            'SELECT r.room_id, r.room_number, b.building_code
               FROM rooms r
               JOIN buildings b ON b.building_id = r.building_id
              ORDER BY b.building_code ASC, r.room_number ASC'
        )->fetchAll();
    }

    public function allUsersForSelect(): array
    {
        return $this->db->query(
            'SELECT u.id, u.username, ro.role_name
               FROM users u
               JOIN roles ro ON ro.id = u.role_id
              ORDER BY ro.role_name ASC, u.username ASC'
        )->fetchAll();
    }

    private function roomExists(int $roomId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM rooms WHERE room_id = ?');
        $stmt->execute([$roomId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function userExists(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Convert HTML datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME (YYYY-MM-DD HH:MM:SS)
    public function normalizeDateTime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        if (strlen($value) === 16) {
            $value .= ':00';
        }
        return $value;
    }

    private function isValidDateTime(string $value): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        return $dt !== false && $dt->format('Y-m-d H:i:s') === $value;
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $roomId = (int) ($data['room_id'] ?? 0);
        if ($roomId <= 0 || !$this->roomExists($roomId)) {
            $errors['room_id'] = 'Please choose a valid room.';
        }

        $reporterId = (int) ($data['reported_by_user_id'] ?? 0);
        if ($reporterId <= 0 || !$this->userExists($reporterId)) {
            $errors['reported_by_user_id'] = 'Please choose a valid reporter.';
        }

        if ($data['assigned_to_user_id'] !== null && $data['assigned_to_user_id'] !== '') {
            $assigneeId = (int) $data['assigned_to_user_id'];
            if ($assigneeId <= 0 || !$this->userExists($assigneeId)) {
                $errors['assigned_to_user_id'] = 'Please choose a valid assignee.';
            }
        }

        if (!in_array($data['category'] ?? '', self::CATEGORIES, true)) {
            $errors['category'] = 'Please choose a valid category.';
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 150) {
            $errors['title'] = 'Title is required (max 150 characters).';
        }

        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '' || mb_strlen($description) > 2000) {
            $errors['description'] = 'Description is required (max 2000 characters).';
        }

        if (!in_array($data['priority'] ?? '', self::PRIORITIES, true)) {
            $errors['priority'] = 'Please choose a valid priority.';
        }

        if (!in_array($data['status'] ?? '', self::STATUSES, true)) {
            $errors['status'] = 'Please choose a valid status.';
        }

        if ($data['scheduled_date'] !== null && !$this->isValidDateTime((string) $data['scheduled_date'])) {
            $errors['scheduled_date'] = 'Scheduled date is not a valid date and time.';
        }

        if ($data['completed_at'] !== null && !$this->isValidDateTime((string) $data['completed_at'])) {
            $errors['completed_at'] = 'Completed time is not a valid date and time.';
        }

        if ($data['resolution_notes'] !== null && mb_strlen((string) $data['resolution_notes']) > 2000) {
            $errors['resolution_notes'] = 'Resolution notes must be at most 2000 characters.';
        }

        return $errors;
    }
}