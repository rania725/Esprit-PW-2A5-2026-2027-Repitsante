<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$u = rsUtilisateur();
if ($u && in_array($u['role'], ['administrateur', 'responsable_service'], true)) {
    header('Location: views/BackOffice/reclamations.php');
    exit;
}
header('Location: views/FrontOffice/messages.php');
exit;
