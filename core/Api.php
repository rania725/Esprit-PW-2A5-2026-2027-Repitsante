<?php
/** Utilitaires de l'API JSON : session, réponses, jeton CSRF. */
class Api
{
    public static function demarrer(): void
    {
        session_start();
        header('Content-Type: application/json; charset=utf-8');
        spl_autoload_register(function (string $classe) {
            foreach (['config', 'models', 'controllers'] as $dossier) {
                $fichier = __DIR__ . "/../$dossier/$classe.php";
                if (is_file($fichier)) { require $fichier; return; }
            }
        });
    }

    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function fail(string $message, int $code = 400, array $erreurs = []): void
    {
        self::json(['message' => $message, 'erreurs' => $erreurs], $code);
    }

    public static function jeton(): string
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        return $_SESSION['csrf'];
    }

    public static function verifierCsrf(): void
    {
        $recu = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $recu)) {
            self::fail('Jeton de sécurité invalide. Rechargez la page.', 403);
        }
    }

    public static function connecter(array $b): array
    {
        $ok = ($b['identifiant'] ?? '') === Admin::IDENTIFIANT
            && password_verify((string)($b['mot_de_passe'] ?? ''), Admin::HACHAGE);
        if (!$ok) {
            sleep(1); // freine les essais répétés
            self::fail('Identifiant ou mot de passe incorrect.', 422);
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        return ['message' => 'Connexion réussie.'];
    }

    public static function deconnecter(): array
    {
        unset($_SESSION['admin']);
        return ['message' => 'Déconnecté.'];
    }

    public static function corps(): array
    {
        $d = json_decode(file_get_contents('php://input'), true);
        return is_array($d) ? $d : [];
    }
}
