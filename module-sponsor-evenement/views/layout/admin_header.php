<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2452">
    <title>Administration — Répit Santé</title>
    <link rel="stylesheet" href="views/assets/css/repit-sante.css">
    <script src="views/assets/js/repit-sante.js" defer></script>
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="?page=admin_dashboard">
            <img src="views/assets/img/repit-sante.png" alt="Répit Santé">
            <span>ESPACE GESTION</span>
        </a>
        <p class="sidebar-label">MENU PRINCIPAL</p>
        <nav class="sidebar-nav" aria-label="Administration">
            <a class="<?= (isset($_GET['page']) && $_GET['page'] === 'admin_dashboard') ? 'is-active' : '' ?>" href="?page=admin_dashboard"><span class="nav-icon">⌂</span> Tableau de bord</a>
            <a class="<?= in_array($_GET['page'] ?? '', array('events', 'event_create', 'event_edit', 'event_show'), true) ? 'is-active' : '' ?>" href="?page=events"><span class="nav-icon">▦</span> Événements</a>
            <a class="<?= in_array($_GET['page'] ?? '', array('sponsors', 'sponsor_create', 'sponsor_edit', 'sponsor_show'), true) ? 'is-active' : '' ?>" href="?page=sponsors"><span class="nav-icon">♡</span> Sponsors</a>
            <a href="?page=public_events"><span class="nav-icon">↗</span> Voir le site</a>
        </nav>
        <div class="sidebar-note">
            <span class="status-dot"></span>
            <span>Gestion des partenariats<br><strong>Module Événements</strong></span>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="sidebar-toggle" type="button" aria-expanded="false" aria-controls="admin-sidebar">☰ <span class="sr-only">Menu</span></button>
            <div class="topbar-title"><span>Répit Santé</span><span class="breadcrumb-divider">/</span><strong>Gestion des événements</strong></div>
            <a class="admin-site-link" href="?page=home">Retour au site <span aria-hidden="true">↗</span></a>
        </header>
        <main class="admin-content">
            <?php $flash = consumeFlash(); ?>
            <?php if ($flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>" role="status">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>
