<?php
declare(strict_types=1);

if (getenv('REPIT_DB_NAME') === false || getenv('REPIT_DB_NAME') === '') {
    putenv('REPIT_DB_NAME=repit_sante_final');
}

require_once __DIR__ . '/config/private.php';
require_once __DIR__ . '/config/http.php';
require_once __DIR__ . '/config/mailer.php';
require_once __DIR__ . '/config/sms.php';
startSession();

header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Models/UserModel.php';
require_once __DIR__ . '/Models/MessagingModel.php';
require_once __DIR__ . '/Models/PasswordResetModel.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/DashboardController.php';
require_once __DIR__ . '/Controller/MessagingController.php';
require_once __DIR__ . '/Controller/PasswordResetController.php';

require_once __DIR__ . '/Modules/Appointments/repitsante/config/services.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Models/CreneauModel.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Models/MedecinModel.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Models/RendezVousModel.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/CreneauController.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/MedecinController.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/RendezVousController.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/HomeController.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/CalendrierController.php';
require_once __DIR__ . '/Modules/Appointments/repitsante/Controller/ChatbotController.php';

require_once __DIR__ . '/Modules/Medical/models/FicheMedicale.php';
require_once __DIR__ . '/Modules/Medical/models/Ordonnance.php';
require_once __DIR__ . '/Modules/Medical/models/MedicalRecord.php';
require_once __DIR__ . '/Modules/Medical/config/PdfDownload.php';
require_once __DIR__ . '/Modules/Medical/controllers/FicheMedicaleController.php';
require_once __DIR__ . '/Modules/Medical/controllers/OrdonnanceController.php';

if (isPost()) {
    requireCsrf();
}

$action = requestText($_GET, 'action');
if ($action === '') {
    $action = 'home';
}
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$auth = new AuthController();
$dashboard = new DashboardController();
$messaging = new MessagingController($auth);
$passwordReset = new PasswordResetController();
$medicalRecords = new FicheMedicaleController();
$prescriptions = new OrdonnanceController();

