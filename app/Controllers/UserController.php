<?php
/**
 * UserController - CRUD for login accounts (table "users"). Admin only.
 * UserController - CRUD tài khoản đăng nhập (bảng "users"). Chỉ admin dùng.
 * Routes (see public/index.php) / Các route (xem public/index.php):
 *   GET  /users          index()   list + search          / danh sách + tìm kiếm
 *   GET  /users/create   create()  empty form             / form trống
 *   POST /users/create   create()  validate + insert      / kiểm tra + thêm
 *   GET  /users/edit     edit()    form filled with ?id=  / form có sẵn dữ liệu theo ?id=
 *   POST /users/edit     edit()    validate + update      / kiểm tra + cập nhật
 *   POST /users/delete   delete()  delete (POST only)     / xoá (chỉ bằng POST)
 */
class UserController extends Controller
{
    private User $users;

    public function __construct()
    {
        Auth::requireRole('admin');
        $this->users = new User();
    }

    public function index(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $this->view('users/index', [
            'users'   => $this->users->allWithRole($keyword),
            'keyword' => $keyword,
            'me'      => (int) Auth::user()['id'],
        ]);
    }

    public function create(): void
    {
        $data = [];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData();
            $errors = $this->users->validate($data);

            if (empty($errors)) {
                // Hash the password, never store the plain text
                // Băm mật khẩu, không bao giờ lưu mật khẩu gốc
                $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
                $this->users->create($data);
                flash('success', 'Account added.');
                $this->redirect('/users');
            }
        }

        $this->showForm('Add account', '/users/create', $data, $errors);
    }

    public function edit(): void
    {
        $id = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postId() : ($_GET['id'] ?? 0));
        $user = $this->users->find($id);
        if ($user === null) {
            flash('error', 'Account not found.');
            $this->redirect('/users');
        }

        unset($user['password_hash']); // never send the hash to the view / không gửi mã băm ra view
        $data = $user;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data = $this->formData() + ['id' => $id];
            $errors = $this->users->validate($data, $id);
            $errors += $this->selfProtection($id, $data); // rules for your own account / quy tắc cho tài khoản của chính mình

            if (empty($errors)) {
                // Empty password box = keep the old password (password_hash is not sent)
                // Ô mật khẩu để trống = giữ mật khẩu cũ (không gửi password_hash)
                if ($data['password'] !== '') {
                    $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
                }
                $this->users->update($id, $data);
                flash('success', 'Account updated.');
                $this->redirect('/users');
            }
        }

        $this->showForm('Edit account', '/users/edit', $data, $errors);
    }

    public function delete(): void
    {
        csrf_check();
        $id = $this->postId();

        // You cannot delete the account you are logged in with
        // Không được xoá tài khoản đang đăng nhập
        if ($id === (int) Auth::user()['id']) {
            flash('error', 'You cannot delete your own account.');
            $this->redirect('/users');
        }

        try {
            if ($this->users->delete($id)) {
                flash('success', 'Account deleted.');
            } else {
                flash('error', 'Account not found.');
            }
        } catch (PDOException $e) {
            // 1451 = a child row still points here (maintenance_requests, violation_records use RESTRICT)
            // 1451 = còn dòng ở bảng khác trỏ tới (maintenance_requests, violation_records để RESTRICT)
            // students.user_id uses SET NULL, so a linked student only loses the link.
            // students.user_id để SET NULL, nên sinh viên gắn với tài khoản chỉ mất liên kết.
            if (($e->errorInfo[1] ?? 0) == 1451) {
                flash('error', 'Cannot delete: this account is used in maintenance requests or violation records. Lock it instead.');
            } else {
                throw $e; // other errors go to the 500 page / lỗi khác chuyển sang trang 500
            }
        }
        $this->redirect('/users');
    }

    /**
     * You cannot lock your OWN account or take away your own admin role,
     * so the system always keeps the admin who is using it.
     * Không được khoá CHÍNH tài khoản của mình hay bỏ vai trò admin của mình,
     * để hệ thống luôn còn admin đang dùng nó.
     */
    private function selfProtection(int $id, array $data): array
    {
        if ($id !== (int) Auth::user()['id']) {
            return [];
        }
        $newRole = (new Role())->find((int) $data['role_id']);
        if (($newRole['role_name'] ?? '') !== 'admin' || $data['status'] !== 'active') {
            return ['status' => 'You cannot lock your own account or remove your own admin role.'];
        }
        return [];
    }

    private function showForm(string $title, string $path, array $data, array $errors): void
    {
        unset($data['password'], $data['password_confirm']); // never print a password back / không in lại mật khẩu
        $this->view('users/form', [
            'title'  => $title,
            'action' => url($path),
            'data'   => $data,
            'errors' => $errors,
            'roles'  => (new Role())->all('role_name'),
        ]);
    }

    // Read only the fields this form owns (never trust the whole $_POST)
    // Chỉ đọc các ô của form này (không tin toàn bộ $_POST)
    private function formData(): array
    {
        return [
            'username'         => trim($_POST['username'] ?? ''),
            'role_id'          => (int) ($_POST['role_id'] ?? 0),
            'status'           => $_POST['status'] ?? '',
            'password'         => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
        ];
    }
}
