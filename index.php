<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Evenement.php';
require_once __DIR__ . '/models/Sponsor.php';
require_once __DIR__ . '/controllers/EvenementController.php';
require_once __DIR__ . '/controllers/SponsorController.php';

$pdo = Database::connect();
$eventController = new EvenementController($pdo);
$sponsorController = new SponsorController($pdo);
$page = isset($_GET['page']) ? (string) $_GET['page'] : 'home';

switch ($page) {
    case 'home':
        $eventController->home();
        break;
    case 'admin_dashboard':
        $eventController->dashboard();
        break;
    case 'public_events':
        $eventController->publicIndex();
        break;
    case 'public_sponsors':
        $sponsorController->index(true);
        break;
    case 'public_event_show':
        $eventController->publicShow();
        break;
    case 'events':
        $eventController->index();
        break;
    case 'event_show':
        $eventController->show();
        break;
    case 'event_create':
        $eventController->form();
        break;
    case 'event_edit':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            http_response_code(400);
            exit('Identifiant invalide.');
        }
        $eventController->form($id);
        break;
    case 'event_delete':
        $eventController->delete();
        break;
    case 'event_unlink_sponsor':
        $eventController->unlinkSponsor();
        break;
    case 'sponsors':
        $sponsorController->index();
        break;
    case 'sponsor_show':
        $sponsorController->show();
        break;
    case 'sponsor_create':
        $sponsorController->form();
        break;
    case 'sponsor_edit':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            http_response_code(400);
            exit('Identifiant invalide.');
        }
        $sponsorController->form($id);
        break;
    case 'sponsor_delete':
        $sponsorController->delete();
        break;
    default:
        http_response_code(404);
        echo 'Page introuvable.';
}