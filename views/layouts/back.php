<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $currentPage = $_GET['page'] ?? '';
    $isDemoAdmin = ($_SESSION['demo_role'] ?? null) === 'admin';
    $workspaceTitle = $isDemoAdmin ? 'Espace Administrateur' : 'Espace Médecin';
    $activePage = in_array($currentPage, ['dashboard'], true) ? 'dashboard'
        : (in_array($currentPage, ['records', 'record-detail', 'record-create', 'record-edit'], true) ? 'records'
        : (in_array($currentPage, ['prescriptions', 'prescription-detail', 'prescription-create', 'prescription-edit'], true) ? 'prescriptions'
        : ($currentPage === 'statistics' ? 'statistics' : '')));
    $pageTitles = ['dashboard' => 'Tableau de bord', 'records' => 'Fiches médicales', 'record-detail' => 'Fiche médicale', 'record-create' => 'Ajouter une fiche', 'record-edit' => 'Modifier une fiche', 'prescriptions' => 'Ordonnances', 'prescription-detail' => 'Ordonnance', 'prescription-create' => 'Ajouter une ordonnance', 'prescription-edit' => 'Modifier une ordonnance', 'statistics' => 'Statistiques'];
    ?>
    <title><?= e($pageTitles[$currentPage] ?? 'Gestion médicale') ?> | Répit Santé</title>
    <link rel="stylesheet" href="views/assets/css/app.css?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <link rel="stylesheet" href="views/assets/vendor/sweetalert2/sweetalert2.min.css?v=<?= filemtime(__DIR__ . '/../assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <script src="views/assets/vendor/sweetalert2/sweetalert2.all.min.js?v=<?= filemtime(__DIR__ . '/../assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>" defer></script>
    <script src="views/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>" defer></script>
</head>
<body class="back-layout">
<div class="admin-shell">
    <aside class="sidebar">
        <a class="sidebar-brand" href="<?= e(url('dashboard')) ?>" aria-label="Répit Santé">
            <img src="views/assets/img/repit-sante-logo.png" alt="Répit Santé, un parcours médical coordonné, moins de déplacements" class="sidebar-brand-logo">
        </a>
        <nav class="sidebar-navigation" id="workspace-nav" aria-label="Navigation principale">
            <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>" aria-label="Tableau de bord" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
                <span class="sidebar-navigation-label">Tableau de bord</span>
            </a>
            <?php if (!$isDemoAdmin): ?>
                <a class="<?= $activePage === 'records' ? 'active' : '' ?>" href="<?= e(url('records')) ?>" aria-label="Fiches médicales" <?= $activePage === 'records' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h8l4 4v14H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M15 3v5h5M8 13h8M8 17h8"/></svg>
                    <span class="sidebar-navigation-label">Fiches médicales</span>
                </a>
                <a class="<?= $activePage === 'prescriptions' ? 'active' : '' ?>" href="<?= e(url('prescriptions')) ?>" aria-label="Ordonnances" <?= $activePage === 'prescriptions' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/></svg>
                    <span class="sidebar-navigation-label">Ordonnances</span>
                </a>
                <a class="<?= $activePage === 'statistics' ? 'active' : '' ?>" href="<?= e(url('statistics')) ?>" aria-label="Statistiques" <?= $activePage === 'statistics' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V11m5 9V5m5 15v-7m5 7V8M2 21h20"/></svg>
                    <span class="sidebar-navigation-label">Statistiques</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-divider" aria-hidden="true"></div>
        <div class="sidebar-account">
            <div class="workspace-profile">
                <span class="workspace-avatar" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="15" r="8" stroke="currentColor" stroke-width="3"/><path d="M9 42v-4a15 15 0 0 1 30 0v4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </span>
                <span class="workspace-profile-copy">
                    <strong><?= e($workspaceTitle) ?></strong>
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
            <a href="<?= e(url('home')) ?>">← Retour à l’accueil</a>
        </div>
    </aside>
    <main class="admin-content">
        <div class="toast-stack" aria-live="polite" aria-relevant="additions text">
            <?php if ($success = flash('success')): ?><div class="notice notice-success toast" role="status"><span><?= e($success) ?></span><button type="button" class="toast-dismiss" aria-label="Fermer la notification">×</button></div><?php endif; ?>
            <?php if ($error = flash('error')): ?><div class="notice notice-error toast" role="alert"><span><?= e($error) ?></span><button type="button" class="toast-dismiss" aria-label="Fermer la notification">×</button></div><?php endif; ?>
        </div>
        <?php require $viewFile; ?>
    </main>
</div>
<button class="scroll-top" type="button" data-scroll-top aria-label="Revenir en haut de page" title="Revenir en haut de page">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14 6-6 6 6M12 8v12"/></svg>
</button>
<footer class="site-footer">Répit Santé · <?= $isDemoAdmin ? 'Accès technique sans consultation des données médicales' : 'Accès de démonstration réservé au médecin' ?></footer>
</body>
</html>
