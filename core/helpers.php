<?php
// Small helper functions used by every view and controller.

// Escape output to stop XSS. Use it for EVERY value printed in a view.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Build a URL inside the app: url('/students') -> /dormitory_nhom6/public/students
function url(string $path): string
{
    return BASE_URL . $path;
}

// CSRF token: a random secret stored in the session and put in every form.
// A POST without the right token did not come from our own form, so we reject it.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid form token. Please go back and reload the page.');
    }
}

// Flash message: shown once on the next page, then removed.
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Keep a typed value in the form after a validation error
function old(array $data, string $key, $default = ''): string
{
    return e($data[$key] ?? $default);
}
