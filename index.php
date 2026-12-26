<?php
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config/demo.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/PdfDownload.php';
require_once __DIR__ . '/models/FicheMedicale.php';
require_once __DIR__ . '/models/Ordonnance.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FicheMedicaleController.php';
require_once __DIR__ . '/controllers/OrdonnanceController.php';
require_once __DIR__ . '/controllers/DashboardController.php';

if (!demo_sessions_enabled() && isset($_SESSION['demo_role'])) {
    unset($_SESSION['demo_role'], $_SESSION['demo_user_id']);
}

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($page === 'home' && $method === 'GET') {
        render('FrontOffice/home', [], 'front');
        exit;
    }

    $auth = new AuthController();
    if ($page === 'demo-login' && $method === 'POST') {
        $auth->login();
    }
    if ($page === 'logout' && $method === 'POST') {
        $auth->logout();
    }

    $patientPages = ['my-record', 'my-record-detail', 'my-prescriptions', 'my-prescription-detail', 'download-prescription'];
    $doctorPages = [
        'statistics', 'records', 'record-detail', 'record-create', 'record-edit',
        'record-save', 'record-update', 'record-delete', 'prescriptions', 'prescription-detail',
        'prescription-create', 'prescription-edit', 'prescription-save', 'prescription-update',
        'prescription-delete', 'generate-summary', 'validate-summary', 'ask-gemini', 'clear-gemini-chat',
        'download-record', 'download-doctor-prescription',
    ];
    if ($page === 'medicine-search') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($method !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            echo json_encode(['error' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!demo_sessions_enabled() || ($_SESSION['demo_role'] ?? null) !== 'doctor') {
            http_response_code(403);
            echo json_encode(['error' => 'La recherche est réservée au médecin connecté.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $prescriptionController = new OrdonnanceController();
        $prescriptionController->searchMedicines();
    }

    if (in_array($page, $patientPages, true)) {
        require_role('patient');
    } elseif ($page === 'dashboard') {
        require_any_role(['admin', 'doctor']);
    } elseif (in_array($page, $doctorPages, true)) {
        require_role('doctor');
    }

    $medicalController = new FicheMedicaleController();
    $prescriptionController = new OrdonnanceController();
    $dashboardController = new DashboardController($medicalController, $prescriptionController);

    if ($page === 'dashboard' && ($_SESSION['demo_role'] ?? null) === 'admin') {
        $dashboardController->show();
        exit;
    }

    switch ($page) {
        case 'my-record':
            $medicalController->myRecord();
            break;
        case 'my-record-detail':
            require_role('patient');
            $ownRecord = $medicalController->getFicheMedicaleByUserId((int) $_SESSION['demo_user_id']);
            if (!$ownRecord) {
                http_response_code(404);
                render('shared/not_found', ['message' => 'Aucune fiche medicale associee a ce compte.'], 'front');
            } else {
                $medicalController->show((int) $ownRecord['id_fiche'], true);
            }
            break;
        case 'my-prescriptions':
            $prescriptionController->myOrdonnances();
            break;
        case 'my-prescription-detail':
            $prescriptionController->show((int) ($_GET['id'] ?? 0), true);
            break;
        case 'download-prescription':
            $prescriptionController->download((int) ($_GET['id'] ?? 0));
            break;
        case 'dashboard':
            $dashboardController->show();
            break;
        case 'statistics':
            $dashboardController->statistics();
            break;
        case 'records':
            $medicalController->index();
            break;
        case 'record-detail':
            $medicalController->show((int) ($_GET['id'] ?? 0));
            break;
        case 'generate-summary':
            if ($method !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
                exit('Méthode non autorisée.');
            }
            $medicalController->generateSummary();
            break;
        case 'validate-summary':
            if ($method !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
                exit('Méthode non autorisée.');
            }
            $medicalController->validateSummary();
            break;
        case 'ask-gemini':
            if ($method !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
                exit('Méthode non autorisée.');
            }
            $medicalController->askGemini();
            break;
        case 'clear-gemini-chat':
            if ($method !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
                exit('Méthode non autorisée.');
            }
            $medicalController->clearGeminiChat();
            break;
        case 'download-record':
            if ($method !== 'GET') {
                http_response_code(405);
                header('Allow: GET');
                exit('Méthode non autorisée.');
            }
            $medicalController->downloadPdf((int) ($_GET['id'] ?? 0));
            break;
        case 'download-doctor-prescription':
            if ($method !== 'GET') {
                http_response_code(405);
                header('Allow: GET');
                exit('Méthode non autorisée.');
            }
            $prescriptionController->downloadForDoctor((int) ($_GET['id'] ?? 0));
            break;
        case 'record-create':
            $medicalController->form();
            break;
        case 'record-edit':
            $medicalController->form((int) ($_GET['id'] ?? 0));
            break;
        case 'record-save':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $medicalController->save();
            break;
        case 'record-update':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $medicalController->save((int) ($_GET['id'] ?? 0));
            break;
        case 'record-delete':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $medicalController->delete();
            break;
        case 'prescriptions':
            $prescriptionController->index();
            break;
        case 'prescription-detail':
            $prescriptionController->show((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-create':
            $prescriptionController->form();
            break;
        case 'prescription-edit':
            $prescriptionController->form((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-save':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $prescriptionController->save();
            break;
        case 'prescription-update':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $prescriptionController->save((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-delete':
            if ($method !== 'POST') {
                http_response_code(405);
                exit('Methode non autorisee.');
            }
            $prescriptionController->delete();
            break;
        default:
            http_response_code(404);
            render('shared/not_found', ['message' => 'Page introuvable.'], 'front');
    }
} catch (PDOException $exception) {
    error_log('Repit Sante medical database error: ' . $exception->getMessage());
    http_response_code(503);
    render('shared/database_error', [], 'front');
} catch (Throwable $exception) {
    error_log('Repit Sante medical application error: ' . $exception->getMessage());
    http_response_code(500);
    render('shared/application_error', [], 'front');
}
