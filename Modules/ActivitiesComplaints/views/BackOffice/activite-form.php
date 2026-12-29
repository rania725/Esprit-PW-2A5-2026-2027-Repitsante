<?php
require_once __DIR__ . '/../../includes/auth.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');
require_once __DIR__ . '/../../models/Activity.php';
require_once __DIR__ . '/../../controllers/ActivityController.php';

$error = "";
$activityC = new ActivityController();
$activityData = null;

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

// Récupérer l'activité en mode modification
if ($id !== null) {
    $activityData = $activityC->getActivityById($id);

    if (!$activityData) {
        die("Activité introuvable.");
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['id']) && (int) $_POST['id'] > 0) {
        $id = (int) $_POST['id'];
    }

    if (
        !empty($_POST['name']) &&
        !empty($_POST['category']) &&
        !empty($_POST['description']) &&
        !empty($_POST['day']) &&
        !empty($_POST['time']) &&
        isset($_POST['price']) && $_POST['price'] !== '' &&
        isset($_POST['places']) && $_POST['places'] !== '' &&
        !empty($_POST['status']) &&
        !empty($_POST['spots']) &&
        !empty($_POST['badge'])
    ) {
        $activity = new Activity(
            $_POST['name'],
            $_POST['category'],
            $_POST['description'],
            $_POST['day'],
            $_POST['time'],
            (float) $_POST['price'],
            $_POST['spots'],
            $_POST['badge'],
            $_POST['status'],
            isset($_POST['promotion']),
            (int) $_POST['places']
        );

        if ($id !== null) {
            $activityC->updateActivity($activity, $id);
        } else {
            $activityC->addActivity($activity);
        }

        header('Location: activites-liste.php');
        exit;

    } else {
        $error = "Veuillez remplir tous les champs obligatoires.";
    }
}

