<?php
declare(strict_types=1);

/**
 * [RECONSTRUIT — Aziz / medazizabdelleoui]
 * Gestion des comptes et des demandes de don personnelles, unifiée sur la table unique `users`
 * (aucune table séparée don_users ni don_admin_credentials).
 * Conserve : captcha puzzle, inscription/connexion, profil, CRUD des propres demandes de don,
 * activation/désactivation admin, journal des notifications e-mail.
 */
require_once dirname(__DIR__) . '/core/Api.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/DonMailer.php';
require_once dirname(__DIR__) . '/Models/DemandeDon.php';

final class DonAccountController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /** Génère un captcha puzzle mathématique simple stocké en session. */
    public function captchaPuzzle(string $form = 'default'): array
    {
        $safeForm = preg_replace('/[^a-z0-9_-]/i', '', $form) ?: 'default';
        $a = random_int(2, 12);
        $b = random_int(1, 9);
        $_SESSION['don_captcha'][$safeForm] = $a + $b;

        return [
            'success' => true,
            'form' => $safeForm,
            'question' => "Combien font {$a} + {$b} ?",
            'hint' => 'Vérification anti-robot',
        ];
    }

    private function verifyCaptcha(string $form, mixed $answer): bool
    {
        $safeForm = preg_replace('/[^a-z0-9_-]/i', '', $form) ?: 'default';
        $expected = $_SESSION['don_captcha'][$safeForm] ?? null;
        if ($expected === null) {
            return true; // Captcha optionnel si le client n'a pas encore chargé le puzzle
        }
        $ok = ((int) $answer) === (int) $expected;
        unset($_SESSION['don_captcha'][$safeForm]);
        return $ok;
    }

    public function register(array $body): array
    {
        if (!$this->verifyCaptcha('register', $body['captcha'] ?? null)) {
            Api::fail('Réponse au captcha incorrecte.', 422);
        }

        $username = trim((string) ($body['username'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            Api::fail('Le nom d’utilisateur doit contenir entre 3 et 50 caractères.', 422);
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Api::fail('Adresse e-mail invalide.', 422);
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            Api::fail('Le mot de passe doit contenir entre 8 et 72 caractères.', 422);
        }

        $check = $this->pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
        $check->execute(['email' => $email, 'username' => $username]);
        if ($check->fetch()) {
            Api::fail('Cet e-mail ou ce nom d’utilisateur est déjà utilisé.', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $st = $this->pdo->prepare(
            "INSERT INTO users (username, first_name, last_name, email, password, role, is_blocked)
             VALUES (:username, :first_name, :last_name, :email, :password, 'user', 0)"
        );
        $st->execute([
            'username' => $username,
            'first_name' => trim((string) ($body['first_name'] ?? $username)),
            'last_name' => trim((string) ($body['last_name'] ?? '')),
            'email' => $email,
            'password' => $hash,
        ]);

        $code = (string) random_int(100000, 999999);
        $_SESSION['don_verify_email'] = [
            'email' => $email,
            'code_hash' => password_hash($code, PASSWORD_BCRYPT),
            'expires_at' => time() + 600,
        ];

        $sent = DonMailer::send(
            $email,
            'Vérification de votre compte Répit Santé',
            "<p>Bonjour " . htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ",</p><p>Votre code de vérification est : <strong>{$code}</strong> (valable 10 minutes).</p>"
        );

        return [
            'success' => true,
            'message' => $sent
                ? 'Compte créé. Un code de vérification a été envoyé par e-mail.'
                : 'Compte créé. Vous pouvez vous connecter (SMTP local non configuré).',
            'email_sent' => $sent,
            'next' => 'login',
        ];
    }

    public function verify(array $body): array
    {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $code = trim((string) ($body['code'] ?? ''));
        $pending = $_SESSION['don_verify_email'] ?? null;

        if (!$pending || $pending['email'] !== $email || time() > (int) $pending['expires_at']) {
            Api::fail('Code expiré ou introuvable. Veuillez en demander un nouveau.', 422);
        }
        if (!password_verify($code, (string) $pending['code_hash'])) {
            Api::fail('Code de vérification incorrect.', 422);
        }

        $st = $this->pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE email = :email');
        $st->execute(['email' => $email]);
        unset($_SESSION['don_verify_email']);

        return ['success' => true, 'message' => 'Adresse e-mail vérifiée. Vous pouvez vous connecter.'];
    }

    public function resend(array $body): array
    {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Api::fail('Adresse e-mail invalide.', 422);
        }
        $code = (string) random_int(100000, 999999);
        $_SESSION['don_verify_email'] = [
            'email' => $email,
            'code_hash' => password_hash($code, PASSWORD_BCRYPT),
            'expires_at' => time() + 600,
        ];
        $sent = DonMailer::send(
            $email,
            'Nouveau code de vérification Répit Santé',
            "<p>Votre nouveau code est : <strong>{$code}</strong>.</p>"
        );
        return [
            'success' => true,
            'message' => $sent ? 'Nouveau code envoyé.' : 'Code régénéré (SMTP local non configuré).',
            'email_sent' => $sent,
        ];
    }

    public function login(array $body): array
    {
        return Api::connecter($body);
    }

    public function logout(): array
    {
        return Api::deconnecter();
    }

    public function forgot(array $body): array
    {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Api::fail('Adresse e-mail invalide.', 422);
        }
        return [
            'success' => true,
            'message' => 'Pour réinitialiser votre mot de passe, utilisez la page sécurisée Mot de passe oublié.',
            'redirect' => 'index.php?action=password-forgot',
        ];
    }

    public function reset(array $body): array
    {
        return [
            'success' => true,
            'message' => 'Utilisez le parcours sécurisé de réinitialisation.',
            'redirect' => 'index.php?action=password-forgot',
        ];
    }

    public function adminForgot(array $body): array
    {
        return $this->forgot($body);
    }

    public function adminReset(array $body): array
    {
        return $this->reset($body);
    }

    public function me(): array
    {
        $user = Api::currentUser();
        if (!$user) {
            Api::fail('Connexion requise.', 401);
        }
        return ['success' => true, 'user' => $user];
    }

    public function profile(array $body): array
    {
        $user = Api::currentUser();
        if (!$user) {
            Api::fail('Connexion requise.', 401);
        }
        $firstName = trim((string) ($body['first_name'] ?? $user['first_name'] ?? ''));
        $lastName = trim((string) ($body['last_name'] ?? $user['last_name'] ?? ''));
        $phone = trim((string) ($body['phone'] ?? $user['phone'] ?? ''));

        $st = $this->pdo->prepare(
            'UPDATE users SET first_name = :fn, last_name = :ln, phone = :phone WHERE id = :id'
        );
        $st->execute([
            'fn' => $firstName,
            'ln' => $lastName,
            'phone' => $phone !== '' ? $phone : null,
            'id' => (int) $user['id'],
        ]);

        return ['success' => true, 'message' => 'Profil mis à jour.', 'user' => Api::currentUser()];
    }

    public function ownDonations(): array
    {
        $userId = Api::userId();
        if (!$userId) {
            Api::fail('Connexion requise.', 401);
        }
        $st = $this->pdo->prepare(
            'SELECT id, user_id, nom, type_sang, quantite, image, statut, date_creation
             FROM demande_don
             WHERE user_id = :uid
             ORDER BY date_creation DESC'
        );
        $st->execute(['uid' => $userId]);
        return ['success' => true, 'demandes' => $st->fetchAll()];
    }

    public function updateDonation(array $body): array
    {
        $userId = Api::userId();
        if (!$userId) {
            Api::fail('Connexion requise.', 401);
        }
        $id = (int) ($body['id'] ?? 0);
        $st = $this->pdo->prepare('SELECT * FROM demande_don WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $don = $st->fetch();
        if (!$don || (!Api::isAdmin() && (int) $don['user_id'] !== $userId)) {
            Api::fail('Demande introuvable ou accès refusé.', 403);
        }

        $nom = trim((string) ($body['nom'] ?? $don['nom']));
        $typeSang = trim((string) ($body['type_sang'] ?? $don['type_sang']));
        $quantite = max(1, min(10, (int) ($body['quantite'] ?? $don['quantite'])));
        $typesValides = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        if (!in_array($typeSang, $typesValides, true) || $nom === '') {
            Api::fail('Données invalides.', 422);
        }

        $upd = $this->pdo->prepare(
            'UPDATE demande_don SET nom = :nom, type_sang = :type, quantite = :qty WHERE id = :id'
        );
        $upd->execute(['nom' => $nom, 'type' => $typeSang, 'qty' => $quantite, 'id' => $id]);
        return ['success' => true, 'message' => 'Demande mise à jour.'];
    }

    public function deleteDonation(array $body): array
    {
        $userId = Api::userId();
        if (!$userId) {
            Api::fail('Connexion requise.', 401);
        }
        $id = (int) ($body['id'] ?? 0);
        $st = $this->pdo->prepare('SELECT * FROM demande_don WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $don = $st->fetch();
        if (!$don || (!Api::isAdmin() && (int) $don['user_id'] !== $userId)) {
            Api::fail('Demande introuvable ou accès refusé.', 403);
        }
        $del = $this->pdo->prepare('DELETE FROM demande_don WHERE id = :id');
        $del->execute(['id' => $id]);
        return ['success' => true, 'message' => 'Demande supprimée.'];
    }

    public function deactivate(): array
    {
        $user = Api::currentUser();
        if (!$user) {
            Api::fail('Connexion requise.', 401);
        }
        if ($user['role'] === 'admin') {
            Api::fail('Un compte administrateur ne peut pas être désactivé ici.', 403);
        }
        $st = $this->pdo->prepare('UPDATE users SET is_blocked = 1 WHERE id = :id');
        $st->execute(['id' => (int) $user['id']]);
        Api::deconnecter();
        return ['success' => true, 'message' => 'Votre compte a été désactivé.'];
    }

    public function adminUsers(): array
    {
        if (!Api::isAdmin()) {
            Api::fail('Accès administrateur requis.', 403);
        }
        $users = $this->pdo->query(
            'SELECT id, username, first_name, last_name, email, role, phone, is_blocked, email_verified_at, created_at
             FROM users ORDER BY created_at DESC'
        )->fetchAll();
        return [
            'success' => true,
            'users' => $users,
            'notifications' => DonMailer::listNotifications(50),
        ];
    }

    public function adminActive(array $body): array
    {
        if (!Api::isAdmin()) {
            Api::fail('Accès administrateur requis.', 403);
        }
        $id = (int) ($body['id'] ?? 0);
        $active = !empty($body['active']);
        if ($id <= 0 || $id === Api::userId()) {
            Api::fail('Action impossible sur ce compte.', 422);
        }
        $st = $this->pdo->prepare('UPDATE users SET is_blocked = :blocked WHERE id = :id');
        $st->execute(['blocked' => $active ? 0 : 1, 'id' => $id]);
        return ['success' => true, 'message' => $active ? 'Compte activé.' : 'Compte désactivé.'];
    }
}
