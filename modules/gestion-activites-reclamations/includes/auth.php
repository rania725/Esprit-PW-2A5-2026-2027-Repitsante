<?php
require_once __DIR__ . '/../controllers/UtilisateurController.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function rsUtilisateur(): ?array
{
    return isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])
        ? $_SESSION['utilisateur']
        : null;
}

function rsExigerRole(array $roles, string $urlConnexion): array
{
    $utilisateur = rsUtilisateur();
    if (!$utilisateur) {
        header('Location: ' . $urlConnexion);
        exit;
    }
    try {
        $courant = (new UtilisateurController())->getParId((int)($utilisateur['id'] ?? 0));
    } catch (Throwable $e) {
        http_response_code(503);
        exit('La vérification de session est indisponible. Vérifiez MySQL et rechargez la page.');
    }
    if (!$courant || $courant['statut_compte'] !== 'actif' || empty($courant['email_verifie_le'])) {
        unset($_SESSION['utilisateur']);
        header('Location: ' . $urlConnexion . '?session=inactive');
        exit;
    }
    $_SESSION['utilisateur'] = [
        'id' => (int)$courant['id'],
        'nom' => $courant['nom'],
        'email' => $courant['email'],
        'role' => $courant['role'],
    ];
    $utilisateur = $_SESSION['utilisateur'];
    if (!in_array($utilisateur['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Accès refusé. Ce compte ne possède pas le rôle nécessaire.');
    }
    return $utilisateur;
}

function rsTokenCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function rsCsrfValide(): bool
{
    return isset($_SESSION['csrf_token'], $_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}

function rsE(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function rsUrlAccueilRole(): string
{
    $utilisateur = rsUtilisateur();
    if (!$utilisateur) return 'login.php';
    if (($utilisateur['role'] ?? '') === 'administrateur') return '../BackOffice/utilisateurs.php';
    if (($utilisateur['role'] ?? '') === 'responsable_service') return '../BackOffice/reclamations.php';
    return 'messages.php';
}

