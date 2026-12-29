<?php
declare(strict_types=1);

/**
 * Pont d'authentification du module Activités, Adhérents, Abonnements & Réclamations (Sarra).
 * S'appuie UNIQUEMENT sur la table `users` et la session unifiée de Répit Santé.
 * Ne donne PAS les privilèges administrateur au rôle `responsable_service`.
 */
require_once dirname(__DIR__, 3) . '/config/http.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
startSession();

function rsMapRoleToSarra(string $role): string
{
    return match ($role) {
        'user', 'patient' => 'patient',
        'admin', 'administrateur' => 'administrateur',
        'responsable_service' => 'responsable_service',
        'medecin' => 'medecin',
        default => $role,
    };
}

function rsMapRoleFromSarra(string $role): string
{
    return match ($role) {
        'patient', 'user' => 'user',
        'administrateur', 'admin' => 'admin',
        'responsable_service' => 'responsable_service',
        'medecin' => 'medecin',
        default => $role,
    };
}

function rsUtilisateur(): ?array
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }

    $st = Database::getConnection()->prepare(
        'SELECT id, username, first_name, last_name, email, role, is_blocked, email_verified_at, created_at
         FROM users WHERE id = :id LIMIT 1'
    );
    $st->execute(['id' => $userId]);
    $row = $st->fetch();
    if (!$row || (int) $row['is_blocked'] === 1) {
        return null;
    }

    $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
    if ($fullName === '') {
        $fullName = (string) $row['username'];
    }

    return [
        'id' => (int) $row['id'],
        'nom' => $fullName,
        'email' => (string) $row['email'],
        'role' => rsMapRoleToSarra((string) $row['role']),
        'role_global' => (string) $row['role'],
        'statut_compte' => ((int) $row['is_blocked'] === 1) ? 'suspendu' : 'actif',
        'email_verifie_le' => $row['email_verified_at'] ?: $row['created_at'],
    ];
}

function rsExigerConnexion(string $redirect = '../../index.php?action=login'): array
{
    $u = rsUtilisateur();
    if (!$u) {
        header('Location: ' . $redirect);
        exit;
    }
    return $u;
}

function rsExigerRole(array $rolesAutorises, string $redirect = '../../index.php?action=login'): array
{
    $u = rsExigerConnexion($redirect);
    $normalises = array_map('rsMapRoleToSarra', $rolesAutorises);
    $tous = array_unique(array_merge($rolesAutorises, $normalises));

    if (!in_array($u['role'], $tous, true) && !in_array($u['role_global'], $tous, true)) {
        http_response_code(403);
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Accès refusé · Répit Santé</title></head><body style="font-family:Segoe UI,Arial,sans-serif;padding:48px;background:#fff1f7;color:#082653;text-align:center"><h1>403 — Accès non autorisé</h1><p>Votre rôle (' . htmlspecialchars($u['role_global'], ENT_QUOTES, 'UTF-8') . ') n’a pas accès à cette ressource.</p><a href="../../index.php?action=home" style="color:#f32972;font-weight:700">Retour à l’accueil</a></body></html>';
        exit;
    }
    return $u;
}

function rsCsrfToken(): string
{
    return csrfToken();
}

function rsVerifierCsrf(): void
{
    $recu = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($recu === '' || !hash_equals(csrfToken(), $recu)) {
        http_response_code(403);
        exit('Jeton de sécurité invalide.');
    }
}

function rsE($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rsBaseUrl(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/Modules/');
    return $pos !== false ? substr($script, 0, $pos) : '';
}

function rsFlash(string $cle, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['rs_flash'][$cle] = $message;
        return $message;
    }
    $val = $_SESSION['rs_flash'][$cle] ?? null;
    unset($_SESSION['rs_flash'][$cle]);
    return is_string($val) ? $val : null;
}
