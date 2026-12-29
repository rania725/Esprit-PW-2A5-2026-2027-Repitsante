<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $frontTitles = ['home' => 'Accueil', 'my-record' => 'Ma fiche médicale', 'my-record-detail' => 'Détails de ma fiche médicale', 'my-prescriptions' => 'Mes ordonnances', 'my-prescription-detail' => 'Détails de l’ordonnance'];
    $currentPage = $_GET['action'] ?? 'home';
    $isPatient = ($_SESSION['role'] ?? null) === 'user';
    ?>
    <title><?= e($frontTitles[$currentPage] ?? 'Répit Santé') ?> | Répit Santé</title>
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Medical/views/assets/css/app.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Medical/views/assets/vendor/sweetalert2/sweetalert2.min.css') . '?v=' . filemtime(__DIR__ . '/../assets/vendor/sweetalert2/sweetalert2.min.css')) ?>">
    <script src="<?= e(assetUrl('Modules/Medical/views/assets/vendor/sweetalert2/sweetalert2.all.min.js') . '?v=' . filemtime(__DIR__ . '/../assets/vendor/sweetalert2/sweetalert2.all.min.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Modules/Medical/views/assets/js/app.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/app.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Views/assets/js/rs-form-validate.js') . '?v=' . filemtime(dirname(__DIR__, 4) . '/Views/assets/js/rs-form-validate.js')) ?>" defer></script>
</head>
<body class="front-layout">
<?php if ($isPatient): ?>
<div class="admin-shell patient-shell">
    <aside class="sidebar">
        <a class="sidebar-brand" href="<?= e(url('home')) ?>" aria-label="Répit Santé — accueil">
            <img src="<?= e(assetUrl('Modules/Medical/views/assets/img/repit-sante-logo.png')) ?>" alt="Répit Santé, un parcours médical coordonné, moins de déplacements" class="sidebar-brand-logo">
        </a>
        <nav class="sidebar-navigation" id="workspace-nav" aria-label="Navigation patient">
            <a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>" aria-label="Accueil" <?= $currentPage === 'home' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1Z"/></svg>
                <span class="sidebar-navigation-label">Accueil</span>
            </a>
            <a class="<?= in_array($currentPage, ['my-record', 'my-record-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-record')) ?>" aria-label="Ma fiche médicale" <?= in_array($currentPage, ['my-record', 'my-record-detail'], true) ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h8l4 4v14H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M15 3v5h5M8 13h8M8 17h8"/></svg>
                <span class="sidebar-navigation-label">Ma fiche médicale</span>
            </a>
            <a class="<?= in_array($currentPage, ['my-prescriptions', 'my-prescription-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-prescriptions')) ?>" aria-label="Mes ordonnances" <?= in_array($currentPage, ['my-prescriptions', 'my-prescription-detail'], true) ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/></svg>
                <span class="sidebar-navigation-label">Mes ordonnances</span>
            </a>
            <a href="<?= e(url('dashboard')) ?>" aria-label="Mon profil"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span class="sidebar-navigation-label">Mon profil</span></a>
            <a href="<?= e(url('accueil')) ?>" aria-label="Rendez-vous"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg><span class="sidebar-navigation-label">Rendez-vous</span></a>
        </nav>
        <div class="sidebar-divider" aria-hidden="true"></div>
        <div class="sidebar-account">
            <div class="workspace-profile">
                <span class="workspace-avatar" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="15" r="8" stroke="currentColor" stroke-width="3"/><path d="M9 42v-4a15 15 0 0 1 30 0v4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </span>
                <span class="workspace-profile-copy">
                    <strong>Espace Patient</strong>
                    <span class="workspace-connected"><span></span>Connecté</span>
                </span>
            </div>
            <form method="post" action="<?= e(url('logout')) ?>" class="workspace-logout-form">
                <?= csrf_field() ?>
                <button class="workspace-logout" type="submit">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="sidebar-logout-label">Se déconnecter</span>
                </button>
            </form>
        </div>
        <div class="sidebar-bottom">
            <button class="sidebar-control sidebar-toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-controls="workspace-nav" aria-label="Réduire la barre latérale">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5-7 7 7 7M20 5l-7 7 7 7"/></svg>
                <span class="sidebar-control-label">Réduire le menu</span>
            </button>
            <button class="sidebar-control theme-toggle" type="button" data-theme-toggle aria-label="Activer le mode sombre">
                <svg class="theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                <svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                <span class="theme-toggle-label">Mode sombre</span>
            </button>
        </div>
    </aside>
    <main class="admin-content">
