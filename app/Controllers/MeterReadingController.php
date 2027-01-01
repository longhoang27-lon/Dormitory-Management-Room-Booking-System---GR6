
<?php
/**
 * MeterReadingController - CRUD for electricity and water readings.
 */
class MeterReadingController extends Controller
{
    private MeterReading $readings;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->readings = new MeterReading();
    }

    // Display all meter readings
    public function index(): void
    {
        $this->view('meter_readings/index', [
            'readings' => $this->readings->allWithRoom(),
        ]);
    }

    // Add a new meter reading
    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData();
            $errors = $this->readings->validate($data);

            if (empty($errors)) {
                try {
                    $this->readings->create($data);
                    flash('success', 'Meter reading added.');
                    $this->redirect('/meter-readings');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['reading_month'] =
                            'A reading already exists for this room, meter type, and month.';
                    } elseif (($e->errorInfo[1] ?? 0) == 1452) {
                        $errors['room_id'] = 'The selected room does not exist.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('meter_readings/form', [
            'title'  => 'Add meter reading',
            'action' => url('/meter-readings/create'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->readings->getRooms(),
        ]);
    }

    // Edit an existing meter reading
    public function edit(): void
    {
        $id = (int) (
            $_SERVER['REQUEST_METHOD'] === 'POST'
                ? $this->postId()
                : ($_GET['id'] ?? 0)
        );

        $reading = $this->readings->find($id);

        if ($reading === null) {
            flash('error', 'Meter reading not found.');
            $this->redirect('/meter-readings');
        }

        $data = $reading;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();

            $data = $this->formData() + ['id' => $id];
            $errors = $this->readings->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->readings->update($id, $data);
                    flash('success', 'Meter reading updated.');
                    $this->redirect('/meter-readings');
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) == 1062) {
                        $errors['reading_month'] =
                            'A reading already exists for this room, meter type, and month.';
                    } else {
                        throw $e;
                    }
                }
            }
        }

        $this->view('meter_readings/form', [
            'title'  => 'Edit meter reading',
            'action' => url('/meter-readings/edit'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->readings->getRooms(),
        ]);
    }

    // Delete a meter reading (POST only)
    public function delete(): void
    {
        csrf_check();

        $id = $this->postId();

        if ($this->readings->delete($id)) {
            flash('success', 'Meter reading deleted.');
        } else {
            flash('error', 'Meter reading not found.');
        }

        $this->redirect('/meter-readings');
    }

    // Read only fields belonging to this form
    private function formData(): array
    {
        $month = trim($_POST['reading_month'] ?? '');

        // HTML month input returns YYYY-MM.
        // Convert it to the first day of the month for the DATE column.
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month .= '-01';
        }

        return [
            'room_id'          => (int) ($_POST['room_id'] ?? 0),
            'meter_type'       => $_POST['meter_type'] ?? '',
            'reading_month'    => $month,
            'previous_reading' => trim($_POST['previous_reading'] ?? ''),
            'current_reading'  => trim($_POST['current_reading'] ?? ''),
        ];
    }
}
