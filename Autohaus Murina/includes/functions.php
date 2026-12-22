<?php
function app_url(string $path): string
{
    $base = dirname($_SERVER['SCRIPT_NAME'], 2);
    $segments = explode('/', trim($base, '/'));
    $encoded = array_map(fn ($segment) => rawurlencode(rawurldecode($segment)), $segments);
    $prefix = implode('/', $encoded);
    return ($prefix === '' ? '' : '/' . $prefix) . '/' . $path;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path), true, 303);
    exit;
}

function abort_request(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Autohaus Murina</title><link rel="stylesheet" href="' . e(app_url('assets/style.css')) . '"></head>';
    echo '<body><main class="public-main auth-main"><h1>' . $status . '</h1><p>' . e($message) . '</p>';
    echo '<a class="button button-outline" href="' . e(app_url('public/index.php')) . '">Back to the catalog</a></main></body></html>';
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function read_only(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        abort_request(405, 'This page is read-only.');
    }
}

function positive_id(mixed $value): int|false
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
}

function record_id(): int
{
    $id = positive_id($_GET['id'] ?? null);
    if ($id === false) {
        abort_request(404, 'Record not found.');
    }
    return $id;
}

function page_action(array $allowed): string
{
    $action = $_GET['action'] ?? 'list';
    if (!in_array($action, $allowed, true)) {
        abort_request(404, 'Page not found.');
    }
    return $action;
}

function current_user(): ?array
{
    static $checked = false;
    static $user = null;
    if (!$checked && isset($_SESSION['user_id'])) {
        $user = sql(
            'SELECT id, first_name, last_name, email, role FROM users WHERE id = ? AND is_active = 1',
            [$_SESSION['user_id']]
        )->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']);
            session_regenerate_id(true);
        }
    }
    $checked = true;
    return $user;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('public/login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_user();
    if ($user['role'] !== 'admin') {
        abort_request(403, 'Administrator access is required.');
    }
    return $user;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
