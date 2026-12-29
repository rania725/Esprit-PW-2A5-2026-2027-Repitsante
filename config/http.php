<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $action, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['action' => $action] + $parameters);
}

function assetUrl(string $path): string
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function redirect(string $action, array $parameters = []): void
{
    header('Location: ' . url($action, $parameters), true, 303);
    exit;
}

function requestText(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? $input[$key] : '';
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function requireMethod(string $method): void
{
    $method = strtoupper($method);
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        http_response_code(405);
        header('Allow: ' . $method);
        exit('Méthode non autorisée.');
    }
}

function dateFr(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp === false ? $date : date('d/m/Y', $timestamp);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrf_token(): string
{
    return csrfToken();
}

function csrf_field(): string
{
    return csrfField();
}

function verify_csrf(): void
{
    requireCsrf();
}

function searchQuery(): string
{
    $query = trim(requestText($_GET, 'q'));
    return preg_match('/^.{0,150}$/usD', $query) === 1 ? $query : '';
}

function valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function allowed_blood_types(): array
{
    return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
}

function require_role(string $role): void
{
    if ($role === 'doctor') {
        AuthController::requireRole('medecin');
        return;
    }
    AuthController::requireRole($role === 'patient' ? 'user' : $role);
}

function require_any_role(array $roles): void
{
    foreach ($roles as $role) {
        $sharedRole = match ($role) {
            'doctor' => 'medecin',
            'patient' => 'user',
            default => $role,
        };
        if (AuthController::isAuthenticated() && ($_SESSION['role'] ?? null) === $sharedRole) {
            AuthController::requireRole($sharedRole);
            return;
        }
    }
    AuthController::requireAuth();
    errorPage(403, 'Cette page n’est pas accessible avec ce rôle.');
}

function showErrors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    echo '<div class="alert alert-error" role="alert"><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

function startSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $basePath = preg_replace('#/(Modules|admin|controllers|Models|Views)(/.*)?$#i', '', dirname($scriptPath));
    if ($basePath === null || $basePath === '.' || $basePath === '/') {
        $basePath = '';
    }
    $cookiePath = rtrim($basePath, '/') . '/';
    $secure = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    session_name('REPITSESSID');
    session_set_cookie_params([
        'path' => $cookiePath,
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] >= 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Ta session a expiré. Reconnecte-toi.');
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

function endSession(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']);
    setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
    session_destroy();
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function requireCsrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? null;
    if (!is_string($expected) || !hash_equals($expected, requestText($_POST, 'csrf_token'))) {
        errorPage(403, 'Formulaire expiré ou invalide. Recharge la page et réessaie.');
    }
}

function flash(string $message, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'] = ['type' => $message, 'msg' => $value];
        return null;
    }
    if (in_array($message, ['success', 'error', 'warning', 'info'], true)) {
        $flash = $_SESSION['flash'] ?? null;
        if (is_array($flash) && ($flash['type'] ?? null) === $message) {
            unset($_SESSION['flash']);
            return is_string($flash['msg'] ?? null) ? $flash['msg'] : null;
        }
        return null;
    }
    $_SESSION['flash'] = $message;
    return null;
}

function render(string $view, string|array $titleOrData, array|string $dataOrLayout = [], string $layout = 'front'): void
{
    if (is_array($titleOrData)) {
        $data = $titleOrData;
        $layout = is_string($dataOrLayout) ? $dataOrLayout : 'front';
        $title = is_string($data['title'] ?? null) ? $data['title'] : 'Répit Santé';
    } else {
        $title = $titleOrData;
        $data = is_array($dataOrLayout) ? $dataOrLayout : [];
    }

    if (!array_key_exists('section', $data)) {
        $action = requestText($_GET, 'action');
        $data['section'] = match ($action) {
            'messages', 'message-new', 'conversation', 'message-send' => 'messages',
            'dashboard', 'profile-edit', 'password-change' => 'profile',
            'records', 'record-detail', 'record-create', 'record-edit' => 'medical-records',
            'prescriptions', 'prescription-detail', 'prescription-create', 'prescription-edit' => 'prescriptions',
            'medical-statistics' => 'medical-statistics',
            'my-record', 'my-record-detail', 'my-prescriptions', 'my-prescription-detail' => 'medical',
            'admin_medecins', 'admin_medecin_new', 'admin_medecin_edit' => 'medecins',
            'admin_rdv', 'admin_rdv_new', 'admin_rdv_edit' => 'rendez-vous',
            'admin_planning' => 'planning',
            'calendrier' => 'calendar',
            'accueil', 'mes_rdv', 'rdv_new', 'rdv_edit',
            'admin_creneaux', 'admin_creneau_new', 'admin_creneau_edit' => 'appointments',
            default => $action === 'home' || $action === '' ? 'home' : 'dashboard',
        };
    }

    if (!array_key_exists('account', $data) && AuthController::isAuthenticated()) {
        $statement = Database::getConnection()->prepare(
            'SELECT id, username, first_name, last_name, email, role, created_at, phone, profile_photo, is_blocked
             FROM users WHERE id = ?'
        );
        $statement->execute([AuthController::userId()]);
        $row = $statement->fetch();
        if (is_array($row)) {
            $data['account'] = UserModel::fromArray($row);
        }
    }

    $root = dirname(__DIR__);
    $viewPath = null;
    foreach ([
        $root . '/Views/' . $view . '.php',
        $root . '/Modules/Medical/views/' . $view . '.php',
        $root . '/Modules/Appointments/repitsante/Views/' . $view . '.php',
    ] as $candidate) {
        if (is_file($candidate)) {
            $viewPath = $candidate;
            break;
        }
    }
    if ($viewPath === null) {
        throw new RuntimeException('Vue introuvable : ' . $view);
    }

    $normalizedViewPath = str_replace('\\', '/', $viewPath);
    $moduleAssets = str_contains($normalizedViewPath, '/Modules/Medical/')
        ? 'medical'
        : (str_contains($normalizedViewPath, '/Modules/Appointments/') ? 'appointments' : '');
    $layout = $layout === 'back' ? 'admin' : $layout;
    $publicViews = ['front/home', 'front/login', 'front/register', 'front/password-forgot', 'front/password-code', 'front/password-new', 'front/error'];
    if (isset($data['account']) && $data['account'] !== null && !in_array($view, $publicViews, true)) {
        $layout = 'admin';
    }
    if ($moduleAssets === 'medical') {
        $viewFile = $viewPath;
        extract($data, EXTR_SKIP);
        require $root . '/Modules/Medical/views/layouts/' . ($layout === 'admin' ? 'back' : 'front') . '.php';
        return;
    } elseif (!in_array($layout, ['front', 'admin'], true)) {
        throw new InvalidArgumentException('Type de mise en page invalide.');
    }

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $message = is_array($flash) ? ($flash['msg'] ?? null) : $flash;
    $icon = static function (string $name): void {
        require __DIR__ . '/../Views/layouts/icon.php';
    };

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewPath;
    $content = ob_get_clean();
    if ($moduleAssets === 'appointments') {
        $content = '<div class="module-' . e($moduleAssets) . '">' . $content . '</div>';
    }
    require __DIR__ . '/../Views/layouts/' . $layout . '.php';
}

function errorPage(int $status, string $description): void
{
    http_response_code($status);
    $titles = [
        403 => 'Accès refusé',
        404 => 'Page introuvable',
        405 => 'Action non autorisée',
        409 => 'Action impossible',
        503 => 'Service indisponible',
    ];
    $data = ['description' => $description];
    if (!AuthController::isAuthenticated()) {
        $data['account'] = null;
    }
    render('front/error', $titles[$status] ?? 'Une erreur est survenue', $data);
    exit;
}