// Gestion de la case promotion
$promotionChecked = isset($_POST['promotion'])
    ? true
    : (
        $_SERVER['REQUEST_METHOD'] === 'POST'
            ? false
            : ((int) ($activityData['promotion'] ?? 0) === 1)
    );
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Form</title>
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
                <li><a href="index.php">Activities</a></li>
                <li>
                    <a href="activite-form.php"
                       class="<?= $id === null ? 'active' : '' ?>">
                        New Activity
                    </a>
                </li>
                <li><a href="adherents-liste.html">Members</a></li>
                <li><a href="adherent-form.html">New Member</a></li>
                <li><a href="subscription-form.php">Subscriptions</a></li>
            </ul>
        </aside>
        <?php endif; ?>

        <main class="main-content">
            <div class="container">

                <h2>
                    <?= $id !== null ? 'Modifier une activité' : 'Ajouter une activité' ?>
                </h2>

                <?php if (!empty($error)): ?>
                    <p style="color: red;">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <div class="form-card">

                    <form action="" method="POST">

                        <?php if ($id !== null): ?>
                            <input type="hidden" name="id" value="<?= $id ?>">
                        <?php endif; ?>

                        <label for="name">Activity Name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($_POST['name'] ?? $activityData['name'] ?? '') ?>"
                        >

                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">-- Choose a category --</option>

                            <option value="ballon"
                                <?= (($_POST['category'] ?? $activityData['category'] ?? '') === 'ballon') ? 'selected' : '' ?>>
                                Ball Sports
                            </option>

                            <option value="eau"
                                <?= (($_POST['category'] ?? $activityData['category'] ?? '') === 'eau') ? 'selected' : '' ?>>
                                Water Sports
                            </option>

                            <option value="individuel"
                                <?= (($_POST['category'] ?? $activityData['category'] ?? '') === 'individuel') ? 'selected' : '' ?>>
                                Individual Sport
                            </option>

                            <option value="bien-etre"
                                <?= (($_POST['category'] ?? $activityData['category'] ?? '') === 'bien-etre') ? 'selected' : '' ?>>
                                Well-being
                            </option>
                        </select>

                        <label for="description">Description</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            placeholder="Describe the activity."
                        ><?= htmlspecialchars($_POST['description'] ?? $activityData['description'] ?? '') ?></textarea>

                        <div class="form-row">

                            <div style="flex: 1;">
                                <label for="day">Day</label>
                                <select id="day" name="day">
                                    <option value="">-- Choose a day --</option>

                                    <?php
                                    $days = [
                                        'Monday', 'Tuesday', 'Wednesday',
                                        'Thursday', 'Friday', 'Saturday',
                                        'Sunday'
                                    ];

                                    foreach ($days as $day):
                                    ?>
                                        <option value="<?= $day ?>"
                                            <?= (($_POST['day'] ?? $activityData['day'] ?? '') === $day) ? 'selected' : '' ?>>
                                            <?= $day ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div style="flex: 1;">
                                <label for="time">Time</label>
                                <input
                                    type="time"
                                    id="time"
                                    name="time"
                                    value="<?= htmlspecialchars($_POST['time'] ?? $activityData['time'] ?? '') ?>"
                                >
                            </div>

                        </div>

                        <div class="form-row">

                            <div style="flex: 1;">
                                <label for="price">Price (€/month)</label>
                                <input
                                    type="number"
                                    id="price"
                                    name="price"
                                    value="<?= htmlspecialchars($_POST['price'] ?? $activityData['price'] ?? '') ?>"
                                >
                            </div>

                            <div style="flex: 1;">
                                <label for="places">Number of Spots</label>
                                <input
                                    type="number"
                                    id="places"
                                    name="places"
                                    value="<?= htmlspecialchars($_POST['places'] ?? $activityData['places'] ?? '') ?>"
                                >
                            </div>

                        </div>

                        <div class="form-row"
                             style="display: flex; gap: 20px; margin-bottom: 15px;">

                            <div style="flex: 1;">
                                <label for="status">Publication Status</label>
                                <select id="status" name="status" style="width: 100%; padding: 8px;">

                                    <option value="Published"
                                        <?= (($_POST['status'] ?? $activityData['status'] ?? '') === 'Published') ? 'selected' : '' ?>>
                                        Published
                                    </option>

                                    <option value="Draft"
                                        <?= (($_POST['status'] ?? $activityData['status'] ?? '') === 'Draft') ? 'selected' : '' ?>>
                                        Draft
                                    </option>

                                </select>
                            </div>

                            <div style="flex: 1;">
                                <label for="spots">Spots Availability</label>
                                <select id="spots" name="spots" style="width: 100%; padding: 8px;">

                                    <option value="">-- Choose availability --</option>

                                    <option value="Available"
                                        <?= (($_POST['spots'] ?? $activityData['spots'] ?? '') === 'Available') ? 'selected' : '' ?>>
                                        Available
                                    </option>

                                    <option value="Limited"
                                        <?= (($_POST['spots'] ?? $activityData['spots'] ?? '') === 'Limited') ? 'selected' : '' ?>>
                                        Limited
                                    </option>

                                </select>
                            </div>

                        </div>

                        <div class="form-row"
                             style="display: flex; gap: 20px; align-items: center; margin-bottom: 20px;">

                            <div style="flex: 1;">
                                <label for="badge">Badge</label>
                                <select id="badge" name="badge" style="width: 100%; padding: 8px;">

                                    <option value="">-- Choose a badge --</option>

                                    <option value="badge-paye"
                                        <?= (($_POST['badge'] ?? $activityData['badge'] ?? '') === 'badge-paye') ? 'selected' : '' ?>>
                                        badge-paye
                                    </option>

                                    <option value="badge-attente"
                                        <?= (($_POST['badge'] ?? $activityData['badge'] ?? '') === 'badge-attente') ? 'selected' : '' ?>>
                                        badge-attente
                                    </option>

                                </select>
                            </div>

                            <div style="flex: 1; display: flex; align-items: center; margin-top: 25px;">
                                <label style="cursor: pointer; display: flex; align-items: center; gap: 8px;">
                                    <input
                                        type="checkbox"
                                        name="promotion"
                                        value="1"
                                        <?= $promotionChecked ? 'checked' : '' ?>
                                    >
                                    Activity on promotion (Special Offer)
                                </label>
                            </div>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            <?= $id !== null ? 'Update Activity' : 'Save Activity' ?>
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Cancel
                        </a>

                    </form>

                </div>
            </div>
        </main>

    </div>

<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>
