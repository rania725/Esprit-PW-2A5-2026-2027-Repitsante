<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';
require_once __DIR__ . '/../../controllers/ReponseController.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$reclamationController = new ReclamationController();
$reponseController = new ReponseController();
$erreur = '';
$statuts = ['nouvelle' => 'En attente', 'en_cours' => 'En cours', 'resolue' => 'Résolue'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $erreur = 'Le formulaire a expiré. Rechargez la page et réessayez.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'repondre') {
                $contenu = trim((string)($_POST['contenu'] ?? ''));
                if ($contenu === '' || strlen($contenu) > 10000) {
                    $erreur = 'La réponse doit contenir entre 1 et 10 000 caractères.';
                } else {
                    $reponseController->ajouter(new Reponse($id, 'Équipe Répit Santé', $contenu));
                    $reclamationController->changerStatut($id, 'en_cours');
                    header('Location: reclamation-detail.php?id=' . $id . '&sent=1');
                    exit;
                }
            } elseif ($action === 'statut') {
                $reclamationController->changerStatut($id, (string)($_POST['statut'] ?? ''));
                header('Location: reclamation-detail.php?id=' . $id . '&updated=1');
                exit;
            } elseif ($action === 'modifier_reponse') {
                $contenu = trim((string)($_POST['contenu'] ?? ''));
                $idReponse = (int)($_POST['id_reponse'] ?? 0);
                if ($contenu === '' || strlen($contenu) > 10000 || !$reponseController->modifierNonLue($id, $idReponse, $contenu)) {
                    $erreur = 'Cette réponse ne peut plus être modifiée : elle a peut-être déjà été lue.';
                } else {
                    header('Location: reclamation-detail.php?id=' . $id . '&updated=1');
                    exit;
                }
            } elseif ($action === 'supprimer_reponse') {
                $idReponse = (int)($_POST['id_reponse'] ?? 0);
                if (!$reponseController->supprimerNonLue($id, $idReponse)) {
                    $erreur = 'Cette réponse ne peut plus être supprimée car elle a déjà été lue.';
                } else {
                    header('Location: reclamation-detail.php?id=' . $id . '&updated=1');
                    exit;
                }
            } elseif ($action === 'supprimer_reclamation') {
                $reclamationController->supprimer($id);
                header('Location: reclamations.php?deleted=1');
                exit;
            }
        } catch (Throwable $e) {
            $erreur = 'Une erreur est survenue. Vérifiez la base de données puis réessayez.';
        }
    }
}

$erreurBase = false;
try {
    $reclamation = $id > 0 ? $reclamationController->getParId($id) : null;
    $reponses = $reclamation ? $reponseController->getPourReclamation($id) : [];
} catch (Throwable $e) {
    $reclamation = null;
    $reponses = [];
    $erreurBase = true;
}
if (!$reclamation && !$erreurBase) http_response_code(404);
if ($erreurBase) http_response_code(503);
$idModification = filter_input(INPUT_GET, 'modifier_reponse', FILTER_VALIDATE_INT) ?: 0;
if (!function_exists('e')) { function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); } }
function dateLongue(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y à H:i', $timestamp) : $date;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail de la réclamation — Répit Santé</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="service-page has-rs-bar" >
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'admin-reclamations');
?>

<div class="rs-universal-bar">
    <a class="rs-universal-brand" href="../../../../index.php?action=admin">
        <img src="../../../../Views/assets/img/logo-repit-sante.png" alt="Répit Santé">
        <span>Répit <strong>Santé</strong></span>
    </a>
    <nav class="rs-universal-links" aria-label="Administration Répit Santé">
        <a href="../../../../index.php?action=admin">Tableau de bord</a>
        <a href="../../../../admin/index.html">Articles</a>
        <a href="../../../../admin/commentaires.html">Commentaires</a>
        <a href="../../../../admin/dons.html">Dons</a>
        <a href="../../../../admin/comptes.html">Comptes &amp; Notifs</a>
        <a href="../../../../Modules/SponsorsEvents/index.php?page=admin_dashboard">Événements &amp; Sponsors</a>
        <a href="../../../../Modules/ActivitiesComplaints/views/BackOffice/reclamations.php">Réclamations</a>
        <a class="rs-cta" href="../../../../index.php?action=home">Voir le site</a>
    </nav>
