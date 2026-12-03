<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $currentPage = $_GET['page'] ?? '';
    $isDemoAdmin = ($_SESSION['demo_role'] ?? null) === 'admin';
    $activePage = in_array($currentPage, ['dashboard'], true) ? 'dashboard'
        : (in_array($currentPage, ['records', 'record-detail', 'record-create', 'record-edit'], true) ? 'records'
        : (in_array($currentPage, ['prescriptions', 'prescription-detail', 'prescription-create', 'prescription-edit'], true) ? 'prescriptions'
        : ($currentPage === 'statistics' ? 'statistics' : '')));
    $pageTitles = ['dashboard' => 'Tableau de bord', 'records' => 'Fiches médicales', 'record-detail' => 'Fiche médicale', 'record-create' => 'Ajouter une fiche', 'record-edit' => 'Modifier une fiche', 'prescriptions' => 'Ordonnances', 'prescription-detail' => 'Ordonnance', 'prescription-create' => 'Ajouter une ordonnance', 'prescription-edit' => 'Modifier une ordonnance', 'statistics' => 'Statistiques'];
    ?>
    <title><?= e($pageTitles[$currentPage] ?? 'Gestion médicale') ?> | Répit Santé</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="back-layout">
<header class="admin-header">
    <a class="brand" href="<?= e(url('dashboard')) ?>" aria-label="Répit Santé — Back Office">
        <img src="assets/images/repit-sante-header.png" alt="Répit Santé" class="brand-logo">
        <span class="admin-label"><?= $isDemoAdmin ? 'Espace Admin' : 'Espace Médecin' ?></span>
    </a>
    <div class="admin-actions">
        <span class="role-badge"><?= $isDemoAdmin ? 'Session Admin de démonstration' : 'Session Médecin de démonstration' ?></span>
        <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="button button-outline button-small" type="submit">Quitter</button></form>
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
