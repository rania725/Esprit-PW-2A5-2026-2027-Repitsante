<?php
declare(strict_types=1);

// 1. Session sécurisée
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

// 2. Expiration par inactivité (30 min)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");

// 4. Dépendances
require_once __DIR__ . '/config/services.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CreneauController.php';
require_once __DIR__ . '/controllers/RendezVousController.php';

$auth = new AuthController();
$creneaux = new CreneauController();
$rdvs = new RendezVousController();

// ---------------- Helpers d'affichage ----------------
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $action, array $params = []): never
{
    header('Location: index.php?' . http_build_query(['action' => $action] + $params));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(AuthController::csrfToken()) . '">';
}

function showErrors(array $errors): void
{
    if ($errors) {
        echo '<div class="alert alert-error">';
        foreach ($errors as $err) {
            echo '<div>' . e($err) . '</div>';
        }
        echo '</div>';
    }
}

function dateFr(string $d): string
{
    return date('d/m/Y', strtotime($d));
}

function render(string $view, array $vars = [], string $layout = 'front'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/views/layout_' . $layout . '.php';
}

// ---------------- Protection CSRF globale pour tous les POST ----------------
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost && !AuthController::checkCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    die('Jeton de sécurité invalide. <a href="index.php">Retour</a>');
}

$action = $_GET['action'] ?? 'home';

