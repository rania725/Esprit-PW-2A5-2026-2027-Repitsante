<?php
require_once __DIR__ . '/../../includes/auth.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');

require_once __DIR__ . '/../../controllers/ActivityController.php';

$controller = new ActivityController();
$activities = $controller->getAllActivities();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sports Club - Activities List</title>
  <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="has-rs-bar">
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'admin-activities');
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

  <nav class="navbar">
    <div class="container navbar__inner">
      <a href="../FrontOffice/index.php">Sports Club</a>
      <ul class="navbar__links">
        <li><a href="../FrontOffice/index.php">Back to website</a></li>
      </ul>
    </div>
  </nav>

  <div class="backoffice-layout">
    <?php if (empty($rsShellOpen)): ?>
    <aside class="sidebar">
      <div class="sidebar-brand">BackOffice</div>
      <ul class="sidebar-nav">
        <li><a href="index.php" class="active">Activities</a></li>
        <li><a href="activite-form.php">New Activity</a></li>
        <li><a href="adherents-liste.html">Members</a></li>
        <li><a href="adherent-form.html">New Member</a></li>
        <li><a href="reclamations.php">Messages et réclamations</a></li>
        <li><a href="../../../../index.php?action=dashboard">Mon profil</a></li>
        <li><a href="../../../../index.php?action=logout">Déconnexion</a></li>
      </ul>
    </aside>
    <?php endif; ?>

    <main class="main-content">
      <div class="container">
        <h1>Activities List</h1>

        <!-- Bloc de résumé statistique -->
        <div class="summary-card" style="margin-bottom: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef;">
          <h3>Résumé des capacités du club</h3>
          <p>Nombre total d'activités : <strong><?php echo count($activities); ?></strong></p>
          <p>Capacité d'accueil totale : <strong><?php echo array_sum(array_column($activities, 'places')); ?> places</strong></p>
        </div>

        <table class="table-liste">
          <thead>
            <tr>
              <th>Activity</th>
              <th>Category</th>
              <th>Day</th>
              <th>Time</th>
              <th>Price</th>
              <th>Spots</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($activities)): ?>
              <tr>
                <td colspan="6" style="text-align: center;">Aucune activité enregistrée.</td>
              </tr>
            <?php else: ?>
             <?php foreach ($activities as $activity): ?>

  

        <tr>
            <td>
                <a><?php echo htmlspecialchars($activity['name']); ?></a>

                <?php if (!empty($activity['promotion'])): ?>
                    <span class="badge badge-accent">Special Offer</span>
                <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($activity['category']); ?></td>

            <td><?php echo htmlspecialchars($activity['day']); ?></td>

            <td><?php echo htmlspecialchars($activity['time']); ?></td>

            <td>
                <?php
                $tarif_num = floatval($activity['price']);
                $tarif_formate = number_format($tarif_num, 2, ',', '');

                if ($tarif_num > 30):
                ?>
                    <?php echo $tarif_formate; ?> €
                    <span class="badge badge-attente">Premium</span>
                <?php else: ?>
                    <?php echo $tarif_formate; ?> €
                <?php endif; ?>
            </td>

            <td>
                <span class="badge <?php echo htmlspecialchars($activity['badge']); ?>">
                    <?php echo htmlspecialchars($activity['spots']); ?>
                </span>
            </td>
            <td>
    <!-- Edit Button -->
    <a href="activite-form.php?id=<?= $activity['id'] ?>" class="btn btn-edit">Edit</a>
    
    <!-- Delete Button with a JavaScript confirmation alert -->
    <a href="delete-activite.php?id=<?= $activity['id'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this activity?');">Delete</a>
</td>
        </tr>

   

<?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>