try {
    switch ($action) {
        case 'home':
            $auth->home();
            break;
        case 'register':
            $auth->register($method);
            break;
        case 'login':
            $auth->login($method);
            break;
        case 'logout':
            requireMethod('POST');
            $auth->logout();
            break;
        case 'dashboard':
            $auth->dashboard($method);
            break;
        case 'profile-edit':
            $auth->editProfile($method);
            break;
        case 'password-change':
            $auth->changePassword($method);
            break;
        case 'profile-photo':
            requireMethod('GET');
            $auth->profilePhoto();
            break;
        case 'admin':
        case 'admin_dashboard':
            $dashboard->show(AuthController::requireRole('admin'));
            break;
        case 'admin-profile':
            $auth->adminProfile();
            break;
        case 'admin-settings':
            $auth->adminSettings();
            break;
        case 'users':
            $auth->users();
            break;
        case 'blocked-users':
            $auth->users(true);
            break;
        case 'user-details':
            $auth->userDetails();
            break;
        case 'user-create':
            $auth->saveUser($method, false);
            break;
        case 'user-edit':
            $auth->saveUser($method, true);
            break;
        case 'user-delete':
            $auth->deleteUser($method);
            break;
        case 'user-block':
            requireMethod('POST');
            $auth->setUserBlocked(true);
            break;
        case 'user-unblock':
            requireMethod('POST');
            $auth->setUserBlocked(false);
            break;
        case 'statistics':
            $dashboard->statistics(AuthController::requireRole('admin'));
            break;
        case 'medical':
            require_role('doctor');
            render('BackOffice/dashboard', [
                'recordTotal' => $medicalRecords->statistics()['total'],
                'prescriptionTotal' => $prescriptions->countAll(),
            ], 'back');
            break;
        case 'admin-medical':
            $dashboard->medical(AuthController::requireRole('admin'), requestText($_GET, 'q'));
            break;
        case 'articles-view':
        case 'article-view':
        case 'dons-view':
        case 'demande-don-view':
        case 'commentaire-edit-view':
        case 'compte-don-view':
        case 'admin-articles-view':
        case 'admin-article-form-view':
        case 'admin-commentaires-view':
        case 'admin-dons-view':
        case 'admin-comptes-view':
            $account = $auth->requireAuth();
            $isHtmlAdmin = str_starts_with($action, 'admin-');
            if ($isHtmlAdmin && $account->getRole() !== 'admin') {
                errorPage(403, 'Accès réservé à l’administrateur.');
                break;
            }
            $mapHtml = [
                'articles-view' => ['index.html', 'Articles & Conseils', 'articles-view', ''],
                'article-view' => ['article.html', 'Article', 'articles-view', ''],
                'dons-view' => ['dons.html', 'Dons de sang', 'dons-view', ''],
                'demande-don-view' => ['demande-don.html', 'Nouvelle demande de don', 'dons-view', ''],
                'commentaire-edit-view' => ['commentaire-edit.html', 'Modifier un commentaire', 'articles-view', ''],
                'compte-don-view' => ['compte.html', 'Mes demandes de don', 'compte-don-view', ''],
                'admin-articles-view' => ['admin/index.html', 'Articles', 'admin-articles-view', 'admin/'],
                'admin-article-form-view' => ['admin/article-form.html', 'Éditer un article', 'admin-articles-view', 'admin/'],
                'admin-commentaires-view' => ['admin/commentaires.html', 'Commentaires', 'admin-commentaires-view', 'admin/'],
                'admin-dons-view' => ['admin/dons.html', 'Demandes de don de sang', 'admin-dons-view', 'admin/'],
                'admin-comptes-view' => ['admin/comptes.html', 'Comptes & Notifications', 'admin-comptes-view', 'admin/'],
            ];
            [$htmlRel, $pageTitle, $activeKey, $relSub] = $mapHtml[$action];
            $rawHtml = (string) file_get_contents(__DIR__ . '/' . $htmlRel);
            $mainHtml = preg_match('/<main[^>]*>(.*)<\/main>/is', $rawHtml, $mm) ? $mm[1] : $rawHtml;
            $headScripts = [];
            if (preg_match_all('/<script[^>]*src="([^"]+)"[^>]*><\/script>/i', $rawHtml, $sm)) {
                foreach ($sm[1] as $src) {
                    $resolved = $relSub !== '' ? str_replace('../', '', $src) : $src;
                    $headScripts[] = $resolved;
                }
            }
            $inlineScripts = [];
            if (preg_match_all('/<script(?![^>]*src=)[^>]*>(.*?)<\/script>/is', $rawHtml, $ism)) {
                $inlineScripts = $ism[1];
            }
            $apiPath = 'api.php';
            // Rewrite links so navigation stays inside the permanent logged-in sidebar
            if ($isHtmlAdmin) {
                $mainHtml = str_replace(
                    ['href="dons.html"', 'href="commentaires.html"', 'href="index.html"', 'href="article-form.html?', 'href="article-form.html"', 'href="comptes.html"', 'src="../uploads/', 'href="../index.php'],
                    ['href="index.php?action=admin-dons-view"', 'href="index.php?action=admin-commentaires-view"', 'href="index.php?action=admin-articles-view"', 'href="index.php?action=admin-article-form-view&', 'href="index.php?action=admin-article-form-view"', 'href="index.php?action=admin-comptes-view"', 'src="uploads/', 'href="index.php'],
                    $mainHtml
                );
            } else {
                $mainHtml = str_replace(
                    ['href="article.html?', 'href="demande-don.html"', 'href="commentaire-edit.html?', 'href="dons.html"', 'href="index.html#articles"', 'href="index.html"', 'href="compte.html"'],
                    ['href="index.php?action=article-view&', 'href="index.php?action=demande-don-view"', 'href="index.php?action=commentaire-edit-view&', 'href="index.php?action=dons-view"', 'href="index.php?action=articles-view#articles"', 'href="index.php?action=articles-view"', 'href="index.php?action=compte-don-view"'],
                    $mainHtml
                );
            }
            $section = $activeKey;
            $title = $pageTitle;
            $message = null;
            $moduleAssets = '';
            $icon = static function (string $name): void { require __DIR__ . '/Views/layouts/icon.php'; };
            ob_start();
            echo '<link rel="stylesheet" href="assets/css/style.css">';
            echo '<div class="' . ($isHtmlAdmin ? 'espace-back' : 'espace-front') . ' rs-embedded-html" data-api="' . e($apiPath) . '">';
            echo $mainHtml;
            echo '</div>';
            foreach ($headScripts as $sc) {
                echo '<script src="' . e($sc) . '" defer></script>';
            }
            foreach ($inlineScripts as $isc) {
                echo '<script>' . $isc . '</script>';
            }
            echo '<script>document.body.dataset.api = "api.php";</script>';
            $content = ob_get_clean();
            require __DIR__ . '/Views/layouts/admin.php';
            break;
        case 'service-space':
            $account = $auth->requireAuth();
            if (!in_array($account->getRole(), ['responsable_service', 'admin'], true)) {
                errorPage(403, 'Accès réservé au responsable de service ou à l’administrateur.');
                break;
            }
            header('Location: Modules/ActivitiesComplaints/views/BackOffice/reclamations.php');
            exit;
        case 'admin-events':
            AuthController::requireRole('admin');
            header('Location: Modules/SponsorsEvents/index.php?page=admin_dashboard');
            exit;
        case 'public-events':
            header('Location: Modules/SponsorsEvents/index.php?page=public_events');
            exit;
        case 'public-sponsors':
            header('Location: Modules/SponsorsEvents/index.php?page=public_sponsors');
            exit;
        case 'articles-page':
            header('Location: index.html');
            exit;
        case 'dons-page':
            header('Location: dons.html');
            exit;
        case 'activites-page':
            header('Location: Modules/ActivitiesComplaints/views/FrontOffice/messages.php');
            exit;
        case 'reclamations-page':
            header('Location: Modules/ActivitiesComplaints/views/FrontOffice/reclamation-form.php');
            exit;
        case 'medical-statistics':
            require_role('doctor');
            render('BackOffice/statistics', [
                'recordStats' => $medicalRecords->statistics(),
                'prescriptionTotal' => $prescriptions->countAll(),
                'monthly' => $prescriptions->statisticsByMonth(),
            ], 'back');
            break;

        case 'messages':
            $messaging->inbox();
            break;
        case 'message-new':
            $messaging->newMessage($method);
            break;
        case 'conversation':
            $messaging->conversation();
            break;
        case 'message-send':
            requireMethod('POST');
            $messaging->sendMessage();
            break;
        case 'password-forgot':
            $passwordReset->requestCode($method);
            break;
        case 'password-code':
            $passwordReset->verifyCode($method);
            break;
        case 'password-new':
            $passwordReset->setNewPassword($method);
            break;

        case 'accueil':
            (new HomeController())->accueil();
            break;
        case 'mes_rdv':
            (new RendezVousController())->frontList();
            break;
        case 'rdv_new':
            (new RendezVousController())->frontNew();
            break;
        case 'rdv_edit':
            (new RendezVousController())->frontEdit();
            break;
        case 'rdv_cancel':
            requireMethod('POST');
            (new RendezVousController())->frontCancel();
            break;
        case 'rdv_attachment':
            requireMethod('GET');
            (new RendezVousController())->downloadAttachment();
            break;
        case 'calendrier':
            (new CalendrierController())->index();
            break;
        case 'chatbot':
            requireMethod('POST');
            (new ChatbotController())->handle();
            break;
        case 'admin_planning':
            (new HomeController())->dashboard();
            break;
        case 'admin_creneaux':
            (new CreneauController())->adminIndex();
            break;
        case 'admin_creneau_new':
            (new CreneauController())->adminForm(false);
            break;
        case 'admin_creneau_edit':
            (new CreneauController())->adminForm(true);
            break;
        case 'admin_creneau_delete':
            requireMethod('POST');
            (new CreneauController())->adminDelete();
            break;
        case 'admin_medecins':
            (new MedecinController())->adminIndex();
            break;
        case 'admin_medecin_new':
            (new MedecinController())->adminForm(false);
            break;
        case 'admin_medecin_edit':
            (new MedecinController())->adminForm(true);
            break;
        case 'admin_medecin_delete':
            requireMethod('POST');
            (new MedecinController())->adminDelete();
            break;
        case 'admin_rdv':
            (new RendezVousController())->adminIndex();
            break;
        case 'admin_rdv_new':
            (new RendezVousController())->adminNew();
            break;
        case 'admin_rdv_edit':
            (new RendezVousController())->adminEdit();
            break;
        case 'admin_rdv_delete':
            requireMethod('POST');
            (new RendezVousController())->adminDelete();
            break;

        case 'my-record':
            $medicalRecords->myRecord();
            break;
        case 'my-record-detail':
            require_role('patient');
            $record = $medicalRecords->getFicheMedicaleByUserId(AuthController::userId());
            if (!$record) {
                http_response_code(404);
                render('shared/not_found', ['message' => 'Aucune fiche médicale n’est associée à ce compte.']);
                break;
            }
            $medicalRecords->show((int) $record['id_fiche'], true);
            break;
        case 'download-my-record':
            requireMethod('GET');
            $medicalRecords->downloadMyRecordPdf((int) ($_GET['id'] ?? 0));
            break;
        case 'my-prescriptions':
            $prescriptions->myOrdonnances();
            break;
        case 'my-prescription-detail':
            $prescriptions->show((int) ($_GET['id'] ?? 0), true);
            break;
        case 'download-prescription':
            requireMethod('GET');
            $prescriptions->download((int) ($_GET['id'] ?? 0));
            break;
        case 'records':
            $medicalRecords->index();
            break;
        case 'record-detail':
            $medicalRecords->show((int) ($_GET['id'] ?? 0));
            break;
        case 'record-create':
            $medicalRecords->form();
            break;
        case 'record-edit':
            $medicalRecords->form((int) ($_GET['id'] ?? 0));
            break;
        case 'record-save':
            requireMethod('POST');
            $medicalRecords->save();
            break;
        case 'record-update':
            requireMethod('POST');
            $medicalRecords->save((int) ($_GET['id'] ?? 0));
            break;
        case 'record-delete':
            requireMethod('POST');
            $medicalRecords->delete();
            break;
        case 'download-record':
            requireMethod('GET');
            $medicalRecords->downloadPdf((int) ($_GET['id'] ?? 0));
            break;
        case 'prescriptions':
            $prescriptions->index();
            break;
        case 'prescription-detail':
            $prescriptions->show((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-create':
            $prescriptions->form();
            break;
        case 'prescription-edit':
            $prescriptions->form((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-save':
            requireMethod('POST');
            $prescriptions->save();
            break;
        case 'prescription-update':
            requireMethod('POST');
            $prescriptions->save((int) ($_GET['id'] ?? 0));
            break;
        case 'prescription-delete':
            requireMethod('POST');
            $prescriptions->delete();
            break;
        case 'download-doctor-prescription':
            requireMethod('GET');
            $prescriptions->downloadForDoctor((int) ($_GET['id'] ?? 0));
            break;
        case 'medicine-search':
            requireMethod('GET');
            require_role('doctor');
            header('Cache-Control: no-store');
            $prescriptions->searchMedicines();
            break;
        case 'generate-summary':
            requireMethod('POST');
            $medicalRecords->generateSummary();
            break;
        case 'validate-summary':
            requireMethod('POST');
            $medicalRecords->validateSummary();
            break;
        case 'ask-gemini':
            requireMethod('POST');
            $medicalRecords->askGemini();
            break;
        case 'clear-gemini-chat':
            requireMethod('POST');
            $medicalRecords->clearGeminiChat();
            break;
        default:
            errorPage(404, 'La page demandée est introuvable.');
    }
} catch (PDOException $exception) {
    error_log('Integration v1 database error: ' . $exception->getMessage());
    errorPage(503, 'La base de données est temporairement indisponible.');
}
