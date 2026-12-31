<?php
/**
 * RoomController - Full CRUD for rooms (Module 2 - Van).
 * Only the admin role may access these routes.
 */
class RoomController extends Controller
{
    private Room $rooms;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->rooms = new Room();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('rooms/index', [
            'title'   => 'Rooms',
            'rooms'   => $this->rooms->allWithDetails($keyword),
            'keyword' => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->rooms->validate($data);

            if (empty($errors)) {
                try {
                    $this->rooms->create($this->prepareForSave($data));
                    flash('success', 'Room added successfully.');
                    $this->redirect('/rooms');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('rooms/form', [
            'title'     => 'Add room',
            'action'    => url('/rooms/create'),
            'data'      => $data,
            'errors'    => $errors,
            'buildings' => $this->rooms->allBuildings(),
            'roomTypes' => $this->rooms->allRoomTypes(),
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $room = $this->rooms->find($id);
        if ($room === null) {
            flash('error', 'Room not found.');
            $this->redirect('/rooms');
        }

        $data = $room;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['room_id' => $id];
            $errors = $this->rooms->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->rooms->update($id, $this->prepareForSave($data));
                    flash('success', 'Room updated successfully.');
                    $this->redirect('/rooms');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('rooms/form', [
            'title'     => 'Edit room',
            'action'    => url('/rooms/edit'),
            'data'      => $data,
            'errors'    => $errors,
            'buildings' => $this->rooms->allBuildings(),
            'roomTypes' => $this->rooms->allRoomTypes(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->rooms->delete($id)) {
                flash('success', 'Room deleted successfully.');
            } else {
                flash('error', 'Room not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this room still has beds, maintenance requests, or meter readings.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/rooms');
    }

    private function formData(): array
    {
        $areaRaw = trim((string) ($_POST['area_m2'] ?? ''));
        $descRaw = trim((string) ($_POST['description'] ?? ''));

        return [
            'building_id'  => (int) ($_POST['building_id'] ?? 0),
            'room_type_id' => (int) ($_POST['room_type_id'] ?? 0),
            'floor_number' => (int) ($_POST['floor_number'] ?? 0),
            'room_number'  => trim((string) ($_POST['room_number'] ?? '')),
            'gender_type'  => $_POST['gender_type'] ?? '',
            'area_m2'      => $areaRaw === '' ? null : $areaRaw,
            'status'       => $_POST['status'] ?? '',
            'description'  => $descRaw === '' ? null : $descRaw,
        ];
    }

    private function prepareForSave(array $data): array
    {
        if ($data['area_m2'] !== null) {
            $data['area_m2'] = number_format((float) $data['area_m2'], 2, '.', '');
        }
        return $data;
    }

    private function handleSaveException(PDOException $e, array &$errors): void
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 1062) {
            $errors['room_number'] = 'This room number already exists in the selected building.';
        } elseif ($code === 1452) {
            $errors['building_id'] = 'Selected building or room type does not exist.';
        } else {
            throw $e;
        }
    }
}