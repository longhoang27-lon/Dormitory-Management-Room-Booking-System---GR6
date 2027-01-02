<?php
/**
 * MaintenanceRequestController - Full CRUD for maintenance_requests (Module 2 - Van).
 * Only the admin role may access these routes.
 */
class MaintenanceRequestController extends Controller
{
    private MaintenanceRequest $requests;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->requests = new MaintenanceRequest();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('maintenance_requests/index', [
            'title'    => 'Maintenance requests',
            'requests' => $this->requests->allWithDetails($keyword),
            'keyword'  => $keyword,
        ]);
    }

    public function create(): void
    {
        $data = [
            'reported_by_user_id' => Auth::user()['id'] ?? 0,
            'priority'            => 'MEDIUM',
            'status'              => 'PENDING',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->requests->validate($data);

            if (empty($errors)) {
                try {
                    $this->requests->create($this->prepareForSave($data));
                    flash('success', 'Maintenance request added successfully.');
                    $this->redirect('/maintenance-requests');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('maintenance_requests/form', [
            'title'  => 'Add maintenance request',
            'action' => url('/maintenance-requests/create'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->requests->allRoomsForSelect(),
            'users'  => $this->requests->allUsersForSelect(),
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $request = $this->requests->find($id);
        if ($request === null) {
            flash('error', 'Maintenance request not found.');
            $this->redirect('/maintenance-requests');
        }

        $data = $request;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['request_id' => $id];
            $errors = $this->requests->validate($data, $id);

            if (empty($errors)) {
                try {
                    $this->requests->update($id, $this->prepareForSave($data));
                    flash('success', 'Maintenance request updated successfully.');
                    $this->redirect('/maintenance-requests');
                } catch (PDOException $e) {
                    $this->handleSaveException($e, $errors);
                }
            }
        }

        $this->view('maintenance_requests/form', [
            'title'  => 'Edit maintenance request',
            'action' => url('/maintenance-requests/edit'),
            'data'   => $data,
            'errors' => $errors,
            'rooms'  => $this->requests->allRoomsForSelect(),
            'users'  => $this->requests->allUsersForSelect(),
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        try {
            if ($this->requests->delete($id)) {
                flash('success', 'Maintenance request deleted successfully.');
            } else {
                flash('error', 'Maintenance request not found.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this maintenance request is referenced by other records.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/maintenance-requests');
    }

    private function formData(): array
    {
        $assigneeRaw = trim((string) ($_POST['assigned_to_user_id'] ?? ''));
        $notesRaw    = trim((string) ($_POST['resolution_notes'] ?? ''));

        return [
            'room_id'             => (int) ($_POST['room_id'] ?? 0),
            'reported_by_user_id' => (int) ($_POST['reported_by_user_id'] ?? 0),
            'assigned_to_user_id' => $assigneeRaw === '' ? null : (int) $assigneeRaw,
            'category'            => $_POST['category'] ?? '',
            'title'               => trim((string) ($_POST['title'] ?? '')),
            'description'         => trim((string) ($_POST['description'] ?? '')),
            'priority'            => $_POST['priority'] ?? '',
            'status'              => $_POST['status'] ?? '',
            'scheduled_date'      => $this->requests->normalizeDateTime($_POST['scheduled_date'] ?? null),
            'completed_at'        => $this->requests->normalizeDateTime($_POST['completed_at'] ?? null),
            'resolution_notes'    => $notesRaw === '' ? null : $notesRaw,
        ];
    }

    private function prepareForSave(array $data): array
    {
        if ($data['status'] === 'COMPLETED' && $data['completed_at'] === null) {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }
        return $data;
    }

    private function handleSaveException(PDOException $e, array &$errors): void
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 1452) {
            $errors['room_id'] = 'Selected room or user account does not exist.';
        } else {
            throw $e;
        }
    }
}