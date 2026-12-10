<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $frontTitles = ['home' => 'Accueil', 'my-record' => 'Ma fiche médicale', 'my-record-detail' => 'Détails de ma fiche médicale', 'my-prescriptions' => 'Mes ordonnances', 'my-prescription-detail' => 'Détails de l’ordonnance'];
    $currentPage = $_GET['page'] ?? 'home';
    $isDemoPatient = ($_SESSION['demo_role'] ?? null) === 'patient';
    ?>
    <title><?= e($frontTitles[$currentPage] ?? 'Répit Santé') ?> | Répit Santé</title>
    <link rel="stylesheet" href="views/assets/css/app.css?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <script src="views/assets/js/app.js" defer></script>
</head>
<body class="front-layout">
<?php if ($isDemoPatient): ?>
<header class="site-header workspace-header">
    <a class="brand" href="<?= e(url('home')) ?>" aria-label="Répit Santé — accueil">
        <img src="views/assets/img/repit-sante-header.png" alt="Répit Santé, un parcours médical coordonné" class="brand-logo">
    </a>
    <div class="workspace-header-card">
        <div class="workspace-heading">
            <span class="workspace-title-icon" aria-hidden="true">
                <svg width="38" height="38" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18 5h12v10H18zM12 17h24v25H12z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M24 23v13M17.5 29.5h13" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </span>
            <div class="workspace-heading-copy">
                <h1>Espace Patient</h1>
                <p>Bienvenue dans votre espace santé</p>
            </div>
            <span class="workspace-notification" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        </div>
        <div class="workspace-divider"></div>
        <div class="workspace-account">
            <div class="workspace-profile">
                <span class="workspace-avatar" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="15" r="8" stroke="currentColor" stroke-width="3"/><path d="M9 42v-4a15 15 0 0 1 30 0v4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </span>
                <span class="workspace-profile-copy">
                    <strong>Patient</strong>
                    <span class="workspace-connected"><span></span>Connecté</span>
                </span>
            </div>
            <nav class="workspace-nav" aria-label="Navigation patient">
                <a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Accueil</a>
                <a class="<?= in_array($currentPage, ['my-record', 'my-record-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-record')) ?>">Ma fiche médicale</a>
                <a class="<?= in_array($currentPage, ['my-prescriptions', 'my-prescription-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-prescriptions')) ?>">Mes ordonnances</a>
            </nav>
            <form method="post" action="<?= e(url('logout')) ?>" class="workspace-logout-form">
                <?= csrf_field() ?>
                <button class="workspace-logout" type="submit">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Déconnexion
                </button>
            </form>
        </div>
    </div>
</header>
<?php else: ?>
<header class="site-header">
    <a class="brand" href="<?= e(url('home')) ?>" aria-label="Répit Santé — accueil">
        <img src="views/assets/img/repit-sante-header.png" alt="Répit Santé, un parcours médical coordonné" class="brand-logo">
    </a>
    <nav class="top-nav" aria-label="Navigation principale">
        <a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Accueil</a>
        <?php if (in_array($_SESSION['demo_role'] ?? '', ['admin', 'doctor'], true)): ?>
            <a href="<?= e(url('dashboard')) ?>"><?= $currentPage === 'home' ? 'Espace professionnel' : 'Back Office' ?></a>
        <?php endif; ?>
    </nav>
    <?php if (!empty($_SESSION['demo_role'])): ?>
        <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="button button-outline button-small" type="submit">Quitter la démo</button>
        </form>
    <?php endif; ?>
</header>
<?php endif; ?>
<main class="page-container">
    <?php if ($success = flash('success')): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error = flash('error')): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <?php require $viewFile; ?>
</main>
<footer class="site-footer">Répit Santé · Module autonome de démonstration · Données fictives uniquement</footer>
</body>
</html>
