<?php
declare(strict_types=1);

class AuthController
{
    public function login(): never
    {
        verify_csrf();
        if (!demo_sessions_enabled()) {
            http_response_code(403);
            exit('Les sessions de demonstration sont reservees a un environnement local.');
        }

        $profile = $_POST['profile'] ?? '';

        if (!in_array($profile, ['patient', 'doctor', 'admin'], true)) {
            flash('error', 'Profil de demonstration invalide.');
            redirect('home');
        }

        session_regenerate_id(true);
        $_SESSION['demo_role'] = $profile;
        unset($_SESSION['demo_user_id']);

        if ($profile === 'patient') {
            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($userId, [9001, 9002], true)) {
                unset($_SESSION['demo_role']);
                flash('error', 'Profil de demonstration invalide.');
                redirect('home');
            }
            $_SESSION['demo_user_id'] = $userId;
            redirect('my-record');
        }

        redirect('dashboard');
    }

    public function logout(): never
    {
        verify_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('home');
    }
}
