<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$utilisateur = rsUtilisateur();
if (!$utilisateur) {
    http_response_code(401);
    exit;
}

$role = (string)($utilisateur['role'] ?? '');
if (!in_array($role, ['patient', 'medecin', 'responsable_service', 'administrateur'], true)) {
    http_response_code(403);
    exit;
}

try {
    $courant = (new UtilisateurController())->getParId((int)($utilisateur['id'] ?? 0));
} catch (Throwable $e) {
    http_response_code(503);
    exit;
}
if (!$courant || $courant['statut_compte'] !== 'actif') {
    http_response_code(403);
    exit;
}
$isStaffStream = in_array($role, ['responsable_service', 'administrateur'], true);

session_write_close();
set_time_limit(0);
ignore_user_abort(false);
while (ob_get_level() > 0) ob_end_clean();

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-transform');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
echo "retry: 3000\n: stream prêt\n\n";
@ob_flush();
flush();

$connexion = config::getConnexion();
$patientId = (int)$courant['id'];
$prefixe = !$isStaffStream ? 'p-' : 'r-';
$dernierEntete = (string)($_SERVER['HTTP_LAST_EVENT_ID'] ?? '');
$curseur = null;
if (preg_match('/^' . preg_quote($prefixe, '/') . '(\d+)$/', $dernierEntete, $match)) {
    $curseur = (int)$match[1];
}
if ($curseur === null) {
    if (!$isStaffStream) {
        $requete = $connexion->prepare(
            "SELECT COALESCE(MAX(p.id), 0) FROM reponse p
             INNER JOIN reclamation r ON r.id = p.id_reclamation
             WHERE r.patient_id = :patient_id AND p.role_auteur = 'service'"
        );
        $requete->execute(['patient_id' => $patientId]);
    } else {
        $requete = $connexion->query('SELECT COALESCE(MAX(id), 0) FROM reclamation');
    }
    $curseur = (int)$requete->fetchColumn();
}

$fin = microtime(true) + 25;
$prochainCheckpoint = microtime(true) + 5;
while (!connection_aborted() && microtime(true) < $fin) {
    try {
        if (!$isStaffStream) {
            $requete = $connexion->prepare(
                "SELECT p.id, p.id_reclamation, r.objet
                 FROM reponse p
                 INNER JOIN reclamation r ON r.id = p.id_reclamation
                 WHERE r.patient_id = :patient_id AND p.role_auteur = 'service' AND p.id > :curseur
                 ORDER BY p.id ASC LIMIT 25"
            );
            $requete->execute(['patient_id' => $patientId, 'curseur' => $curseur]);
        } else {
            $requete = $connexion->prepare(
                'SELECT id, objet FROM reclamation WHERE id > :curseur ORDER BY id ASC LIMIT 25'
            );
            $requete->execute(['curseur' => $curseur]);
        }
        $evenements = $requete->fetchAll();
    } catch (Throwable $e) {
        echo "event: stream-error\ndata: {}\n\n";
        @ob_flush();
        flush();
        break;
    }

    foreach ($evenements as $evenement) {
        $id = (int)$evenement['id'];
        $reclamationId = $role === 'patient' ? (int)$evenement['id_reclamation'] : $id;
        $notification = !$isStaffStream
            ? [
                'title' => 'Nouvelle réponse de Répit Santé',
                'message' => (string)$evenement['objet'],
                'url' => '../FrontOffice/conversation.php?id=' . $reclamationId,
            ]
            : [
                'title' => 'Nouvelle réclamation reçue',
                'message' => (string)$evenement['objet'],
                'url' => '../BackOffice/reclamation-detail.php?id=' . $reclamationId,
            ];
        $notification['type'] = $role === 'patient' ? 'nouvelle_reponse' : 'nouvelle_reclamation';
        $json = json_encode($notification, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo 'id: ' . $prefixe . $id . "\n";
        echo "event: notification\n";
        echo 'data: ' . $json . "\n\n";
        $curseur = $id;
    }

    if (microtime(true) >= $prochainCheckpoint) {
        echo 'id: ' . $prefixe . $curseur . "\n";
        echo "event: checkpoint\ndata: {}\n\n";
        $prochainCheckpoint = microtime(true) + 5;
    }
    @ob_flush();
    flush();
    usleep(2000000);
}
