<?php
declare(strict_types=1);

/**
 * Configuration du module Sponsor & Événement — branchée sur la base unique repit_sante_final
 * et sur la session / authentification unique de Répit Santé.
 */
require_once dirname(__DIR__, 2) . '/config/http.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
startSession();

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function spCurrentRole(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function spIsAdmin(): bool
{
    return spCurrentRole() === 'admin';
}

function spRequireAdmin(): void
{
    if (!isset($_SESSION['user_id'])) {
        spRedirect('../../index.php?action=login');
    }
    if (!spIsAdmin()) {
        http_response_code(403);
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Accès refusé · Répit Santé</title></head><body style="font-family:Segoe UI,Arial,sans-serif;padding:48px;background:#fff1f7;color:#082653;text-align:center"><h1>403 — Accès réservé à l’administrateur</h1><p>Votre rôle ne permet pas d’administrer les sponsors et événements.</p><a href="../../index.php?action=home" style="color:#f32972;font-weight:700">Retour à l’accueil</a></body></html>';
        exit;
    }
}

function spRender(string $template, array $data = array(), string $layout = 'front'): void
{
    if ($layout !== 'front' && $layout !== 'admin') {
        throw new InvalidArgumentException('Type de mise en page invalide.');
    }

    extract($data, EXTR_SKIP);
    require __DIR__ . '/views/layout/' . $layout . '_header.php';
    require __DIR__ . '/views/' . $template . '.php';
    require __DIR__ . '/views/layout/' . $layout . '_footer.php';
}

function spRedirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['sp_flash'] = array('type' => $type, 'message' => $message);
}

function consumeFlash(): ?array
{
    if (empty($_SESSION['sp_flash'])) {
        return null;
    }

    $flash = $_SESSION['sp_flash'];
    unset($_SESSION['sp_flash']);
    return $flash;
}

function spCsrfToken(): string
{
    return csrfToken();
}

function verifyCsrfToken(): void
{
    $provided = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($provided === '' || !hash_equals(csrfToken(), $provided)) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

function spResolveAsset(string $path): string
{
    $trimmed = ltrim($path, '/');
    if (str_starts_with($trimmed, 'Modules/SponsorsEvents/')) {
        return substr($trimmed, strlen('Modules/SponsorsEvents/'));
    }
    return $trimmed;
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

    return 'Modules/SponsorsEvents/uploads/' . $directory . '/' . $filename;
}