<?php else: ?>
<header class="site-header">
    <a class="brand" href="<?= e(url('home')) ?>" aria-label="Répit Santé — accueil">
        <img src="<?= e(assetUrl('Modules/Medical/views/assets/img/repit-sante-logo.png')) ?>" alt="Répit Santé, un parcours médical coordonné, moins de déplacements" class="brand-logo">
    </a>
    <nav class="top-nav" aria-label="Navigation principale">
        <a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Accueil</a>
        <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'medecin'], true)): ?>
            <a href="<?= e(url('medical')) ?>"><?= $currentPage === 'home' ? 'Espace professionnel' : 'Back Office' ?></a>
        <?php endif; ?>
    </nav>
    <button class="header-theme-toggle" type="button" data-theme-toggle aria-label="Activer le mode sombre">
        <svg class="theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
        <svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
        <span class="theme-toggle-label">Mode sombre</span>
    </button>
    <?php if (AuthController::isAuthenticated()): ?>
        <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="button button-outline button-small" type="submit">Se déconnecter</button>
        </form>
    <?php endif; ?>
</header>
<main class="page-container">
<?php endif; ?>
    <div class="toast-stack" aria-live="polite" aria-relevant="additions text">
        <?php if ($success = flash('success')): ?><div class="notice notice-success toast" role="status"><span><?= e($success) ?></span><button type="button" class="toast-dismiss" aria-label="Fermer la notification">×</button></div><?php endif; ?>
        <?php if ($error = flash('error')): ?><div class="notice notice-error toast" role="alert"><span><?= e($error) ?></span><button type="button" class="toast-dismiss" aria-label="Fermer la notification">×</button></div><?php endif; ?>
    </div>
    <?php require $viewFile; ?>
</main>
<?php if ($isPatient): ?></div><?php endif; ?>
<button class="scroll-top" type="button" data-scroll-top aria-label="Revenir en haut de page" title="Revenir en haut de page">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14 6-6 6 6M12 8v12"/></svg>
</button>
<?php if ($isPatient): ?>
<button type="button" id="chat-btn" aria-label="Ouvrir l’assistant Répit Santé" title="Assistant Répit Santé">💬</button>
<div id="chat-box" data-csrf="<?= e(csrfToken()) ?>" data-url="<?= e(url('chatbot')) ?>" data-api-base="" data-role="user" role="dialog" aria-label="Assistant Répit Santé">
    <div class="chat-head">
        <div class="chat-head-title">
            <span class="chat-head-avatar" aria-hidden="true">🤖</span>
            <div>
                Assistant Répit Santé
                <span class="chat-head-sub">Aide instantanée · RDV, dons, articles</span>
            </div>
        </div>
        <div class="chat-head-actions">
            <button type="button" id="chat-clear" title="Nouvelle conversation" aria-label="Nouvelle conversation">🗑</button>
            <button type="button" id="chat-close" title="Fermer" aria-label="Fermer">✕</button>
        </div>
    </div>
    <div class="chat-log" id="chat-log"></div>
    <div class="chat-sug" id="chat-sug">
        <button type="button">Créneaux libres</button>
        <button type="button">Médecins</button>
        <button type="button">Dons de sang</button>
        <button type="button">Articles</button>
    </div>
    <form class="chat-form" id="chat-form" autocomplete="off">
        <input type="text" id="chat-input" maxlength="200" placeholder="Posez votre question…">
        <button type="submit">Envoyer</button>
    </form>
</div>
<script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/chatbot.js') . '?v=' . filemtime(dirname(__DIR__, 4) . '/Modules/Appointments/repitsante/assets/js/chatbot.js')) ?>" defer></script>
<?php endif; ?>
<footer class="site-footer">Répit Santé</footer>
</body>
</html>
