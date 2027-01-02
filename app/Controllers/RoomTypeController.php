<?php
/**
 * RoomTypeController - Full CRUD for room_types (Module 2 - Van).
 * Only the admin role may access these routes.
 */
class RoomTypeController extends Controller
{
    private RoomType $roomTypes;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->roomTypes = new RoomType();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('room_types/index', [
            'title'     => 'Room types',
            'roomTypes' => $this->roomTypes->search($keyword),
            'keyword'   => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = ['is_active' => '1'];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->roomTypes->validate($data);

            if (empty($errors)) {
                try {
                    $this->roomTypes->create($this->prepareForSave($data));
                    flash('success', 'Room type added successfully.');
                    $this->redirect('/room-types');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('room_types/form', [
            'title'  => 'Add room type',
            'action' => url('/room-types/create'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $roomType = $this->roomTypes->find($id);
        if ($roomType === null) {
            flash('error', 'Room type not found.');
            $this->redirect('/room-types');
        }

        $data = $roomType;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['room_type_id' => $id];
            $errors = $this->roomTypes->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->roomTypes->update($id, $this->prepareForSave($data));
                    flash('success', 'Room type updated successfully.');
                    $this->redirect('/room-types');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('room_types/form', [
            'title'  => 'Edit room type',
            'action' => url('/room-types/edit'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->roomTypes->delete($id)) {
                flash('success', 'Room type deleted successfully.');
            } else {
                flash('error', 'Room type not found.');
            }
        } catch (PDOException $e) {
            // 1451 = foreign key constraint fails (used by rooms or room applications)
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this room type is currently used by rooms or applications. Please set it to Inactive instead.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/room-types');
    }

    private function formData(): array
    {
        $descRaw = trim((string) ($_POST['description'] ?? ''));

        return [
            'type_name'   => trim((string) ($_POST['type_name'] ?? '')),
            'capacity'    => trim((string) ($_POST['capacity'] ?? '')),
            'monthly_fee' => trim((string) ($_POST['monthly_fee'] ?? '')),
            'description' => $descRaw === '' ? null : $descRaw,
            'is_active'   => (string) ($_POST['is_active'] ?? ''),
        ];
    }

    private function prepareForSave(array $data): array
    {
        $data['capacity']    = (int) $data['capacity'];
        $data['monthly_fee'] = number_format((float) $data['monthly_fee'], 2, '.', '');
        $data['is_active']   = (int) $data['is_active'];
        return $data;
    }

    private function handleSaveException(PDOException $e, array &$errors): void
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            $errors['type_name'] = 'This room type name already exists.';
        } else {
            throw $e;
        }
    }
}