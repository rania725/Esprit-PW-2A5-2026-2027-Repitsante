<?php
declare(strict_types=1);

final class PasswordResetController
{
    private PasswordResetModel $passwordResets;

    public function __construct()
    {
        $this->passwordResets = new PasswordResetModel();
    }

    public function requestCode(string $method): void
    {
        $email = requestText($_SESSION, 'password_reset_email');
        $channel = requestText($_SESSION, 'password_reset_channel') ?: 'email';
        $errors = [];
        if ($method === 'POST') {
            requireCsrf();
            $email = trim(requestText($_POST, 'email'));
            $channel = requestText($_POST, 'channel');
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 150) {
                $errors['email'] = $email === '' ? 'L’adresse e-mail est obligatoire.' : 'Entre une adresse e-mail valide.';
            }
            if (!in_array($channel, ['email', 'sms'], true)) {
                $errors['channel'] = 'Choisis un mode de vérification valide.';
            }
            if ($errors === [] && $channel === 'email' && !passwordResetEmailConfigured()) {
                $errors['general'] = 'L’envoi e-mail n’est pas configuré. Contacte l’administrateur avant de réessayer.';
            }
            if ($errors === [] && $channel === 'sms' && !passwordResetSmsConfigured()) {
                $errors['general'] = 'L’envoi SMS n’est pas configuré. Contacte l’administrateur avant de réessayer.';
            }

            if ($errors === []) {
                $request = $this->passwordResets->issueCode($email, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $channel);
                if ($request !== null) {
                    if ($channel === 'sms' && preg_match('/\A\+[1-9][0-9]{7,14}\z/D', $request['phone']) !== 1) {
                        $this->passwordResets->invalidateCode($request['email_hash']);
                        $errors['general'] = 'Le numéro enregistré doit être au format international E.164 pour recevoir un SMS. Modifie-le dans ton profil ou choisis l’e-mail.';
                        http_response_code(422);
                    } else {
                        $sent = $channel === 'email'
                            ? sendPasswordResetCode($request['email'], $request['code'])
                            : sendPasswordResetSms($request['phone'], $request['code']);
                        if (!$sent) {
                            $this->passwordResets->invalidateCode($request['email_hash']);
                            $errors['general'] = 'Le service de vérification n’a pas pu envoyer le code. Vérifie sa configuration et réessaie plus tard.';
                            http_response_code(503);
                        }
                    }
                }
                if ($errors === []) {
                    $_SESSION['password_reset_email_hash'] = PasswordResetModel::emailHash($email, $channel);
                    $_SESSION['password_reset_email'] = $email;
                    $_SESSION['password_reset_channel'] = $channel;
                    unset($_SESSION['password_reset_verified_hash'], $_SESSION['password_reset_verified_at']);
                    redirect('password-code');
                }
            } else {
                http_response_code(422);
            }
        }

        render('front/password-forgot', 'Mot de passe oublié', compact('email', 'channel', 'errors'));
    }

    public function verifyCode(string $method): void
    {
        $emailHash = $_SESSION['password_reset_email_hash'] ?? null;
        if (!is_string($emailHash)) {
            redirect('password-forgot');
        }

        $errors = [];
        $code = '';
        if ($method === 'POST') {
            requireCsrf();
            $code = requestText($_POST, 'code');
            if (strlen($code) > 32) {
                $code = '';
            }
            $verifiedCodeHash = $code === '' ? null : $this->passwordResets->verifyCode($emailHash, $code);
            if ($verifiedCodeHash === null) {
                $errors['code'] = $code === ''
                    ? 'Le code de vérification est obligatoire.'
                    : 'Ce code n’est pas valide ou a expiré. Demande un nouveau code.';
                http_response_code(422);
            } else {
                $_SESSION['password_reset_verified_hash'] = $verifiedCodeHash;
                $_SESSION['password_reset_verified_at'] = time();
                session_regenerate_id(true);
                redirect('password-new');
            }
        }

        $channel = requestText($_SESSION, 'password_reset_channel') ?: 'email';
        render('front/password-code', 'Saisir le code', compact('errors', 'channel', 'code'));
    }

    public function setNewPassword(string $method): void
    {
        $emailHash = $_SESSION['password_reset_email_hash'] ?? null;
        $verifiedCodeHash = $_SESSION['password_reset_verified_hash'] ?? null;
        $verifiedAt = $_SESSION['password_reset_verified_at'] ?? null;
        if (
            !is_string($emailHash)
            || !is_string($verifiedCodeHash)
            || !is_int($verifiedAt)
            || $verifiedAt > time()
            || time() - $verifiedAt > 600
        ) {
            unset($_SESSION['password_reset_verified_hash'], $_SESSION['password_reset_verified_at']);
            redirect(is_string($emailHash) ? 'password-code' : 'password-forgot');
        }

        $errors = [];
        if ($method === 'POST') {
            requireCsrf();
            $password = requestText($_POST, 'password');
            $confirmation = requestText($_POST, 'password_confirm');
            if (!$this->validPassword($password)) {
                $errors['password'] = $password === ''
                    ? 'Le nouveau mot de passe est obligatoire.'
                    : 'Choisis un mot de passe d’au moins 8 caractères et de 72 octets maximum.';
            }
            if ($confirmation === '') {
                $errors['password_confirm'] = 'La confirmation du mot de passe est obligatoire.';
            } elseif ($password !== $confirmation) {
                $errors['password_confirm'] = 'Les deux mots de passe doivent être identiques.';
            }

            if ($errors === []) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if ($this->passwordResets->updatePassword($emailHash, $verifiedCodeHash, $passwordHash)) {
                    $_SESSION = [];
                    session_regenerate_id(true);
                    flash('Ton mot de passe a été modifié. Tu peux te connecter.');
                    redirect('login');
                }

                unset($_SESSION['password_reset_verified_hash'], $_SESSION['password_reset_verified_at']);
                flash('Le code n’est plus valide. Demande un nouveau code.');
                redirect('password-code');
            }
        }

        render('front/password-new', 'Nouveau mot de passe', compact('errors'));
    }

    private function validPassword(string $password): bool
    {
        return strlen($password) <= 72
            && preg_match('/^.{8,}$/usD', $password) === 1
            && !str_contains($password, "\0");
    }
}
