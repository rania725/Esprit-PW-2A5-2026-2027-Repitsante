<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';
$uCheck = rsUtilisateur();
if ($uCheck && in_array($uCheck['role'], ['administrateur', 'responsable_service'], true)) {
    header('Location: ../BackOffice/reclamations.php');
    exit;
}
$utilisateur = rsExigerRole(['patient', 'medecin'], '../../../../index.php?action=login');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$reclamations = [];
$erreurBase = false;
try {
    $reclamations = (new ReclamationController())->getPourPatient((int)$utilisateur['id']);
} catch (Throwable $e) {
    $erreurBase = true;
}

if (!function_exists('e')) { function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
} }

function libelleStatut(string $statut): string
{
    return ['nouvelle' => 'En attente', 'en_cours' => 'En cours', 'resolue' => 'Résolue'][$statut] ?? 'En attente';
}

function dateCourte(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y · H:i', $timestamp) : $date;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes messages — Répit Santé</title>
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
            <a class="messages-brand" href="index.php" aria-label="Répit Santé, accueil">
                <img src="../assets/img/repit-sante-logo.png" alt="Répit Santé">
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="messages-nav-links">Menu</button>
            <ul class="messages-nav__links" id="messages-nav-links">
                <li><a class="active" href="messages.php" aria-current="page">Messages</a></li>
                <li><a href="messages.php#notifications">Notifications</a></li>
                <li><a href="../../../../index.php?action=dashboard">Mon profil</a></li>
            </ul>
        </nav>
    </header>

    <main class="messages-main">
        <section class="messages-hero">
            <div>
                <p class="eyebrow">Restons en contact</p>
                <h1>Mes messages</h1>
                <p class="hero-copy">Échangez simplement avec votre équipe de soins.</p>
            </div>
            <a class="pink-button" href="reclamation-form.php"><span aria-hidden="true">＋</span> Nouvelle réclamation</a>
        </section>

        <?php if (isset($_GET['created'])): ?>
            <div class="success-alert" role="status">Votre réclamation a été envoyée. Vous pourrez suivre les réponses de l’équipe ici.</div>
        <?php endif; ?>

        <section class="messages-toolbar" aria-label="Rechercher une conversation">
            <span class="search-icon" aria-hidden="true"></span>
            <input id="conversation-search" type="search" placeholder="Rechercher une conversation…" autocomplete="off">
            <label class="sr-only" for="conversation-search">Rechercher une conversation</label>
        </section>

        <?php if ($erreurBase): ?>
            <div class="module-alert" role="alert">
                La base de données n’est pas prête. Importez <strong>database/reclamations.sql</strong> dans phpMyAdmin, puis vérifiez la connexion dans <strong>config.php</strong>.
            </div>
        <?php elseif (empty($reclamations)): ?>
            <section class="messages-empty" id="profil">
                <div class="empty-icon" aria-hidden="true">✉</div>
                <h2>Aucune conversation pour le moment</h2>
                <p>Quand vous envoyez une réclamation, son statut et les réponses de l’équipe s’affichent ici.</p>
                <a class="pink-button" href="reclamation-form.php">Écrire à l’équipe</a>
            </section>
        <?php else: ?>
            <div class="messages-section-heading" id="notifications">
                <div>
                    <h2>Vos conversations</h2>
                    <p><?= count($reclamations) ?> demande<?= count($reclamations) > 1 ? 's' : '' ?> suivie<?= count($reclamations) > 1 ? 's' : '' ?></p>
                </div>
                <span class="privacy-note">Les réponses de l’équipe apparaissent dans le suivi.</span>
            </div>
            <section class="conversation-grid" id="conversation-grid" aria-label="Liste des réclamations">
                <?php foreach ($reclamations as $reclamation):
                    $preview = $reclamation['dernier_message'] ?: ($reclamation['contenu'] ?: (!empty($reclamation['fichier_vocal']) ? 'Réclamation vocale jointe.' : ''));
                    $date = $reclamation['derniere_reponse'] ?: $reclamation['date_creation'];
                    $nonLues = (int)($reclamation['nombre_non_lues'] ?? 0);
                    $search = $reclamation['objet'] . ' ' . $preview . ' ' . libelleStatut($reclamation['statut']);
                ?>
                    <article class="conversation-card" data-search="<?= e($search) ?>">
                        <div class="conversation-card__top">
                            <div class="avatar-mark" aria-hidden="true">RS</div>
                            <div class="conversation-card__title">
                                <h3><?= e($reclamation['objet']) ?></h3>
                                <p>Réclamation #<?= (int)$reclamation['id'] ?> · Équipe Répit Santé</p>
                            </div>
                            <span class="status-pill status-<?= e($reclamation['statut']) ?>">
                                <?= $nonLues > 0 ? 'Nouvelle réponse' : e(libelleStatut($reclamation['statut'])) ?>
                            </span>
                        </div>
                        <div class="conversation-preview">
                            <span class="line-icon" aria-hidden="true">▱</span>
                            <p><?= e($preview) ?></p>
                        </div>
                        <div class="conversation-meta">
                            <span class="line-icon" aria-hidden="true">◷</span>
                            <time datetime="<?= e($date) ?>"><?= e(dateCourte($date)) ?></time>
                            <?php if ($nonLues > 0): ?><span class="unread-count"><?= $nonLues ?> non lue<?= $nonLues > 1 ? 's' : '' ?></span><?php endif; ?>
                        </div>
                        <a class="conversation-open" href="conversation.php?id=<?= (int)$reclamation['id'] ?>">
                            Ouvrir le suivi <span aria-hidden="true">→</span>
                        </a>
                    </article>
                <?php endforeach; ?>
            </section>
            <p class="no-search-result" id="no-search-result" hidden>Aucune conversation ne correspond à votre recherche.</p>
        <?php endif; ?>
    </main>

    <footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
    <script>
        const searchInput = document.getElementById('conversation-search');
        const cards = [...document.querySelectorAll('.conversation-card')];
        const noResult = document.getElementById('no-search-result');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const term = searchInput.value.trim().toLocaleLowerCase('fr');
                let visible = 0;
                cards.forEach(card => {
                    const match = card.dataset.search.toLocaleLowerCase('fr').includes(term);
                    card.hidden = !match;
                    if (match) visible += 1;
                });
                if (noResult) noResult.hidden = visible !== 0;
            });
        }
        const toggle = document.querySelector('.nav-toggle');
        if (toggle) toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            document.getElementById('messages-nav-links').classList.toggle('is-open', !open);
        });
    </script>
    <script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>

