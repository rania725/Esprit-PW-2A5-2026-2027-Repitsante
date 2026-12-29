<?php
declare(strict_types=1);

final class Database
{
    public static function connect(): PDO
    {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $name = getenv('DB_NAME') ?: 'spo_ev';
        $user = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';

        return new PDO(
            'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4',
            $user,
            $password,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            )
        );
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $template, array $data = array(), string $layout = 'front'): void
{
    if ($layout !== 'front' && $layout !== 'admin') {
        throw new InvalidArgumentException('Type de mise en page invalide.');
    }

    extract($data, EXTR_SKIP);
    require __DIR__ . '/views/layout/' . $layout . '_header.php';
    require __DIR__ . '/views/' . $template . '.php';
    require __DIR__ . '/views/layout/' . $layout . '_footer.php';
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function consumeFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(): void
{
    $provided = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($provided === '' || !hash_equals(csrfToken(), $provided)) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

function uploadImage(string $field, string $directory): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Le téléversement de l’image a échoué.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('L’image ne doit pas dépasser 5 Mo.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Format d’image non accepté. Utilisez JPG, PNG ou WEBP.');
    }

    $absoluteDirectory = __DIR__ . '/uploads/' . $directory;
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        throw new RuntimeException('Impossible de préparer le dossier des images.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $absoluteDirectory . '/' . $filename)) {
        throw new RuntimeException('Impossible d’enregistrer l’image téléversée.');
    }

    return 'uploads/' . $directory . '/' . $filename;
}
