<?php
/**
 * Router - maps "METHOD /path" to "Controller@action".
 */
class Router
{
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $callback): void
    {
        $this->routes['GET'][$path] = $callback;
    }

    public function post(string $path, string $callback): void
    {
        $this->routes['POST'][$path] = $callback;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Remove the folder part, e.g. /dormitory_nhom6/public/students -> /students
        if (BASE_URL !== '' && str_starts_with($path, BASE_URL)) {
            $path = substr($path, strlen(BASE_URL));
        }
        $path = '/' . trim(str_replace('/index.php', '', $path), '/');

        if (!isset($this->routes[$method][$path])) {
            http_response_code(404);
            require ROOT . '/app/Views/errors/404.php';
            return;
        }

        [$controller, $action] = explode('@', $this->routes[$method][$path]);
        $instance = new $controller();   // autoload finds app/Controllers/$controller.php
        $instance->$action();
    }
}