switch ($action) {
    // ================= Authentification =================
    case 'home':
        if (!AuthController::isAuthenticated()) {
            redirect('login');
        }
        redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'accueil');

    case 'login':
        if (AuthController::isAuthenticated()) {
            redirect('home');
        }
        $errors = [];
        if ($isPost) {
            $errors = $auth->login($_POST);
            if (!$errors) {
                redirect('home');
            }
        }
        render('auth/login', ['title' => 'Connexion', 'errors' => $errors]);
        break;

    case 'logout':
        if ($isPost) {
            $auth->logout();
        }
        redirect('login');

    // ================= FRONT OFFICE (rôle user) =================
    case 'accueil':
        AuthController::requireRole('user');
        render('front/accueil', [
            'title' => 'Accueil',
            'libres' => $creneaux->listAvailable(),
            'prochains' => array_filter(
                $rdvs->listByPatient(AuthController::userId()),
                fn($r) => $r['statut'] === 'actif' && $r['date'] . ' ' . $r['heure'] > date('Y-m-d H:i:s')
            ),
        ]);
        break;

    case 'mes_rdv':
        AuthController::requireRole('user');
        render('front/mes_rdv', ['title' => 'Mes rendez-vous', 'liste' => $rdvs->listByPatient(AuthController::userId())]);
        break;

    case 'rdv_new':
        AuthController::requireRole('user');
        $errors = [];
        $old = ['id_horaire' => (int) ($_GET['creneau'] ?? 0), 'motif' => ''];
        if ($isPost) {
            $old = ['id_horaire' => (int) ($_POST['id_horaire'] ?? 0), 'motif' => $_POST['motif'] ?? ''];
            $errors = $rdvs->book($_POST, $_FILES, AuthController::userId());
            if (!$errors) {
                flash('success', 'Votre rendez-vous est confirmé.');
                redirect('mes_rdv');
            }
        }
        $creneau = $creneaux->find($old['id_horaire']);
        if (!$creneau || (!$isPost && !$creneau->isDisponible())) {
            flash('error', "Ce créneau n'est plus disponible.");
            redirect('accueil');
        }
        render('front/rdv_form', [
            'title' => 'Prendre rendez-vous', 'mode' => 'new', 'creneau' => $creneau,
            'old' => $old, 'errors' => $errors, 'rdv' => null,
        ]);
        break;

    case 'rdv_edit':
        AuthController::requireRole('user');
        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $rdvs->findJoined($id);
        if (!$rdv || (int) $rdv['id_patient'] !== AuthController::userId() || $rdv['statut'] !== 'actif') {
            flash('error', 'Rendez-vous introuvable ou non modifiable.');
            redirect('mes_rdv');
        }
        $errors = [];
        $old = ['id_horaire' => (int) $rdv['id_horaire'], 'motif' => $rdv['motif']];
        if ($isPost) {
            $old['motif'] = $_POST['motif'] ?? '';
            $errors = $rdvs->update($id, $_POST, $_FILES, false, AuthController::userId());
            if (!$errors) {
                flash('success', 'Rendez-vous modifié.');
                redirect('mes_rdv');
            }
        }
        render('front/rdv_form', [
            'title' => 'Modifier mon rendez-vous', 'mode' => 'edit',
            'creneau' => $creneaux->find((int) $rdv['id_horaire']), 'old' => $old, 'errors' => $errors, 'rdv' => $rdv,
        ]);
        break;

    case 'rdv_cancel':
        AuthController::requireRole('user');
        if ($isPost) {
            $errors = $rdvs->cancel((int) ($_POST['id'] ?? 0), AuthController::userId());
            $errors ? flash('error', $errors[0]) : flash('success', 'Rendez-vous annulé.');
        }
        redirect('mes_rdv');

    // ================= BACK OFFICE (rôle admin) =================
    case 'admin':
        AuthController::requireRole('admin');
        render('back/dashboard', [
            'title' => 'Tableau de bord', 'active' => 'admin',
            'stats' => $creneaux->stats(), 'recents' => $rdvs->listRecent(5),
        ], 'back');
        break;

    case 'admin_creneaux':
        AuthController::requireRole('admin');
        $service = (int) ($_GET['service'] ?? 0);
        render('back/creneaux', [
            'title' => 'Créneaux', 'active' => 'admin_creneaux',
            'liste' => $creneaux->listWithStats($service ?: null), 'service' => $service,
        ], 'back');
        break;

    case 'admin_creneau_new':
    case 'admin_creneau_edit':
        AuthController::requireRole('admin');
        $editing = $action === 'admin_creneau_edit';
        $id = (int) ($_GET['id'] ?? 0);
        $creneau = $editing ? $creneaux->find($id) : null;
        if ($editing && !$creneau) {
            flash('error', 'Créneau introuvable.');
            redirect('admin_creneaux');
        }
        $errors = [];
        $old = $creneau ? [
            'id_service' => $creneau->getIdService(), 'date' => $creneau->getDate(), 'heure' => $creneau->getHeure(),
            'recurrence' => $creneau->getRecurrence(), 'disponibilite' => $creneau->isDisponible() ? '1' : '0',
        ] : ['id_service' => 0, 'date' => '', 'heure' => '', 'recurrence' => 'aucune', 'disponibilite' => '1'];
        if ($isPost) {
            $old = [
                'id_service' => (int) ($_POST['id_service'] ?? 0), 'date' => $_POST['date'] ?? '', 'heure' => $_POST['heure'] ?? '',
                'recurrence' => $_POST['recurrence'] ?? 'aucune', 'disponibilite' => $_POST['disponibilite'] ?? '0',
            ];
            $errors = $editing ? $creneaux->update($id, $_POST) : $creneaux->create($_POST);
            if (!$errors) {
                flash('success', $editing ? 'Créneau modifié.' : 'Créneau ajouté.');
                redirect('admin_creneaux');
            }
        }
        render('back/creneau_form', [
            'title' => $editing ? 'Modifier un créneau' : 'Ajouter un créneau', 'active' => 'admin_creneaux',
            'editing' => $editing, 'id' => $id, 'old' => $old, 'errors' => $errors,
        ], 'back');
        break;

    case 'admin_creneau_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $creneaux->delete((int) ($_POST['id'] ?? 0));
            $errors ? flash('error', $errors[0]) : flash('success', 'Créneau supprimé.');
        }
        redirect('admin_creneaux');

    case 'admin_rdv':
        AuthController::requireRole('admin');
        $filters = [
            'q' => trim($_GET['q'] ?? ''), 'statut' => $_GET['statut'] ?? '', 'service' => (int) ($_GET['service'] ?? 0),
        ];
        render('back/rdv_list', [
            'title' => 'Rendez-vous', 'active' => 'admin_rdv',
            'liste' => $rdvs->listJoined($filters), 'filters' => $filters,
        ], 'back');
        break;

    case 'admin_rdv_new':
        AuthController::requireRole('admin');
        $errors = [];
        $old = ['id_patient' => 0, 'id_horaire' => (int) ($_GET['creneau'] ?? 0), 'motif' => ''];
        if ($isPost) {
            $old = [
                'id_patient' => (int) ($_POST['id_patient'] ?? 0),
                'id_horaire' => (int) ($_POST['id_horaire'] ?? 0), 'motif' => $_POST['motif'] ?? '',
            ];
            $errors = $rdvs->book($_POST, $_FILES, $old['id_patient']);
            if (!$errors) {
                flash('success', 'Rendez-vous créé.');
                redirect('admin_rdv');
            }
        }
        render('back/rdv_form', [
            'title' => 'Ajouter un rendez-vous', 'active' => 'admin_rdv', 'mode' => 'new', 'old' => $old,
            'errors' => $errors, 'rdv' => null, 'patients' => $auth->listPatients(), 'libres' => $creneaux->listAvailable(),
        ], 'back');
        break;

    case 'admin_rdv_edit':
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $rdvs->findJoined($id);
        if (!$rdv) {
            flash('error', 'Rendez-vous introuvable.');
            redirect('admin_rdv');
        }
        $errors = [];
        $old = ['motif' => $rdv['motif'], 'statut' => $rdv['statut']];
        if ($isPost) {
            $old = ['motif' => $_POST['motif'] ?? '', 'statut' => $_POST['statut'] ?? $rdv['statut']];
            $errors = $rdvs->update($id, $_POST, $_FILES, true, AuthController::userId());
            if (!$errors) {
                flash('success', 'Rendez-vous modifié.');
                redirect('admin_rdv');
            }
        }
        render('back/rdv_form', [
            'title' => 'Modifier un rendez-vous', 'active' => 'admin_rdv', 'mode' => 'edit', 'old' => $old,
            'errors' => $errors, 'rdv' => $rdv, 'patients' => [], 'libres' => [],
        ], 'back');
        break;

    case 'admin_rdv_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $rdvs->delete((int) ($_POST['id'] ?? 0));
            $errors ? flash('error', $errors[0]) : flash('success', 'Rendez-vous supprimé.');
        }
        redirect('admin_rdv');

    default:
        http_response_code(404);
        echo '404 - Page introuvable';
}
