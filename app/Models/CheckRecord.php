<?php
/**
 * CheckRecord model (Module 3 - Viet).
 * Tracks student check-in and check-out history linked to contracts.
 */
class CheckRecord extends Model
{
    protected string $table = 'check_records';
    protected array $fillable = [
        'contract_id', 'record_type', 'record_date', 'note',
    ];

    public const RECORD_TYPES = ['check_in', 'check_out'];

    public function allWithDetails(string $keyword = '', string $recordType = '', int $contractId = 0): array
    {
        $sql = 'SELECT cr.*,
                       c.contract_code, c.status AS contract_status,
                       s.student_code, s.full_name AS student_name,
                       b.bed_number,
                       r.room_number,
                       bl.building_code
                  FROM check_records cr
                  JOIN contracts c ON c.id = cr.contract_id
                  JOIN students s ON s.id = c.student_id
                  JOIN beds b ON b.bed_id = c.bed_id
                  JOIN rooms r ON r.room_id = b.room_id
                  JOIN buildings bl ON bl.building_id = r.building_id';

        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(c.contract_code LIKE ? OR s.student_code LIKE ? OR s.full_name LIKE ? OR r.room_number LIKE ? OR cr.note LIKE ?)';
            $like = "%$keyword%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($recordType !== '' && in_array($recordType, self::RECORD_TYPES, true)) {
            $where[] = 'cr.record_type = ?';
            $params[] = $recordType;
        }

        if ($contractId > 0) {
            $where[] = 'cr.contract_id = ?';
            $params[] = $contractId;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY cr.record_date DESC, cr.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getContracts(): array
    {
        return $this->db->query(
            'SELECT c.id, c.contract_code, c.status,
                    s.student_code, s.full_name AS student_name,
                    r.room_number, b.bed_number
               FROM contracts c
               JOIN students s ON s.id = c.student_id
               JOIN beds b ON b.bed_id = c.bed_id
               JOIN rooms r ON r.room_id = b.room_id
              ORDER BY c.id DESC'
        )->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        $contractId = (int) ($data['contract_id'] ?? 0);
        $contractExists = false;
        if ($contractId > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM contracts WHERE id = ?');
            $stmt->execute([$contractId]);
            $contractExists = (int) $stmt->fetchColumn() > 0;
        }
        if (!$contractExists) {
            $errors['contract_id'] = 'Please choose a valid contract.';
        }

        $recordType = (string) ($data['record_type'] ?? '');
        if (!in_array($recordType, self::RECORD_TYPES, true)) {
            $errors['record_type'] = 'Please choose check_in or check_out.';
        }

        $recordDate = (string) ($data['record_date'] ?? '');
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $recordDate);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $recordDate) {
            $errors['record_date'] = 'Record date/time is required and must be valid.';
        } elseif ($contractExists && $recordType === 'check_out') {
            $sql = "SELECT MIN(record_date) FROM check_records WHERE contract_id = ? AND record_type = 'check_in'";
            $params = [$contractId];
            if ($id !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $id;
            }
            $stmtIn = $this->db->prepare($sql);
            $stmtIn->execute($params);
            $firstCheckIn = $stmtIn->fetchColumn();
            if ($firstCheckIn && $recordDate < $firstCheckIn) {
                $errors['record_date'] = 'Check-out date/time cannot be earlier than the check-in date/time (' . $firstCheckIn . ').';
            }
        } elseif ($contractExists && $recordType === 'check_in') {
            $sql = "SELECT MIN(record_date) FROM check_records WHERE contract_id = ? AND record_type = 'check_out'";
            $params = [$contractId];
            if ($id !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $id;
            }
            $stmtOut = $this->db->prepare($sql);
            $stmtOut->execute($params);
            $firstCheckOut = $stmtOut->fetchColumn();
            if ($firstCheckOut && $recordDate > $firstCheckOut) {
                $errors['record_date'] = 'Check-in date/time cannot be later than an existing check-out date/time (' . $firstCheckOut . ').';
            }
        }

        $note = (string) ($data['note'] ?? '');
        if ($note !== '' && mb_strlen($note) > 1000) {
            $errors['note'] = 'Note must be at most 1000 characters.';
        }

        return $errors;
    }
}