</div>
    <header class="service-header">
        <a class="service-brand" href="../FrontOffice/messages.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a>
        <div><span class="service-role"><?= e($utilisateur['role'] === 'administrateur' ? 'Administrateur' : 'Espace service') ?></span><a class="service-front-link" href="../../../../index.php?action=dashboard">Mon profil</a><a class="service-front-link" href="reclamations.php">← Toutes les réclamations</a></div>
    </header>
    <main class="service-detail">
        <a class="back-link" href="reclamations.php">← Retour à la liste</a>
        <?php if (!$reclamation): ?>
            <section class="service-list-card"><h1><?= $erreurBase ? 'Base de données indisponible' : 'Réclamation introuvable' ?></h1><p><?= $erreurBase ? 'Importez database/reclamations.sql dans phpMyAdmin et vérifiez config.php.' : 'Cette demande n’existe pas ou a été supprimée.' ?></p></section>
        <?php else: ?>
            <section class="service-detail-heading">
                <div><p class="eyebrow">Réclamation #<?= (int)$reclamation['id'] ?></p><h1><?= e($reclamation['objet']) ?></h1><p><?= e($reclamation['nom_patient']) ?> · <?= e($reclamation['email_patient']) ?></p></div>
                <form method="post" class="status-change-form">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="statut">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut" onchange="this.form.submit()">
                        <?php foreach ($statuts as $key => $label): ?><option value="<?= e($key) ?>" <?= $reclamation['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </form>
            </section>
            <section class="translation-toolbar" aria-label="Options de traduction">
                <div class="translation-language-fields">
                    <label>Langue originale
                        <select data-translation-source><option value="fr">Français</option><option value="ar">العربية</option><option value="en">English</option></select>
                    </label>
                    <label>Traduire en
                        <select data-translation-target><option value="ar">العربية</option><option value="fr">Français</option><option value="en">English</option></select>
                    </label>
                </div>
                <p class="translation-status" data-translation-status aria-live="polite"></p>
                <p class="translation-note">Tout le texte est traduit, y compris les termes scientifiques et les noms de médicaments. Vérifie la traduction avec l’original.</p>
            </section>
            <?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= e($erreur) ?></div><?php endif; ?>
            <form method="post" class="delete-reclamation-form" onsubmit="return confirm('Supprimer cette réclamation et tout son historique de réponses ?')">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="supprimer_reclamation">
                <button class="text-action danger-action" type="submit">Supprimer la réclamation</button>
            </form>
            <?php if (isset($_GET['sent'])): ?><div class="success-alert" role="status">Votre réponse a été envoyée au patient.</div><?php elseif (isset($_GET['updated'])): ?><div class="success-alert" role="status">La demande a été mise à jour.</div><?php endif; ?>
            <section class="service-thread">
                <article class="thread-message patient-message">
                    <div class="thread-message__header"><strong><?= e($reclamation['nom_patient']) ?></strong><time><?= e(dateLongue($reclamation['date_creation'])) ?></time></div>
                    <?php if ($reclamation['contenu'] !== ''): ?><p class="translation-source" dir="auto"><span data-translation-source-text><?= e($reclamation['contenu']) ?></span></p><?php endif; ?>
                    <?php if (!empty($reclamation['fichier_vocal'])): ?><audio class="reclamation-audio" controls preload="none" src="../api/voice.php?id=<?= (int)$reclamation['id'] ?>">Votre navigateur ne peut pas lire cet enregistrement.</audio><?php endif; ?>
                    <?php if ($reclamation['contenu'] !== ''): ?><div class="translation-actions" data-translation-item><button class="translate-message-button" type="button" data-translate-message>Traduire</button><div class="translation-result" data-translation-result hidden></div></div><?php endif; ?>
                    <span class="message-role">Message initial</span>
                </article>
                <?php foreach ($reponses as $reponse): ?>
                    <article class="thread-message service-message service-reply">
                        <div class="thread-message__header"><strong><?= e($reponse['auteur']) ?></strong><time><?= e(dateLongue($reponse['date_reponse'])) ?></time></div>
                        <?php if ($idModification === (int)$reponse['id'] && (int)$reponse['lu'] === 0): ?>
                            <form method="post" class="inline-edit-form">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="modifier_reponse"><input type="hidden" name="id_reponse" value="<?= (int)$reponse['id'] ?>">
                                <label for="edit-<?= (int)$reponse['id'] ?>">Modifier la réponse</label><textarea id="edit-<?= (int)$reponse['id'] ?>" name="contenu" rows="4" maxlength="10000" required><?= e($reponse['contenu']) ?></textarea>
                                <button class="pink-button" type="submit">Enregistrer</button> <a class="quiet-button" href="reclamation-detail.php?id=<?= $id ?>">Annuler</a>
                            </form>
                        <?php else: ?>
                            <p class="translation-source" dir="auto"><span data-translation-source-text><?= e($reponse['contenu']) ?></span></p>
                            <div class="translation-actions" data-translation-item><button class="translate-message-button" type="button" data-translate-message>Traduire</button><div class="translation-result" data-translation-result hidden></div></div>
                        <?php endif; ?>
                        <div class="reply-actions"><span class="message-role"><?= (int)$reponse['lu'] === 1 ? 'Lue par le patient' : 'Non lue' ?></span>
                            <?php if ((int)$reponse['lu'] === 0): ?>
                                <a class="text-action" href="reclamation-detail.php?id=<?= $id ?>&modifier_reponse=<?= (int)$reponse['id'] ?>">Modifier</a>
                                <form method="post" onsubmit="return confirm('Supprimer cette réponse non lue ?')"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="supprimer_reponse"><input type="hidden" name="id_reponse" value="<?= (int)$reponse['id'] ?>"><button class="text-action danger-action" type="submit">Supprimer</button></form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
            <section class="reply-composer">
                <div><h2>Répondre au patient</h2><p>La réponse sera visible dans son espace de messages.</p></div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="repondre">
                    <label class="sr-only" for="reply-content">Votre réponse</label><textarea id="reply-content" name="contenu" rows="5" maxlength="10000" required placeholder="Rédigez une réponse claire et utile…"></textarea>
                    <div class="speech-control"><button class="speech-button" type="button" data-speech-target="reply-content" aria-pressed="false">🎙 Dicter</button><span class="speech-status" data-speech-status="reply-content" aria-live="polite">Dictée française traitée sur cet appareil.</span></div>
                    <button class="pink-button" type="submit">Envoyer la réponse <span aria-hidden="true">→</span></button>
                </form>
            </section>
        <?php endif; ?>
    </main>
    <script src="../assets/js/message-translation.js"></script>
    <?php if (in_array($utilisateur['role'], ['responsable_service', 'administrateur'], true)): ?><script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script><?php endif; ?>
    <script src="../assets/js/speech-to-text.js"></script>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>

