<?php
/**
 * BuildingController - Full CRUD for buildings (Module 2 - Van).
 * Only the admin role may access these routes.
 */
class BuildingController extends Controller
{
    private Building $buildings;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->buildings = new Building();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('buildings/index', [
            'title'     => 'Buildings',
            'buildings' => $this->buildings->search($keyword),
            'keyword'   => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->buildings->validate($data);

            if (empty($errors)) {
                try {
                    $this->buildings->create($data);
                    flash('success', 'Building added successfully.');
                    $this->redirect('/buildings');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('buildings/form', [
            'title'  => 'Add building',
            'action' => url('/buildings/create'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $building = $this->buildings->find($id);
        if ($building === null) {
            flash('error', 'Building not found.');
            $this->redirect('/buildings');
        }

        $data = $building;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['building_id' => $id];
            $errors = $this->buildings->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->buildings->update($id, $data);
                    flash('success', 'Building updated successfully.');
                    $this->redirect('/buildings');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('buildings/form', [
            'title'  => 'Edit building',
            'action' => url('/buildings/edit'),
            'data'   => $data,
            'errors' => $errors,
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->buildings->delete($id)) {
                flash('success', 'Building deleted successfully.');
            } else {
                flash('error', 'Building not found.');
            }
        } catch (PDOException $e) {
            // 1451 = foreign key constraint fails (building still has rooms)
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this building still has rooms. Please set its status to INACTIVE instead.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/buildings');
    }

    private function formData(): array
    {
        $addressRaw = trim((string) ($_POST['address'] ?? ''));
        $descRaw    = trim((string) ($_POST['description'] ?? ''));

        return [
            'building_code' => trim((string) ($_POST['building_code'] ?? '')),
            'building_name' => trim((string) ($_POST['building_name'] ?? '')),
            'address'       => $addressRaw === '' ? null : $addressRaw,
            'description'   => $descRaw === '' ? null : $descRaw,
            'status'        => $_POST['status'] ?? '',
        ];
    }

    private function handleSaveException(PDOException $e, array &$errors): void
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            $errors['building_code'] = 'This building code already exists.';
        } else {
            throw $e;
        }
    }
}