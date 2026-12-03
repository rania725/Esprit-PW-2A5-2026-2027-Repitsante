<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $parameters = []): string
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page], $parameters));
}

function redirect(string $page, array $parameters = []): never
{
    header('Location: ' . url($page, $parameters));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Jeton de securite invalide. Rechargez la page et reessayez.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($value) ? $value : null;
}

function render(string $view, array $data = [], string $layout = 'front'): void
{
    extract($data, EXTR_SKIP);
    $viewFile = __DIR__ . '/../views/' . $view . '.php';
    $layoutFile = __DIR__ . '/../views/layouts/' . $layout . '.php';

    if (!is_file($viewFile) || !is_file($layoutFile)) {
        throw new RuntimeException('Vue introuvable.');
    }

    require $layoutFile;
}

function demo_sessions_enabled(): bool
{
    if (!defined('DEMO_SESSIONS_ENABLED') || DEMO_SESSIONS_ENABLED !== true) {
        return false;
    }

    $host = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function require_role(string $role): void
{
    require_any_role([$role]);
}

function require_any_role(array $roles): void
{
    if (!demo_sessions_enabled() || !in_array($_SESSION['demo_role'] ?? null, $roles, true)) {
        flash('error', 'Connectez-vous avec un profil autorise pour acceder a cette page.');
        redirect('home');
    }
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function allowed_blood_types(): array
{
    return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
}
