
<?php
/**
 * MeterReading model - manages monthly electricity and water readings.
 */
class MeterReading extends Model
{
    protected string $table = 'meter_readings';

    protected array $fillable = [
        'room_id',
        'meter_type',
        'reading_month',
        'previous_reading',
        'current_reading',
    ];

    public const METER_TYPES = ['electricity', 'water'];

    // Get all readings with room information for the list page
    public function allWithRoom(): array
    {
        $sql = 'SELECT mr.*, r.building_id, r.room_number, r.floor_number
                FROM meter_readings mr
                JOIN rooms r ON r.room_id = mr.room_id
                ORDER BY mr.reading_month DESC, mr.id DESC';

        return $this->db->query($sql)->fetchAll();
    }

    // Get rooms for the room selection dropdown
    public function getRooms(): array
    {
        $sql = 'SELECT room_id, building_id, room_number, floor_number, status
                FROM rooms
                ORDER BY building_id, floor_number, room_number';

        return $this->db->query($sql)->fetchAll();
    }

    public function validate(array $data, ?int $id = null): array
    {
        $errors = [];

        // 1. Check whether the selected room exists
        $roomId = (int) ($data['room_id'] ?? 0);

        if ($roomId <= 0) {
            $errors['room_id'] = 'Please choose a room.';
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM rooms WHERE room_id = ?'
            );
            $stmt->execute([$roomId]);

            if ((int) $stmt->fetchColumn() === 0) {
                $errors['room_id'] = 'The selected room does not exist.';
            }
        }

        // 2. Check meter type
        $meterType = $data['meter_type'] ?? '';

        if (!in_array($meterType, self::METER_TYPES, true)) {
            $errors['meter_type'] = 'Please choose electricity or water.';
        }

        // 3. Check reading month (use the first day of the month)
        $month = trim((string) ($data['reading_month'] ?? ''));
        $monthDate = DateTime::createFromFormat('!Y-m-d', $month);

        $validMonth = $monthDate !== false
            && $monthDate->format('Y-m-d') === $month
            && $monthDate->format('d') === '01';

        if (!$validMonth) {
            $errors['reading_month'] =
                'Please enter a valid month using the first day of the month.';
        }

        // 4. Check previous reading
        $previous = trim((string) ($data['previous_reading'] ?? ''));

        $validPrevious = $previous !== ''
            && is_numeric($previous)
            && (float) $previous >= 0;

        if (!$validPrevious) {
            $errors['previous_reading'] =
                'Previous reading must be a non-negative number.';
        }

        // 5. Check current reading
        $current = trim((string) ($data['current_reading'] ?? ''));

        $validCurrent = $current !== ''
            && is_numeric($current)
            && (float) $current >= 0;

        if (!$validCurrent) {
            $errors['current_reading'] =
                'Current reading must be a non-negative number.';
        } elseif (
            $validPrevious
            && (float) $current < (float) $previous
        ) {
            $errors['current_reading'] =
                'Current reading must be greater than or equal to previous reading.';
        }

        // 6. Check the UNIQUE constraint:
        // one room + one meter type + one month = one reading
        if (
            $roomId > 0
            && in_array($meterType, self::METER_TYPES, true)
            && $validMonth
        ) {
            $sql = 'SELECT COUNT(*) FROM meter_readings
                    WHERE room_id = ?
                    AND meter_type = ?
                    AND reading_month = ?';

            $params = [$roomId, $meterType, $month];

            // When editing, ignore the current record
            if ($id !== null && $id > 0) {
                $sql .= ' AND id <> ?';
                $params[] = $id;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors['reading_month'] =
                    'A reading of this type already exists for this room and month.';
            }
        }

        return $errors;
    }
}
