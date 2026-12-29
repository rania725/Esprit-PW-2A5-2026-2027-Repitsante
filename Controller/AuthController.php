<?php
declare(strict_types=1);

final class AuthController
{
    private const USER_FIELDS = 'id, username, first_name, last_name, email, role, created_at, phone, profile_photo, is_blocked';
    private const PROFILE_PHOTO_MAX_BYTES = 2097152;
    private const PROFILE_PHOTO_MAX_PIXELS = 25000000;

    public function home(): void
    {
        render('front/home', 'Accueil', ['account' => $this->currentUser(), 'section' => 'home']);
    }

    public function register(string $method): void
    {
        $this->redirectIfSignedIn();
        $values = ['username' => '', 'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => ''];
        $errors = [];

        if ($method === 'POST') {
            requireCsrf();
            [$values, $password, $errors] = $this->validateUser(false, true);
            $confirmation = requestText($_POST, 'password_confirm');
            if ($confirmation === '') {
                $errors['password_confirm'] = 'La confirmation du mot de passe est obligatoire.';
            } elseif ($password !== $confirmation) {
                $errors['password_confirm'] = 'Les deux mots de passe doivent être identiques.';
            }
            if ($errors === []) {
                $errors = $this->writeUser($values + ['role' => 'user'], $password);
                if ($errors === []) {
                    $st = Database::getConnection()->prepare(
                        'SELECT id, username, first_name, role, is_blocked FROM users WHERE email = ? LIMIT 1'
                    );
                    $st->execute([$values['email']]);
                    $created = $st->fetch();
                    if (is_array($created) && (int) $created['is_blocked'] === 0) {
                        session_regenerate_id(true);
                        $_SESSION = [
                            'user_id' => (int) $created['id'],
                            'role' => (string) $created['role'],
                            'last_activity' => time(),
                        ];
                        $displayName = trim((string) ($created['first_name'] ?? ''));
                        if ($displayName === '') {
                            $displayName = (string) $created['username'];
                        }
                        flash("Bienvenue chez Répit Santé, {$displayName} ! Votre compte a été créé avec succès.");
                        redirect('dashboard');
                    }
                    flash('Ton compte a été créé. Tu peux te connecter.');
                    redirect('login');
                }
            }
            http_response_code(422);
        }
        render('front/register', 'Créer un compte', compact('values', 'errors'));
    }

    public function login(string $method): void
    {
        $this->redirectIfSignedIn();
        $email = '';
        $errors = [];

        if ($method === 'POST') {
            requireCsrf();
            $email = trim(requestText($_POST, 'email'));
            $password = requestText($_POST, 'password');

            if ($email === '') {
                $errors['email'] = 'L’adresse e-mail est obligatoire.';
            } elseif (!$this->validEmail($email)) {
                $errors['email'] = 'Entre une adresse e-mail valide.';
            }
            if ($password === '') {
                $errors['password'] = 'Le mot de passe est obligatoire.';
            } elseif (!$this->validPassword($password, 1)) {
                $errors['password'] = 'Entre ton mot de passe (72 octets maximum).';
            }

            if ($errors === []) {
                $statement = Database::getConnection()->prepare('SELECT id, role, password, is_blocked FROM users WHERE email = ?');
                $statement->execute([$email]);
                $row = $statement->fetch();

                if ($row && password_verify($password, $row['password'])) {
                    if ((bool) $row['is_blocked']) {
                        $errors['general'] = 'Ce compte est bloqué. Contacte un administrateur.';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION = [
                            'user_id' => (int) $row['id'],
                            'role' => $row['role'],
                            'last_activity' => time(),
                        ];
                        redirect(match ($row['role']) {
                            'admin' => 'admin',
                            'medecin' => 'medical',
                            'responsable_service' => 'service-space',
                            default => 'dashboard',
                        });
                    }
                } else {
                    $errors['password'] = 'Adresse e-mail ou mot de passe incorrect.';
                }
            }
            http_response_code(422);
        }

        render('front/login', 'Connexion', compact('email', 'errors'));
    }

    public function dashboard(string $method): void
    {
        if ($method === 'POST') {
            $this->editProfile($method);
            return;
        }
        $account = $this->requireAuth();
        $section = 'profile';
        render('front/profile', 'Mon profil', compact('account', 'section'));
    }

    public function editProfile(string $method): void
    {
        $account = $this->requireAuth();
        $values = [
            'username' => $account->getUsername(),
            'first_name' => $account->getFirstName(),
            'last_name' => $account->getLastName(),
            'email' => $account->getEmail(),
            'phone' => $account->getPhone() ?? '',
        ];
        $errors = [];
        $removePhotoRequested = false;

        if ($method === 'POST') {
            requireCsrf();
            [$values, , $errors] = $this->validateUser(false, false, $account->getId());
            $removePhotoRequested = requestText($_POST, 'remove_profile_photo') === '1';

            $newPhoto = null;
            if ($errors === []) {
                [$newPhoto, $photoError] = $this->storeProfilePhoto($_FILES['profile_photo'] ?? []);
                if ($photoError !== null) {
                    $errors['profile_photo'] = $photoError;
                }
            }

            if ($errors === []) {
                $oldPhoto = $account->getProfilePhoto();
                $profilePhoto = $newPhoto ?? ($removePhotoRequested ? null : $oldPhoto);

                try {
                    $statement = Database::getConnection()->prepare(
                        'UPDATE users SET username = ?, first_name = ?, last_name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?'
                    );
                    $statement->execute([
                        $values['username'],
                        $values['first_name'],
                        $values['last_name'],
                        $values['email'],
                        $values['phone'] === '' ? null : $values['phone'],
                        $profilePhoto,
                        $account->getId(),
                    ]);
                } catch (PDOException $exception) {
                    if ($newPhoto !== null) {
                        $this->deleteProfilePhoto($newPhoto);
                    }
                    throw $exception;
                }

                if ($oldPhoto !== null && $oldPhoto !== $profilePhoto) {
                    $this->deleteProfilePhoto($oldPhoto);
                }
                flash('Ton profil a été mis à jour.');
                redirect('dashboard');
            }

            http_response_code(422);
        }

        $section = 'profile';
        render('front/profile-edit', 'Modifier mon profil', compact('account', 'section', 'values', 'errors', 'removePhotoRequested'));
    }

    public function changePassword(string $method): void
    {
        $account = $this->requireAuth();
        $errors = [];
        if ($method === 'POST') {
            requireCsrf();
            $current = requestText($_POST, 'current_password');
            $password = requestText($_POST, 'password');
            $confirmation = requestText($_POST, 'password_confirm');
            $statement = Database::getConnection()->prepare('SELECT password FROM users WHERE id = ?');
            $statement->execute([$account->getId()]);
            $passwordHash = $statement->fetchColumn();
            if ($current === '') {
                $errors['current_password'] = 'Veuillez saisir votre mot de passe actuel.';
            } elseif (!is_string($passwordHash) || !password_verify($current, $passwordHash)) {
                $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
            }
            if (!$this->validPassword($password, 8)) {
                $errors['password'] = $password === ''
                    ? 'Veuillez saisir votre nouveau mot de passe.'
                    : 'Le nouveau mot de passe ne respecte pas les règles de sécurité (8 caractères minimum, 72 octets maximum).';
            }
            if ($confirmation === '') {
                $errors['password_confirm'] = 'Veuillez confirmer votre nouveau mot de passe.';
            } elseif ($password !== $confirmation) {
                $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
            }
            if ($errors === []) {
                $statement = Database::getConnection()->prepare('UPDATE users SET password = ? WHERE id = ?');
                $statement->execute([password_hash($password, PASSWORD_DEFAULT), $account->getId()]);
                session_regenerate_id(true);
                flash('Ton mot de passe a été modifié.');
                redirect('dashboard');
            }
            http_response_code(422);
        }
        $section = 'profile';
        render('front/password-change', 'Modifier mon mot de passe', compact('account', 'errors', 'section'));
    }

    public function adminProfile(): void
    {
        $account = $this->requireRole('admin');
        $section = 'admin-profile';
        render('admin/admin-profile', 'Profil administrateur', compact('account', 'section'), 'admin');
    }

    public function adminSettings(): void
    {
        $account = $this->requireRole('admin');
        $section = 'settings';
        render('admin/settings', 'Paramètres', compact('account', 'section'), 'admin');
    }

    public function profilePhoto(): void
    {
        $account = $this->requireAuth();
        $filename = $account->getProfilePhoto();
        if ($filename === null || preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/D', $filename) !== 1) {
            errorPage(404, 'Aucune photo de profil n’est disponible.');
        }

        $extensions = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $path = $this->profilePhotoDirectory() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            errorPage(404, 'Aucune photo de profil n’est disponible.');
        }
        if (!is_readable($path)) {
            error_log('Unable to read profile photo: ' . $path);
            errorPage(503, 'La photo de profil est temporairement indisponible.');
        }

        header('Content-Type: ' . $extensions[$extension]);
        header('Content-Disposition: inline; filename="profile-photo.' . $extension . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function logout(): void
    {
        $this->requireAuth();
        requireCsrf();
        endSession();
        redirect('login');
    }

    private function currentUser(): ?UserModel
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('Ta session est invalide. Reconnecte-toi.');
            return null;
        }
        $user = $this->findUser((int) $id);
        if ($user === null) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('Ta session est invalide. Reconnecte-toi.');
            return null;
        }
        if ($user->isBlocked()) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('Ce compte est bloqué. Contacte un administrateur.');
            return null;
        }
        $_SESSION['role'] = $user->getRole();
        return $user;
    }

    public static function isAuthenticated(): bool
    {
        return filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public static function userId(): int
    {
        $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? 0 : (int) $id;
    }

    public static function csrfToken(): string
    {
        return csrfToken();
    }

    public static function checkCsrf(?string $token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }

    public static function requireAuth(): UserModel
    {
        $controller = new self();
        $user = $controller->currentUser();
        if ($user === null) {
            if (!isset($_SESSION['flash'])) {
                flash('Connecte-toi pour accéder à cette page.');
            }
            redirect('login');
        }
        return $user;
    }

    public static function requireRole(string $role): UserModel
    {
        $user = self::requireAuth();
        if ($_SESSION['role'] !== $role) {
            errorPage(403, 'Cette page n’est pas accessible avec ce rôle.');
        }
        return $user;
    }

    public function listPatients(): array
    {
        return Database::getConnection()
            ->query("SELECT id, username, email FROM users WHERE role = 'user' ORDER BY username")
            ->fetchAll();
    }

    private function redirectIfSignedIn(): void
    {
        $account = $this->currentUser();
        if ($account !== null) {
            redirect(match ($account->getRole()) {
                'admin' => 'admin',
                'medecin' => 'medical',
                default => 'dashboard',
            });
        }
    }

    private function findUser(int $id): ?UserModel
    {
        $statement = Database::getConnection()->prepare('SELECT ' . self::USER_FIELDS . ' FROM users WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    private function requestedUser(): UserModel
    {
        $id = filter_var(requestText($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = $id === false ? null : $this->findUser($id);
        if ($user === null) {
            errorPage(404, 'Cet utilisateur est introuvable.');
        }
        return $user;
    }

    public function users(bool $blockedOnly = false): void
    {
        $account = $this->requireRole('admin');
        $query = searchQuery();
        $sql = 'SELECT ' . self::USER_FIELDS . ' FROM users';
        $parameters = [];
        $roleFilter = requestText($_GET, 'role');
        if (!in_array($roleFilter, ['', 'user', 'admin', 'medecin', 'responsable_service'], true)) {
            $roleFilter = '';
        }
        $statusFilter = requestText($_GET, 'status');
        if (!in_array($statusFilter, ['', 'active', 'blocked'], true)) {
            $statusFilter = '';
        }
        $conditions = [];

        if ($query !== '') {
            $conditions[] = '(LOCATE(?, username) > 0 OR LOCATE(?, first_name) > 0 OR LOCATE(?, last_name) > 0 OR LOCATE(?, email) > 0)';
            array_push($parameters, $query, $query, $query, $query);
        }
        if ($roleFilter !== '') {
            $conditions[] = 'role = ?';
            $parameters[] = $roleFilter;
        }
        if ($blockedOnly) {
            $conditions[] = 'is_blocked = 1';
            $statusFilter = 'blocked';
        } elseif ($statusFilter !== '') {
            $conditions[] = 'is_blocked = ?';
            $parameters[] = $statusFilter === 'blocked' ? 1 : 0;
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $statement = Database::getConnection()->prepare($sql . ' ORDER BY id DESC');
        $statement->execute($parameters);
        $users = array_map([UserModel::class, 'fromArray'], $statement->fetchAll());
        $stats = UserModel::statistics();
        $section = $blockedOnly ? 'blocked-users' : 'users';

        $title = $blockedOnly ? 'Utilisateurs bloqués' : 'Gestion des utilisateurs';
        render('admin/users', $title, compact('account', 'query', 'users', 'stats', 'section', 'roleFilter', 'statusFilter', 'blockedOnly'), 'admin');
    }

    public function userDetails(): void
    {
        $account = $this->requireRole('admin');
        $target = $this->requestedUser();
        $section = 'user-details';
        render('admin/user-details', 'Détails de l’utilisateur', compact('account', 'target', 'section'), 'admin');
    }

    public function setUserBlocked(bool $blocked): void
    {
        $account = $this->requireRole('admin');
        $target = $this->requestedUser();
        if ($target->getId() === $account->getId()) {
            errorPage(403, 'Tu ne peux pas modifier le statut de ton propre compte.');
        }
        requireCsrf();

        $updated = $this->asAdmin($account, $target, function () use ($target, $blocked): bool {
            $database = Database::getConnection();
            $statement = $database->prepare('SELECT role FROM users WHERE id = ? FOR UPDATE');
            $statement->execute([$target->getId()]);
            $role = $statement->fetchColumn();
            if ($role === false) {
                return false;
            }
            if ($blocked && $role === 'admin') {
                $activeAdmins = (int) $database->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_blocked = 0"
                )->fetchColumn();
                if ($activeAdmins <= 1) {
                    return false;
                }
            }
            $statement = $database->prepare('UPDATE users SET is_blocked = ? WHERE id = ?');
            $statement->execute([$blocked ? 1 : 0, $target->getId()]);
            return true;
        });
        if (!$updated) {
            errorPage(409, 'Cette action empêcherait tout administrateur de rester actif.');
        }

        flash($blocked ? 'Compte bloqué.' : 'Compte débloqué.');
        redirect('users');
    }

    public function saveUser(string $method, bool $editing): void
    {
        $account = $this->requireRole('admin');
        $target = $editing ? $this->requestedUser() : null;
        $ownAccount = $target !== null && $target->getId() === $account->getId();
        $values = [
            'username' => $target ? $target->getUsername() : '',
            'first_name' => $target ? $target->getFirstName() : '',
            'last_name' => $target ? $target->getLastName() : '',
            'email' => $target ? $target->getEmail() : '',
            'phone' => $target ? ($target->getPhone() ?? '') : '',
            'role' => $target ? $target->getRole() : 'user',
        ];
        $errors = [];

        if ($method === 'POST') {
            requireCsrf();
            [$values, $password, $errors] = $this->validateUser(true, !$editing, $target?->getId());
            $confirmation = requestText($_POST, 'password_confirm');
            if (!$editing || $password !== '') {
                if ($confirmation === '') {
                    $errors['password_confirm'] = 'La confirmation du mot de passe est obligatoire.';
                } elseif ($password !== $confirmation) {
                    $errors['password_confirm'] = 'Les deux mots de passe doivent être identiques.';
                }
            }
            if ($ownAccount && $values['role'] !== 'admin') {
                $errors['role'] = 'Tu dois conserver le rôle administrateur sur ton compte.';
                $values['role'] = 'admin';
            }

            if ($errors === []) {
                $errors = $this->asAdmin($account, $target, function () use ($values, $password, $target) {
                    return $this->writeUser($values, $password, $target?->getId());
                });
                if ($errors === []) {
                    flash($editing ? 'Utilisateur modifié.' : 'Utilisateur ajouté.');
                    redirect('users');
                }
            }
            http_response_code(422);
        }

        $section = $editing ? 'user-edit' : 'user-create';
        $title = $editing ? 'Modifier un utilisateur' : 'Ajouter un utilisateur';
        render('admin/user-form', $title, compact('account', 'target', 'values', 'errors', 'section', 'ownAccount'), 'admin');
    }

    public function deleteUser(string $method): void
    {
        $account = $this->requireRole('admin');
        $target = $this->requestedUser();
        if ($target->getId() === $account->getId()) {
            errorPage(403, 'Tu ne peux pas supprimer ton propre compte administrateur.');
        }

        if ($method === 'POST') {
            requireCsrf();
            $this->asAdmin($account, $target, function () use ($target) {
                $database = Database::getConnection();
                $statement = $database->prepare(
                    'DELETE conversations FROM conversations
                    INNER JOIN conversation_participants
                        ON conversation_participants.conversation_id = conversations.id
                    WHERE conversation_participants.user_id = ?'
                );
                $statement->execute([$target->getId()]);
                $statement = $database->prepare('DELETE FROM users WHERE id = ?');
                $statement->execute([$target->getId()]);
            });
            flash('Utilisateur supprimé.');
            redirect('users');
        }

        $section = 'users';
        render('admin/user-delete', 'Supprimer un utilisateur', compact('account', 'target', 'section'), 'admin');
    }

    private function asAdmin(UserModel $account, ?UserModel $target, callable $operation): mixed
    {
        $database = Database::getConnection();
        $database->beginTransaction();

        try {
            // Sérialise les modifications de comptes administrateurs et vérifie le rôle actuel.
            $statement = $database->prepare('SELECT id FROM users WHERE role = ? ORDER BY id FOR UPDATE');
            $statement->execute(['admin']);
            $adminIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
            if (!in_array($account->getId(), $adminIds, true)) {
                $database->rollBack();
                errorPage(403, 'Ce compte ne dispose plus du rôle administrateur.');
            }
            if ($target !== null) {
                $statement = $database->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
                $statement->execute([$target->getId()]);
                if ($statement->fetchColumn() === false) {
                    $database->rollBack();
                    errorPage(404, 'Cet utilisateur est introuvable.');
                }
            }

            $result = $operation();
            $database->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    private function validateUser(bool $admin, bool $requiresPassword, ?int $existingId = null): array
    {
        $values = [
            'username' => trim(requestText($_POST, 'username')),
            'first_name' => trim(requestText($_POST, 'first_name')),
            'last_name' => trim(requestText($_POST, 'last_name')),
            'email' => trim(requestText($_POST, 'email')),
            'phone' => trim(requestText($_POST, 'phone')),
        ];
        $password = requestText($_POST, 'password');
        $errors = [];

        if (preg_match('/^[a-zA-Z0-9_-]{3,50}$/D', $values['username']) !== 1) {
            $errors['username'] = $values['username'] === '' ? 'Le nom d’utilisateur est obligatoire.' : 'Entre de 3 à 50 caractères (lettres sans accents, chiffres, tirets ou tirets bas).';
        }
        foreach (['first_name' => 'prénom', 'last_name' => 'nom'] as $field => $label) {
            if ($values[$field] === '' || strlen($values[$field]) > 320 || preg_match('/\A[\p{L}\p{M}][\p{L}\p{M} .\'-]{0,79}\z/uD', $values[$field]) !== 1) {
                $errors[$field] = $values[$field] === '' ? 'Le ' . $label . ' est obligatoire.' : 'Utilise uniquement des lettres, espaces, apostrophes ou traits d’union (80 caractères maximum).';
            }
        }
        if (!$this->validEmail($values['email'])) {
            $errors['email'] = $values['email'] === '' ? 'L’adresse e-mail est obligatoire.' : 'Entre une adresse e-mail valide.';
        }
        if (!$this->validPhone($values['phone'])) {
            $errors['phone'] = 'Entre un numéro valide de 6 à 20 chiffres.';
        }
        if ($errors === []) {
            $statement = Database::getConnection()->prepare(
                'SELECT username, email FROM users WHERE (username = ? OR email = ?) AND (? IS NULL OR id <> ?)'
            );
            $statement->execute([$values['username'], $values['email'], $existingId, $existingId]);
            foreach ($statement->fetchAll() as $existing) {
                if ($existing['username'] === $values['username']) {
                    $errors['username'] = 'Ce nom d’utilisateur est déjà utilisé.';
                }
                if (strcasecmp($existing['email'], $values['email']) === 0) {
                    $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
                }
            }
        }
        if (($requiresPassword || $password !== '') && !$this->validPassword($password, 8)) {
            $errors['password'] = $password === '' && $requiresPassword
                ? 'Le mot de passe est obligatoire.'
                : 'Choisis un mot de passe d’au moins 8 caractères et de 72 octets maximum.';
        }
        if ($admin) {
            $values['role'] = requestText($_POST, 'role');
            if (!in_array($values['role'], ['user', 'admin', 'medecin', 'responsable_service'], true)) {
                $errors['role'] = 'Sélectionne un rôle valide.';
            }
        }
        return [$values, $password, $errors];
    }

    private function validPhone(string $phone): bool
    {
        if ($phone === '') {
            return true;
        }

        $digitCount = preg_match_all('/[0-9]/', $phone);
        return strlen($phone) <= 30
            && preg_match('/\A\+?[0-9\s().-]+\z/D', $phone) === 1
            && $digitCount >= 6
            && $digitCount <= 20;
    }

    private function storeProfilePhoto(array $upload): array
    {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($error)) {
            return [null, 'Le fichier envoyé est invalide.'];
        }
        if ($error === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return [null, $error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
                ? 'La photo ne doit pas dépasser 2 Mo.'
                : 'La photo n’a pas pu être téléversée. Réessaie.'];
        }

        $temporaryPath = $upload['tmp_name'] ?? '';
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            return [null, 'Le fichier envoyé est invalide.'];
        }

        $size = filesize($temporaryPath);
        if ($size === false || $size < 1 || $size > self::PROFILE_PHOTO_MAX_BYTES) {
            return [null, 'La photo ne doit pas dépasser 2 Mo.'];
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $image = @getimagesize($temporaryPath);
        $supportedTypes = [
            IMAGETYPE_JPEG => ['mime' => 'image/jpeg', 'extension' => 'jpg'],
            IMAGETYPE_PNG => ['mime' => 'image/png', 'extension' => 'png'],
            IMAGETYPE_WEBP => ['mime' => 'image/webp', 'extension' => 'webp'],
        ];
        if (
            !is_array($image)
            || !isset($supportedTypes[$image[2] ?? null])
            || $mime !== $supportedTypes[$image[2]]['mime']
        ) {
            return [null, 'Choisis une image JPEG, PNG ou WebP valide.'];
        }

        $width = (int) $image[0];
        $height = (int) $image[1];
        if (
            $width < 1
            || $height < 1
            || $width > 8000
            || $height > 8000
            || $width * $height > self::PROFILE_PHOTO_MAX_PIXELS
        ) {
            return [null, 'Les dimensions de la photo sont trop grandes.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $supportedTypes[$image[2]]['extension'];
        $destination = $this->profilePhotoDirectory() . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            return [null, 'La photo n’a pas pu être enregistrée. Réessaie.'];
        }

        return [$filename, null];
    }

    private function profilePhotoDirectory(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile';
    }

    private function deleteProfilePhoto(string $filename): void
    {
        if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/D', $filename) !== 1) {
            error_log('Refusing to delete invalid profile photo filename.');
            return;
        }

        $path = $this->profilePhotoDirectory() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && !unlink($path)) {
            error_log('Unable to remove profile photo: ' . $path);
        }
    }

    private function validEmail(string $email): bool
    {
        return strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function validPassword(string $password, int $minimum): bool
    {
        return strlen($password) <= 72
            && preg_match('/^.{' . $minimum . ',}$/usD', $password) === 1
            && !str_contains($password, "\0");
    }

    private function writeUser(array $values, string $password, ?int $id = null): array
    {
        $database = Database::getConnection();
        if ($password !== '') {
            $values['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($id === null) {
            $sql = 'INSERT INTO users (username, first_name, last_name, email, phone, role, password) VALUES (:username, :first_name, :last_name, :email, :phone, :role, :password)';
        } else {
            $sql = 'UPDATE users SET username = :username, first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, role = :role';
            if (isset($values['password'])) {
                $sql .= ', password = :password';
            }
            $sql .= ' WHERE id = :id';
            $values['id'] = $id;
        }

        try {
            $database->prepare($sql)->execute($values);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $statement = $database->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
                $statement->execute([$values['username'], $values['email']]);
                $errors = [];
                foreach ($statement->fetchAll() as $existing) {
                    if ($existing['username'] === $values['username']) {
                        $errors['username'] = 'Ce nom d’utilisateur est déjà utilisé.';
                    }
                    if (strcasecmp($existing['email'], $values['email']) === 0) {
                        $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
                    }
                }
                return $errors !== [] ? $errors : ['general' => 'Le compte existe déjà.'];
            }
            throw $exception;
        }

        return [];
    }
}
