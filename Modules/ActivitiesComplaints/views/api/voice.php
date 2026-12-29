<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';

$utilisateur = rsExigerRole(['patient', 'responsable_service', 'administrateur'], '../FrontOffice/login.php');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($id < 1) {
    http_response_code(404);
    exit;
}

try {
    $reclamation = (new ReclamationController())->getParId($id);
} catch (Throwable $e) {
    http_response_code(503);
    exit;
}
if (!$reclamation || ($utilisateur['role'] === 'patient' && (int)$reclamation['patient_id'] !== (int)$utilisateur['id'])) {
    http_response_code(404);
    exit;
}

$nomFichier = (string)($reclamation['fichier_vocal'] ?? '');
if ($nomFichier === '' || basename($nomFichier) !== $nomFichier || !preg_match('/^[a-f0-9]{40}\.(webm|ogg|m4a|mp3|wav|aac)$/', $nomFichier)) {
    http_response_code(404);
    exit;
}
$chemin = __DIR__ . '/../../storage/voice/' . $nomFichier;
if (!is_file($chemin)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($chemin);
$typesAutorises = ['audio/webm', 'video/webm', 'audio/ogg', 'application/ogg', 'video/ogg', 'audio/mp4', 'video/mp4', 'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/aac', 'audio/x-m4a'];
if (!in_array($mime, $typesAutorises, true)) {
    http_response_code(415);
    exit;
}
$mimePourLecture = [
    'webm' => 'audio/webm', 'ogg' => 'audio/ogg', 'm4a' => 'audio/mp4',
    'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'aac' => 'audio/aac',
][pathinfo($nomFichier, PATHINFO_EXTENSION)];
header('Content-Type: ' . $mimePourLecture);
header('Content-Length: ' . (string)filesize($chemin));
header('Content-Disposition: inline; filename="reclamation-vocale.' . pathinfo($nomFichier, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($chemin);
