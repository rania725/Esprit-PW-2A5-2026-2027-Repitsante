<?php
$currentPage = isset($_GET['page']) ? (string) $_GET['page'] : 'home';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2452">
    <title>Répit Santé — Événements et partenaires</title>
    <link rel="stylesheet" href="views/assets/css/repit-sante.css">
    <script src="views/assets/js/repit-sante.js" defer></script>
    <link rel="stylesheet" href="../../Views/assets/css/global-header.css">
</head>
<body class="front-body has-rs-bar" >
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../', (string) ($_GET['page'] ?? 'public_events'));
?>
<?php if (!$rsShellOpen): ?>
<div class="rs-universal-bar">
    <a class="rs-universal-brand" href="../../index.php?action=home">
        <img src="../../Views/assets/img/logo-repit-sante.png" alt="Répit Santé">
        <span>Répit <strong>Santé</strong></span>
    </a>
    <nav class="rs-universal-links" aria-label="Navigation Répit Santé">
        <a href="../../index.php?action=home">Accueil</a>
        <a href="../../index.php?action=accueil">Rendez-vous</a>
        <a href="../../Modules/ActivitiesComplaints/views/FrontOffice/index.php">Activités</a>
        <a href="../../Modules/ActivitiesComplaints/views/FrontOffice/messages.php">Réclamations</a>
        <a href="../../Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
        <a href="../../Modules/SponsorsEvents/index.php?page=public_sponsors">Sponsors</a>
        <a href="../../index.html">Articles</a>
        <a href="../../dons.html">Dons</a>
        <a class="rs-cta" href="../../index.php?action=login">Mon espace</a>
    </nav>
</div>
<?php endif; ?>
<header class="front-header">
    <a class="brand" href="?page=home" aria-label="Répit Santé, accueil">
        <img src="views/assets/img/repit-sante.png" alt="Répit Santé — Un parcours médical coordonné">
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="front-navigation">
        <span></span><span></span><span></span><span class="sr-only">Ouvrir le menu</span>
    </button>
    <nav class="front-nav" id="front-navigation" aria-label="Navigation principale">
        <a class="<?= $currentPage === 'home' ? 'is-active' : '' ?>" href="?page=home">Accueil</a>
        <a class="<?= in_array($currentPage, array('public_events', 'public_event_show'), true) ? 'is-active' : '' ?>" href="?page=public_events">Événements</a>
        <a class="<?= $currentPage === 'public_sponsors' ? 'is-active' : '' ?>" href="?page=public_sponsors">Partenaires</a>
        <a href="?page=home#about">À propos</a>
        <a href="?page=home#services">Services</a>
        <a href="?page=home#contact">Contact</a>
    </nav>
</header>
<main class="front-main">
