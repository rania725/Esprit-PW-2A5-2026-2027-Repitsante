<?php
declare(strict_types=1);

/**
 * index.php — routeur (point d'entrée unique).
 * Il ne contient aucune logique métier : il lit ?action=... et appelle la bonne méthode du bon contrôleur.
 */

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
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/services.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/HomeController.php';
require_once __DIR__ . '/Controller/CreneauController.php';
require_once __DIR__ . '/Controller/RendezVousController.php';
require_once __DIR__ . '/Controller/MedecinController.php';
require_once __DIR__ . '/Controller/CalendrierController.php';
require_once __DIR__ . '/Controller/ChatbotController.php';

// 5. Protection CSRF pour tous les POST
if (isPost() && !AuthController::checkCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    die('Jeton de sécurité invalide. <a href="index.php">Retour</a>');
}

$auth = new AuthController();
$home = new HomeController();
$creneaux = new CreneauController();
$rdvs = new RendezVousController();
$medecins = new MedecinController();
$calendrier = new CalendrierController();
$chatbot = new ChatbotController();

// 6. Routage
switch ($_GET['action'] ?? 'home') {
    // Authentification
    case 'home':   $auth->home(); break;
    case 'login':  $auth->loginPage(); break;
    case 'logout': $auth->logoutPage(); break;

    // Front Office (patient)
    case 'accueil':    $home->accueil(); break;
    case 'mes_rdv':    $rdvs->frontList(); break;
    case 'rdv_new':    $rdvs->frontNew(); break;
    case 'rdv_edit':   $rdvs->frontEdit(); break;
    case 'rdv_cancel': $rdvs->frontCancel(); break;

    // Fonctionnalités avancées (patient et admin connectés)
    case 'calendrier': $calendrier->index(); break;
    case 'chatbot':    $chatbot->handle(); break;

    // Back Office (admin)
    case 'admin':                $home->dashboard(); break;
    case 'admin_creneaux':       $creneaux->adminIndex(); break;
    case 'admin_creneau_new':    $creneaux->adminForm(false); break;
    case 'admin_creneau_edit':   $creneaux->adminForm(true); break;
    case 'admin_creneau_delete': $creneaux->adminDelete(); break;
    case 'admin_medecins':       $medecins->adminIndex(); break;
    case 'admin_medecin_new':    $medecins->adminForm(false); break;
    case 'admin_medecin_edit':   $medecins->adminForm(true); break;
    case 'admin_medecin_delete': $medecins->adminDelete(); break;
    case 'admin_rdv':            $rdvs->adminIndex(); break;
    case 'admin_rdv_new':        $rdvs->adminNew(); break;
    case 'admin_rdv_edit':       $rdvs->adminEdit(); break;
    case 'admin_rdv_delete':     $rdvs->adminDelete(); break;

    default:
        http_response_code(404);
        echo '404 - Page introuvable';
}
