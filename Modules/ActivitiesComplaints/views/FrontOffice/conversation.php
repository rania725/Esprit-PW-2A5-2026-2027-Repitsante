<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';
require_once __DIR__ . '/../../controllers/ReponseController.php';
$uCheck = rsUtilisateur();
if ($uCheck && in_array($uCheck['role'], ['administrateur', 'responsable_service'], true)) {
    $cid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    header('Location: ../BackOffice/reclamation-detail.php' . ($cid > 0 ? '?id=' . $cid : ''));
    exit;
}
$utilisateur = rsExigerRole(['patient', 'medecin'], '../../../../index.php?action=login');

if (!function_exists('e')) { function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); } }
function dateLongue(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y à H:i', $timestamp) : $date;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$erreurBase = false;
try {
    $reclamation = $id > 0 ? (new ReclamationController())->getParId($id) : null;
} catch (Throwable $e) {
    $reclamation = null;
    $erreurBase = true;
}
$autorise = $reclamation && (int)$reclamation['patient_id'] === (int)$utilisateur['id'];

if (!$autorise) {
    http_response_code(404);
    $reclamation = null;
    $reponses = [];
} else {
    try {
        (new ReponseController())->marquerServiceLu($id);
        $reponses = (new ReponseController())->getPourReclamation($id);
    } catch (Throwable $e) {
        $reponses = [];
        $erreurBase = true;
    }
}

$libelles = ['nouvelle' => 'En attente', 'en_cours' => 'En cours', 'resolue' => 'Résolue'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi de la demande — Répit Santé</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="messages-page has-rs-bar" >
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'reclamations');
?>

<div class="rs-universal-bar">
    <a class="rs-universal-brand" href="../../../../index.php?action=home">
        <img src="../../../../Views/assets/img/logo-repit-sante.png" alt="Répit Santé">
        <span>Répit <strong>Santé</strong></span>
    </a>
    <nav class="rs-universal-links" aria-label="Navigation Répit Santé">
        <a href="../../../../index.php?action=home">Accueil</a>
        <a href="../../../../index.php?action=accueil">Rendez-vous</a>
        <a href="../../../../Modules/ActivitiesComplaints/views/FrontOffice/index.php">Activités</a>
        <a href="../../../../Modules/ActivitiesComplaints/views/FrontOffice/messages.php">Réclamations</a>
        <a href="../../../../Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
        <a href="../../../../Modules/SponsorsEvents/index.php?page=public_sponsors">Sponsors</a>
        <a href="../../../../index.html">Articles</a>
        <a href="../../../../dons.html">Dons</a>
        <a class="rs-cta" href="../../../../index.php?action=login">Mon espace</a>
    </nav>
</div>
    <header class="messages-header">
        <nav class="messages-nav" aria-label="Navigation principale">
            <a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="conversation-nav-links">Menu</button>
            <ul class="messages-nav__links" id="conversation-nav-links">
                <li><a class="active" href="messages.php">Messages</a></li>
                <li><a href="messages.php#notifications">Notifications</a></li>
                <li><a href="../../../../index.php?action=dashboard">Mon profil</a></li>
            </ul>
        </nav>
    </header>
    <main class="messages-main conversation-main">
        <a class="back-link" href="messages.php">← Retour à mes messages</a>
        <?php if (!$reclamation): ?>
            <section class="messages-empty"><h1><?= $erreurBase ? 'Base de données indisponible' : 'Conversation introuvable' ?></h1><p><?= $erreurBase ? 'Vérifiez la base de données puis rechargez cette page.' : 'Cette demande n’est pas accessible depuis votre session.' ?></p><a class="pink-button" href="messages.php">Retour aux messages</a></section>
        <?php else: ?>
            <section class="thread-heading">
                <div class="avatar-mark" aria-hidden="true">RS</div>
                <div><p class="eyebrow">Suivi de la réclamation #<?= (int)$reclamation['id'] ?></p><h1><?= e($reclamation['objet']) ?></h1><p>Équipe Répit Santé · <span class="status-pill status-<?= e($reclamation['statut']) ?>"><?= e($libelles[$reclamation['statut']] ?? 'En attente') ?></span></p></div>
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
            <?php if ($erreurBase): ?><div class="module-alert" role="alert">Le fil de réponses est momentanément indisponible. Vérifiez la base de données et rechargez cette page.</div><?php endif; ?>
            <section class="thread-panel" aria-label="Historique des messages">
                <article class="thread-message patient-message">
                    <div class="thread-message__header"><strong><?= e($reclamation['nom_patient']) ?></strong><time><?= e(dateLongue($reclamation['date_creation'])) ?></time></div>
                    <?php if ($reclamation['contenu'] !== ''): ?><p class="translation-source" dir="auto"><span data-translation-source-text><?= e($reclamation['contenu']) ?></span></p><?php endif; ?>
                    <?php if (!empty($reclamation['fichier_vocal'])): ?><audio class="reclamation-audio" controls preload="none" src="../api/voice.php?id=<?= (int)$reclamation['id'] ?>">Votre navigateur ne peut pas lire cet enregistrement.</audio><?php endif; ?>
                    <?php if ($reclamation['contenu'] !== ''): ?><div class="translation-actions" data-translation-item><button class="translate-message-button" type="button" data-translate-message>Traduire</button><div class="translation-result" data-translation-result hidden></div></div><?php endif; ?>
                    <span class="message-role">Votre demande</span>
                </article>
                <?php if (empty($reponses)): ?>
                    <div class="thread-waiting"><span aria-hidden="true">◷</span><div><strong>Votre demande a bien été reçue.</strong><p>L’équipe vous répondra dans ce fil dès qu’elle aura traité votre message.</p></div></div>
                <?php else: ?>
                    <?php foreach ($reponses as $reponse): ?>
                        <article class="thread-message service-message">
                            <div class="thread-message__header"><strong><?= e($reponse['auteur']) ?></strong><time><?= e(dateLongue($reponse['date_reponse'])) ?></time></div>
                            <p class="translation-source" dir="auto"><span data-translation-source-text><?= e($reponse['contenu']) ?></span></p>
                            <div class="translation-actions" data-translation-item><button class="translate-message-button" type="button" data-translate-message>Traduire</button><div class="translation-result" data-translation-result hidden></div></div>
                            <span class="message-role">Équipe Répit Santé</span>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
    <script>
        const toggle = document.querySelector('.nav-toggle');
        if (toggle) toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            document.getElementById('conversation-nav-links').classList.toggle('is-open', !open);
        });
    </script>
    <script src="../assets/js/message-translation.js"></script>
    <script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>

