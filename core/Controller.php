<?php
/**
 * Controller - base class every controller extends.
 */
class Controller
{
    // Render app/Views/$view.php inside the main layout.
    // extract() turns ['students' => [...]] into a variable $students for the view.
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $content = ROOT . "/app/Views/$view.php";
        require ROOT . '/app/Views/layouts/main.php';
    }

    // Redirect to a route inside the app, e.g. redirect('/students')
    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    // Read the posted id safely (0 when missing or not a number)
    protected function postId(): int
    {
        return (int) ($_POST['id'] ?? 0);
    }
}
