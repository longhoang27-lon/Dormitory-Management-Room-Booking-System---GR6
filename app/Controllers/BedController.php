<?php
/**
 * BedController - Full CRUD for beds (Module 2 - Van).
 * Only the admin role may access these routes.
 */
class BedController extends Controller
{
    private Bed $beds;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->beds = new Bed();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('beds/index', [
            'title'   => 'Beds',
            'beds'    => $this->beds->allWithRoom($keyword),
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
            $errors = $this->beds->validate($data);

            if (empty($errors)) {
                try {
                    $this->beds->create($data);
                    flash('success', 'Bed added successfully.');
                    $this->redirect('/beds');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('beds/form', [
            'title'  => 'Add bed',
            'action' => url('/beds/create'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->beds->allRoomsForSelect(),
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $bed = $this->beds->find($id);
        if ($bed === null) {
            flash('error', 'Bed not found.');
            $this->redirect('/beds');
        }

        $data = $bed;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['bed_id' => $id];
            $errors = $this->beds->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->beds->update($id, $data);
                    flash('success', 'Bed updated successfully.');
                    $this->redirect('/beds');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('beds/form', [
            'title'  => 'Edit bed',
            'action' => url('/beds/edit'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->beds->allRoomsForSelect(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->beds->delete($id)) {
                flash('success', 'Bed deleted successfully.');
            } else {
                flash('error', 'Bed not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this bed is still linked to contracts.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/beds');
    }

    private function formData(): array
    {
        $notesRaw = trim((string) ($_POST['notes'] ?? ''));

        return [
            'room_id'    => (int) ($_POST['room_id'] ?? 0),
            'bed_number' => (int) ($_POST['bed_number'] ?? 0),
            'status'     => $_POST['status'] ?? '',
            'notes'      => $notesRaw === '' ? null : $notesRaw,
        ];
    }

    private function handleSaveException(PDOException $e, array &$errors): void
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 1062) {
            $errors['bed_number'] = 'This bed number already exists in the selected room.';
        } elseif ($code === 1452) {
            $errors['room_id'] = 'Selected room does not exist.';
        } else {
            throw $e;
        }
    }
}