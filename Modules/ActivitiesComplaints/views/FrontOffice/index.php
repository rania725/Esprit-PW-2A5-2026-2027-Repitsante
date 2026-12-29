<?php
require_once __DIR__ . '/../../includes/auth.php';
$activities = [
    [
        'id' => 1,
        'nom' => 'Football',
        'description' => 'Weekly training',
        'icone' => '&#9917;',
        'spots' => 'Available',
        'badge' => 'badge-paye',
        'statut' => 'publie',
        'promotion' => false,
        'places' => 20
    ],
    [
        'id' => 2,
        'nom' => 'Swimming',
        'description' => 'Classes for all levels',
        'icone' => '&#127946;',
        'spots' => 'Available',
        'badge' => 'badge-paye',
        'statut' => 'publie',
        'promotion' => true,
        'places' => 15
    ],
    [
        'id' => 3,
        'nom' => 'Fitness',
        'description' => 'Weight training room',
        'icone' => '&#127947;',
        'spots' => 'Limited spots',
        'badge' => 'badge-attente',
        'statut' => 'brouillon',
        'promotion' => false,
        'places' => 50
    ],
    [
        'id' => 4,
        'nom' => 'Basketball',
        'description' => 'Team matches and training',
        'icone' => '&#127936;',
        'spots' => 'Available',
        'badge' => 'badge-paye',
        'statut' => 'publie',
        'promotion' => true,
        'places' => 25
    ]
];

// Calcul dynamique du nombre total d'activités publiées pour la section "About"
$total_publiees = count(array_filter($activities, function($a) {
    return $a['statut'] === 'publie';
}));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Club - Home</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="has-rs-bar">
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'activities');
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

   <header>
   <nav class="navbar">
    <div class="container navbar__inner">
        <a href="index.php" class="navbar__logo">
            <img src="../assets/img/logo.png" alt="Sports Club Logo">
        </a>
      <ul class="navbar__links">
        <li><a href="index.php">Home</a></li>
        <li><a href="index.php">Activities</a></li>
        <li><a href="messages.php">Messages</a></li>
        <li><a href="register.php">Registration</a></li>
        <li><a href="../../../../index.php?action=login">Login</a></li>
      </ul>
    </div>
  </nav> 

    <h2 align="center">Welcome to the Sports Club</h2>
    <p align="center">
        Join our sports community and take part in our many activities.
    </p>
   </header>

   <section>
    <div class="container">
      <h2>Our Featured Activities</h2>
      <div class="grille-cards">
        <?php foreach ($activities as $activity): ?>
          <?php if ($activity['statut'] === 'publie'): ?>
            <div class="carte-activite">
              <div class="icone"><?php echo $activity['icone']; ?></div>
              <h3>
                <?php echo htmlspecialchars($activity['nom']); ?>
                <?php if (!empty($activity['promotion'])): ?>
                  <span class="badge badge-accent" style="font-size: 0.75rem; vertical-align: middle;">Offre Spéciale</span>
                <?php endif; ?>
              </h3>
              <p class="muted"><?php echo htmlspecialchars($activity['description']); ?></p>
              <span class="badge <?php echo $activity['badge']; ?>"><?php echo htmlspecialchars($activity['spots']); ?></span>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

<section class="about">
    <div class="container">
        <h2 class="about-title">About Our Club</h2>
        <div class="about-card">
            <p class="about-text">
                For several years, our sports club has been supporting sports enthusiasts
                by offering a variety of activities suitable for all ages
                and all skill levels.
            </p>
            <p class="about-text">
                Our goal is to promote a healthy lifestyle,
                team spirit, and self-improvement in a friendly
                and motivating atmosphere.
            </p>
            <div class="about-stats">
                <div class="stat-card">
                    <h3 class="stat-number"><?php echo count($activities); ?>+</h3>
                    <p class="stat-label">Sports activities</p>
                </div>
                <div class="stat-card">
                    <h3 class="stat-number">500+</h3>
                    <p class="stat-label">Members</p>
                </div>
                <div class="stat-card">
                    <h3 class="stat-number">20</h3>
                    <p class="stat-label">Coaches</p>
                </div>
            </div>
            <div class="about-action">
                <a href="index.php" class="btn btn-primary">
                    Discover our activities
                </a>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container footer-container">
        <div class="footer-links">
            <a href="index.php">Home</a>
            <a href="index.php">Activities</a>
            <a href="messages.php">Messages</a>
            <a href="register.php">Registration</a>
            <a href="../../../../index.php?action=login">Login</a>
        </div>
        <div class="footer-contact">
            <p>Email : contact@clubsportif.tn</p>
            <p>Phone : +216 70 000 000</p>
        </div>
        <div class="footer-bottom">
            <p>
                &copy; 2026 Sports Club - All rights reserved.
            </p>
        </div>
    </div>
</footer>

<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>
