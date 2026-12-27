<?php
/**
 * RoleController - CRUD for table "roles". Admin only.
 * RoleController - CRUD bảng "roles". Chỉ admin dùng.
 * Routes / Các route: GET /roles, GET|POST /roles/create, GET|POST /roles/edit, POST /roles/delete
 */
class RoleController extends Controller
{
    private Role $roles;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->roles = new Role();
    }

    public function index(): void
    {
        $this->view('roles/index', ['roles' => $this->roles->allWithUserCount()]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->roles->validate($data);

            if (empty($errors)) {
                $this->roles->create($data);
                flash('success', 'Role added.');
                $this->redirect('/roles');
            }
        }

        $this->view('roles/form', [
            'title' => 'Add role', 'action' => url('/roles/create'),
            'data' => $data, 'errors' => $errors, 'locked' => false,
        ]);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $role = $this->roles->find($id);
        if ($role === null) {
            flash('error', 'Role not found.');
            $this->redirect('/roles');
        }

        $data = $role;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['id' => $id];
            $errors = $this->roles->validate($data, $id); // also blocks renaming admin / student

            if (empty($errors)) {
                $this->roles->update($id, $data);
                flash('success', 'Role updated.');
                $this->redirect('/roles');
            }
        }

        $this->view('roles/form', [
            'title' => 'Edit role', 'action' => url('/roles/edit'),
            'data' => $data, 'errors' => $errors,
            'locked' => $this->roles->isSystemRole($role), // name box read-only / ô tên chỉ đọc
        ]);
    }

    public function delete(): void
    {
        csrf_check();
        $role = $this->roles->find($this->postId());

        if ($role === null) {
            flash('error', 'Role not found.');
        } elseif ($this->roles->isSystemRole($role)) {
            flash('error', 'The role "' . $role['role_name'] . '" is used by the code and cannot be deleted.');
        } else {
            try {
                $this->roles->delete((int) $role['id']);
                flash('success', 'Role deleted.');
            } catch (PDOException $e) {
                // 1451 = accounts still use this role (users.role_id is ON DELETE RESTRICT)
                // 1451 = còn tài khoản dùng vai trò này (users.role_id để ON DELETE RESTRICT)
                if (($e->errorInfo[1] ?? 0) == 1451) {
                    flash('error', 'Cannot delete: some accounts still use this role.');
                } else {
                    throw $e;
                }
            }
        }
        $this->redirect('/roles');
    }

    // Read only the fields this form owns / Chỉ đọc các ô của form này
    private function formData(): array
    {
        return [
            'role_name'   => trim($_POST['role_name'] ?? ''),
            'description' => trim($_POST['description'] ?? '') ?: null,
        ];
    }
}
