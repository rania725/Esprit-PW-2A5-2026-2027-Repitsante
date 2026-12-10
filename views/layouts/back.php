<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $currentPage = $_GET['page'] ?? '';
    $isDemoAdmin = ($_SESSION['demo_role'] ?? null) === 'admin';
    $workspaceTitle = $isDemoAdmin ? 'Espace Administrateur' : 'Espace Médecin';
    $workspaceRole = $isDemoAdmin ? 'Administrateur' : 'Médecin';
    $workspaceWelcome = $isDemoAdmin
        ? 'Bienvenue dans votre espace de gestion'
        : 'Bienvenue dans votre espace professionnel';
    $activePage = in_array($currentPage, ['dashboard'], true) ? 'dashboard'
        : (in_array($currentPage, ['records', 'record-detail', 'record-create', 'record-edit'], true) ? 'records'
        : (in_array($currentPage, ['prescriptions', 'prescription-detail', 'prescription-create', 'prescription-edit'], true) ? 'prescriptions'
        : ($currentPage === 'statistics' ? 'statistics' : '')));
    $pageTitles = ['dashboard' => 'Tableau de bord', 'records' => 'Fiches médicales', 'record-detail' => 'Fiche médicale', 'record-create' => 'Ajouter une fiche', 'record-edit' => 'Modifier une fiche', 'prescriptions' => 'Ordonnances', 'prescription-detail' => 'Ordonnance', 'prescription-create' => 'Ajouter une ordonnance', 'prescription-edit' => 'Modifier une ordonnance', 'statistics' => 'Statistiques'];
    ?>
    <title><?= e($pageTitles[$currentPage] ?? 'Gestion médicale') ?> | Répit Santé</title>
    <link rel="stylesheet" href="views/assets/css/app.css?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <script src="views/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>" defer></script>
</head>
<body class="back-layout">
<header class="admin-header workspace-header">
    <a class="brand" href="<?= e(url('dashboard')) ?>" aria-label="Répit Santé">
        <img src="views/assets/img/repit-sante-header.png" alt="Répit Santé" class="brand-logo">
    </a>
    <div class="workspace-header-card">
        <div class="workspace-heading">
            <span class="workspace-title-icon" aria-hidden="true">
                <?php if ($isDemoAdmin): ?>
                    <svg width="38" height="38" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m24 5 15 7v10c0 10-6 17-15 21C15 39 9 32 9 22V12l15-7Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="m18 24 4 4 8-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <?php else: ?>
                    <svg width="38" height="38" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 8v10a8 8 0 0 0 16 0V8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="12" cy="9" r="3" stroke="currentColor" stroke-width="3"/><circle cx="34" cy="9" r="3" stroke="currentColor" stroke-width="3"/><path d="M23 26v4a8 8 0 0 0 16 0v-4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="39" cy="23" r="3" stroke="currentColor" stroke-width="3"/></svg>
                <?php endif; ?>
            </span>
            <div class="workspace-heading-copy">
                <h1><?= e($workspaceTitle) ?></h1>
                <p><?= e($workspaceWelcome) ?></p>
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
                    <strong><?= e($workspaceRole) ?></strong>
                    <span class="workspace-connected"><span></span>Connecté</span>
                </span>
            </div>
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
<div class="admin-shell">
    <aside class="sidebar">
        <p class="sidebar-caption"><?= $isDemoAdmin ? 'ADMINISTRATION' : 'GESTION MÉDICALE' ?></p>
        <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>">◫ &nbsp; Tableau de bord</a>
        <?php if (!$isDemoAdmin): ?>
            <a class="<?= $activePage === 'records' ? 'active' : '' ?>" href="<?= e(url('records')) ?>">▤ &nbsp; Fiches médicales</a>
            <a class="<?= $activePage === 'prescriptions' ? 'active' : '' ?>" href="<?= e(url('prescriptions')) ?>">▧ &nbsp; Ordonnances</a>
            <a class="<?= $activePage === 'statistics' ? 'active' : '' ?>" href="<?= e(url('statistics')) ?>">▥ &nbsp; Statistiques</a>
        <?php endif; ?>
        <div class="sidebar-bottom"><a href="<?= e(url('home')) ?>">← Retour à l’accueil</a></div>
    </aside>
    <main class="admin-content">
        <?php if ($success = flash('success')): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error = flash('error')): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
        <?php require $viewFile; ?>
    </main>
</div>
<footer class="site-footer">Répit Santé · <?= $isDemoAdmin ? 'Accès technique sans consultation des données médicales' : 'Accès de démonstration réservé au médecin' ?></footer>
</body>
</html>
