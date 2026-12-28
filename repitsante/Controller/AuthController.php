<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/UserModel.php';

/**
 * Controller/AuthController.php
 * Authentification, sessions, rôles et CSRF (cf. workshop Sessions et Sécurité PHP).
 */
class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------------- Session / rôles ----------------
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Accès refusé : vous n\'avez pas les droits nécessaires.');
        }
    }

    // ---------------- Login / logout ----------------
    public function login(array $post): array
    {
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        if ($email === '' || $password === '') {
            return ['Veuillez saisir votre email et votre mot de passe.'];
        }
        $stmt = $this->db->prepare('SELECT id, username, password, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password'])) {
            return ['Email ou mot de passe incorrect.'];
        }
        session_regenerate_id(true);
        $user = UserModel::fromArray($row);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        return [];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Liste des patients (rôle user), utilisée par le back office. */
    public function listPatients(): array
    {
        return $this->db->query("SELECT id, username, email FROM users WHERE role = 'user' ORDER BY username")->fetchAll();
    }

    // ---------------- CSRF ----------------
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function checkCsrf(?string $token): bool
    {
        return $token !== null && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ---------------- Pages (appelées par le routeur index.php) ----------------
    /** Redirige vers l'espace qui correspond au rôle. */
    public function home(): void
    {
        if (!self::isAuthenticated()) {
            redirect('login');
        }
        redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'accueil');
    }

    public function loginPage(): void
    {
        if (self::isAuthenticated()) {
            redirect('home');
        }
        $errors = [];
        if (isPost()) {
            $errors = $this->login($_POST);
            if (!$errors) {
                redirect('home');
            }
        }
        render('Auth/login', ['title' => 'Connexion', 'errors' => $errors]);
    }

    public function logoutPage(): void
    {
        if (isPost()) {
            $this->logout();
        }
        redirect('login');
    }
}
