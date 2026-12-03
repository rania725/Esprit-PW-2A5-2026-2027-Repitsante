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
    <link rel="stylesheet" href="view/assets/css/repit-sante.css">
    <script src="view/assets/js/repit-sante.js" defer></script>
</head>
<body class="front-body">
<header class="front-header">
    <a class="brand" href="?page=home" aria-label="Répit Santé, accueil">
        <img src="view/assets/images/repit-sante.png" alt="Répit Santé — Un parcours médical coordonné">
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
