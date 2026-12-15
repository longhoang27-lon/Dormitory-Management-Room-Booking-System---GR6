<?php
class AuthController extends Controller
{
    // GET /login  and  POST /login (same URL, two jobs, like the slide)
    public function login(): void
    {
        if (Auth::user() !== null) {
            $this->redirect('/');
        }

        $errors = [];
        $data = ['username' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $data['username'] = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = (new User())->findByUsername($data['username']);

            // password_verify compares the typed password with the stored hash
            if ($user === null || !password_verify($password, $user['password_hash'])) {
                $errors['login'] = 'Wrong username or password.';
            } elseif ($user['status'] !== 'active') {
                $errors['login'] = 'This account is locked.';
            } else {
                Auth::login($user);
                $this->redirect('/');
            }
        }

        // The login page uses its own small layout (no menu)
        extract(['errors' => $errors, 'data' => $data]);
        require ROOT . '/app/Views/auth/login.php';
    }

    // POST /logout (POST + CSRF so a link on another site cannot log you out)
    public function logout(): void
    {
        csrf_check();
        Auth::logout();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
