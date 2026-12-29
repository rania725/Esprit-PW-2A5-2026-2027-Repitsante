<?php
declare(strict_types=1);

/**
 * Utilitaires de l'API JSON unifiée (Articles, Commentaires, Dons de sang, Chatbot).
 * Authentification branchée sur la table unique `users` de Répit Santé (aucune auth séparée).
 */
require_once dirname(__DIR__) . '/config/http.php';
require_once dirname(__DIR__) . '/config/database.php';

class Api
{
    public static function demarrer(): void
    {
        startSession();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        spl_autoload_register(function (string $classe) {
            $root = dirname(__DIR__);
            foreach (['config', 'models', 'Models', 'controllers', 'Controller'] as $dossier) {
                $fichier = $root . "/{$dossier}/{$classe}.php";
                if (is_file($fichier)) {
                    require_once $fichier;
                    return;
                }
            }
        });
    }

    public static function json(array $data, int $code = 200): void
    {
        if (ob_get_level() > 0) {
            @ob_clean();
        }
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function fail(string $message, int $code = 400, array $erreurs = []): void
    {
        self::json(['success' => false, 'message' => $message, 'erreurs' => $erreurs], $code);
    }

    public static function jeton(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['csrf'] = $_SESSION['csrf_token'];
        return $_SESSION['csrf_token'];
    }

    public static function verifierCsrf(): void
    {
        $recu = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        $attendu = (string) ($_SESSION['csrf_token'] ?? $_SESSION['csrf'] ?? '');
        if ($attendu === '' || $recu === '' || !hash_equals($attendu, $recu)) {
            self::fail('Jeton de sécurité invalide. Rechargez la page.', 403);
        }
    }

    public static function userId(): ?int
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    public static function userRole(): string
    {
        return (string) ($_SESSION['role'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::userRole() === 'admin';
    }

    public static function currentUser(): ?array
    {
        $id = self::userId();
        if (!$id) {
            return null;
        }
        $st = Database::getConnection()->prepare(
            'SELECT id, username, first_name, last_name, email, role, phone, profile_photo, is_blocked, email_verified_at, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $st->execute(['id' => $id]);
        $user = $st->fetch();
        if (!$user || (int) $user['is_blocked'] === 1) {
            return null;
        }
        return $user;
    }

    /** Connexion API JSON unifiée sur la table `users`. */
    public static function connecter(array $b): array
    {
        $identifiant = trim((string) ($b['email'] ?? $b['identifiant'] ?? ''));
        $motDePasse = (string) ($b['password'] ?? $b['mot_de_passe'] ?? '');

        if ($identifiant === '' || $motDePasse === '') {
            self::fail('Identifiant et mot de passe requis.', 422);
        }

        $st = Database::getConnection()->prepare(
            'SELECT id, username, first_name, last_name, email, password, role, is_blocked
             FROM users WHERE email = :email OR username = :username LIMIT 1'
        );
        $st->execute(['email' => $identifiant, 'username' => $identifiant]);
        $row = $st->fetch();

        if (!$row || !password_verify($motDePasse, (string) $row['password'])) {
            usleep(250000);
            self::fail('Identifiant ou mot de passe incorrect.', 422);
        }
        if ((int) $row['is_blocked'] === 1) {
            self::fail('Ce compte est bloqué. Contactez un administrateur.', 403);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['role'] = (string) $row['role'];
        $_SESSION['last_activity'] = time();
        if ($row['role'] === 'admin') {
            $_SESSION['admin'] = true;
        } else {
            unset($_SESSION['admin']);
        }

        return [
            'success' => true,
            'message' => 'Connexion réussie.',
            'user' => [
                'id' => (int) $row['id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'role' => $row['role'],
            ],
        ];
    }

    public static function deconnecter(): array
    {
        $_SESSION = [];
        session_regenerate_id(true);
        return ['success' => true, 'message' => 'Déconnecté.'];
    }

    public static function corps(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $d = json_decode($raw, true);
        return is_array($d) ? $d : [];
    }
}
