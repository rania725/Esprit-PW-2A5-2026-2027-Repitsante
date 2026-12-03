<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $frontTitles = ['home' => 'Accueil', 'my-record' => 'Ma fiche médicale', 'my-record-detail' => 'Détails de ma fiche médicale', 'my-prescriptions' => 'Mes ordonnances', 'my-prescription-detail' => 'Détails de l’ordonnance'];
    $currentPage = $_GET['page'] ?? 'home';
    ?>
    <title><?= e($frontTitles[$currentPage] ?? 'Répit Santé') ?> | Répit Santé</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="front-layout">
<header class="site-header">
    <a class="brand" href="<?= e(url('home')) ?>" aria-label="Répit Santé — accueil">
        <img src="assets/images/repit-sante-header.png" alt="Répit Santé, un parcours médical coordonné" class="brand-logo">
    </a>
    <nav class="top-nav" aria-label="Navigation principale">
        <a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Accueil</a>
        <?php if (($_SESSION['demo_role'] ?? '') === 'patient'): ?>
            <a class="<?= in_array($currentPage, ['my-record', 'my-record-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-record')) ?>">Ma fiche médicale</a>
            <a class="<?= in_array($currentPage, ['my-prescriptions', 'my-prescription-detail'], true) ? 'active' : '' ?>" href="<?= e(url('my-prescriptions')) ?>">Mes ordonnances</a>
        <?php endif; ?>
        <?php if (in_array($_SESSION['demo_role'] ?? '', ['admin', 'doctor'], true)): ?>
            <a href="<?= e(url('dashboard')) ?>">Back Office</a>
        <?php endif; ?>
    </nav>
    <?php if (!empty($_SESSION['demo_role'])): ?>
        <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="button button-outline button-small" type="submit">Quitter la démo</button>
        </form>
    <?php endif; ?>
</header>
<main class="page-container">
    <?php if ($success = flash('success')): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error = flash('error')): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <?php require $viewFile; ?>
</main>
<footer class="site-footer">Répit Santé · Module autonome de démonstration · Données fictives uniquement</footer>
</body>
</html>
