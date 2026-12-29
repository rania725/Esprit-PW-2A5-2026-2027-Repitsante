<?php
require_once __DIR__ . '/../../includes/auth.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');
require_once __DIR__ . '/../../models/Subscription.php';
require_once __DIR__ . '/../../controllers/SubscriptionController.php';
require_once __DIR__ . '/../../controllers/ActivityController.php';
require_once __DIR__ . '/../../controllers/MemberController.php';

$error = "";
$subscriptionC = new SubscriptionController();
$activityC = new ActivityController();
$memberC = new MemberController();


$activities = $activityC->getAllActivities();

$members = $memberC->getAllMembers(); 

if (isset($_POST['member_id']) && isset($_POST['activity_id'])) {
    if (!empty($_POST['member_id']) && !empty($_POST['activity_id'])) {
     
        $subscription = new Subscription(
            (int)$_POST['member_id'], 
            (int)$_POST['activity_id']
        );
        
        $subscriptionC->addSubscription($subscription);
        header('Location: subscription-form.php');
        exit;
    } else {
        $error = "Please fill in all fields.";
    }
}

$subscriptions = $subscriptionC->getAllSubscriptions();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Club - Subscriptions Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="has-rs-bar">
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'admin-subscriptions');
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
          <li><a href="index.php">Activities</a></li>
        <li><a href="activite-form.php" >New Activity</a></li>
        <li><a href="adherents-liste.html">Members</a></li>
        <li><a href="adherent-form.html">New Member</a></li>
         <li><a href="subscription-form.php" class="active">Subscriptions</a></li>
         <li><a href="reclamations.php">Messages et réclamations</a></li>
      </ul>
    </aside>
    <?php endif; ?>

    <main class="main-content">
    <div class="container">
        <h2>Subscriptions Management</h2>

        <?php if (!empty($error)): ?>
            <p style="color: red;"><?= $error ?></p>
        <?php endif; ?>

      
        <div class="form-card" style="margin-bottom: 30px;">
            <h3>New Subscription</h3>
            <form action="" method="POST">
                <label for="member_id">Select Member</label>
                <select id="member_id" name="member_id" >
                    <option value="">-- Choose a member --</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?= $member['id'] ?>">
                            <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="activity_id">Select Activity</label>
                <select id="activity_id" name="activity_id" >
                    <option value="">-- Choose an activity --</option>
                    <?php foreach ($activities as $activity): ?>
                        <option value="<?= $activity['id'] ?>">
                            <?= htmlspecialchars($activity['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                
                <br><br>
                <button type="submit" class="btn btn-primary">Register Subscription</button>
            </form>
        </div>

  
        <h3>Existing Subscriptions List</h3>
        <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse; background: #fff;">
            <thead>
                <tr style="background: #f4f4f4;">
                    <th>ID</th>
                    <th>Member Name</th>
                    <th>Activity Name</th>
                    <th>Subscription Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subscriptions)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No subscriptions found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td><?= $sub['id'] ?></td>
                            <td><?= htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']) ?></td>
                            <td><?= htmlspecialchars($sub['activity_name']) ?></td>
                            <td><?= htmlspecialchars($sub['subscription_date']) ?></td>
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
