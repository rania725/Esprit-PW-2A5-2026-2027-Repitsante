<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');

$statuts = ['nouvelle' => 'En attente', 'en_cours' => 'En cours', 'resolue' => 'Résolue'];
$filtre = (string)($_GET['statut'] ?? '');
$erreurBase = false;
$reclamations = [];
$toutes = [];
try {
    $controller = new ReclamationController();
    $toutes = $controller->getToutes();
    $reclamations = $controller->getToutes($filtre);
} catch (Throwable $e) {
    $erreurBase = true;
}

if (!function_exists('e')) { function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); } }
function dateCourte(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y · H:i', $timestamp) : $date;
}

$comptes = ['nouvelle' => 0, 'en_cours' => 0, 'resolue' => 0];
foreach ($toutes as $item) {
    if (isset($comptes[$item['statut']])) $comptes[$item['statut']]++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réclamations — Répit Santé</title>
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
        <div><span class="service-role"><?= e($utilisateur['role'] === 'administrateur' ? 'Administrateur' : 'Espace service') ?></span><a class="service-front-link" href="../../../../index.php?action=dashboard">Mon profil · <?= e($utilisateur['nom']) ?></a><a class="service-front-link" href="../../../../index.php?action=logout">Déconnexion</a></div>
    </header>
    <div class="service-layout">
        <?php if (empty($rsShellOpen)): ?>
        <aside class="service-sidebar">
            <p class="sidebar-label">Répit Santé</p>
            <a href="index.php">Activités</a>
            <a class="active" href="reclamations.php">Réclamations <span>Suivi</span></a>
            <?php if ($utilisateur['role'] === 'administrateur'): ?><a href="utilisateurs.php">Utilisateurs et accès</a><?php endif; ?>
        </aside>
        <?php endif; ?>
        <main class="service-content">
            <div class="service-page-title">
                <div><p class="eyebrow">Messages et suivi</p><h1>Réclamations</h1><p>Consultez les demandes et répondez aux patients.</p></div>
            </div>
            <?php if (isset($_GET['deleted'])): ?><div class="success-alert" role="status">La réclamation a été supprimée.</div><?php endif; ?>
            <?php if ($erreurBase): ?>
                <div class="module-alert" role="alert">La base n’est pas configurée. Importez <strong>database/reclamations.sql</strong> dans phpMyAdmin.</div>
            <?php else: ?>
                <section class="service-stats" aria-label="Résumé des réclamations">
                    <article><span class="stat-dot dot-new"></span><div><p>En attente</p><strong><?= $comptes['nouvelle'] ?></strong></div></article>
                    <article><span class="stat-dot dot-progress"></span><div><p>En cours</p><strong><?= $comptes['en_cours'] ?></strong></div></article>
                    <article><span class="stat-dot dot-done"></span><div><p>Résolues</p><strong><?= $comptes['resolue'] ?></strong></div></article>
                </section>
                <section class="service-list-card">
                    <div class="service-list-heading">
                        <div><h2>Demandes reçues</h2><p><?= count($reclamations) ?> résultat<?= count($reclamations) > 1 ? 's' : '' ?></p></div>
                        <form method="get" class="filter-form">
                            <label class="sr-only" for="statut">Filtrer par statut</label>
                            <select id="statut" name="statut" onchange="this.form.submit()">
                                <option value="">Tous les statuts</option>
                                <?php foreach ($statuts as $key => $label): ?><option value="<?= e($key) ?>" <?= $filtre === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <?php if (empty($reclamations)): ?>
                        <div class="service-empty"><span aria-hidden="true">✓</span><h3>Aucune demande dans cette vue</h3><p>Les nouvelles réclamations apparaîtront ici.</p></div>
                    <?php else: ?>
                        <div class="table-scroll"><table class="service-table">
                            <thead><tr><th>Patient / Objet</th><th>Reçue le</th><th>Échanges</th><th>Statut</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($reclamations as $reclamation): ?>
                                <tr>
                                    <td><strong><?= e($reclamation['nom_patient']) ?></strong><span><?= e($reclamation['objet']) ?></span></td>
                                    <td><?= e(dateCourte($reclamation['date_creation'])) ?></td>
                                    <td><?= (int)$reclamation['nombre_reponses'] ?> réponse<?= (int)$reclamation['nombre_reponses'] === 1 ? '' : 's' ?></td>
                                    <td><span class="status-pill status-<?= e($reclamation['statut']) ?>"><?= e($statuts[$reclamation['statut']] ?? 'En attente') ?></span></td>
                                    <td><a class="table-action" href="reclamation-detail.php?id=<?= (int)$reclamation['id'] ?>">Ouvrir <span aria-hidden="true">→</span></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>
    <?php if (in_array($utilisateur['role'], ['responsable_service', 'administrateur'], true)): ?><script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script><?php endif; ?>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>

