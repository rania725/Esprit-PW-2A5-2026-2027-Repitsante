<?php
require_once __DIR__ . '/../../includes/auth.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');
require_once __DIR__ . '/../../controllers/ActivityController.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $activityC = new ActivityController();
    $activityC->deleteActivity((int)$_GET['id']);
}

header('Location: activites-liste.php');
exit;
?>
