<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Répit Santé</title>
    <?php
    $stylePath = __DIR__ . '/../assets/css/style.css';
    $validationScriptPath = __DIR__ . '/../assets/js/validation.js';
    ?>
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/style.css') . '?v=' . filemtime($stylePath)) ?>">
    <script src="<?= e(assetUrl('Views/assets/js/validation.js') . '?v=' . filemtime($validationScriptPath)) ?>" defer></script>
    <?php if (($section ?? '') === 'messages'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/messaging.css')) ?>">
    <?php endif; ?>
    <?php if (($section ?? '') === 'profile'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/profile.css')) ?>">
    <?php endif; ?>
    <?php if (($section ?? '') === 'home'): ?>
        <?php $homeScriptPath = __DIR__ . '/../assets/js/home.js'; ?>
        <script src="<?= e(assetUrl('Views/assets/js/home.js') . '?v=' . filemtime($homeScriptPath)) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="front-body<?= ($section ?? '') === 'messages' ? ' messages-page' : '' ?>">
    <header class="front-header<?= ($section ?? '') === 'home' ? ' home-header' : '' ?>">
        <a class="wordmark front-brand" href="<?= e(url('home')) ?>">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="" width="58" height="54">
            <span>Répit <strong>Santé</strong></span>
        </a>
        <nav class="front-navigation<?= ($section ?? '') === 'home' ? ' home-navigation' : '' ?>" aria-label="Navigation principale">
            <?php if (($section ?? '') === 'home'): ?>
                <a href="#home-top" aria-current="page">Accueil</a>
                <a href="#about">À propos</a>
                <a href="#services">Services</a>
                <a href="#parcours">Parcours</a>
                <a href="#contact">Contact</a>
            <?php endif; ?>
            <?php if (isset($account)): ?>
                <?php if (($section ?? '') !== 'home'): ?>
                    <a href="<?= e(url('home')) ?>"<?= ($section ?? '') === 'home' ? ' aria-current="page"' : '' ?>>Accueil</a>
                <?php endif; ?>
                <a href="<?= e(url('messages')) ?>"<?= ($section ?? '') === 'messages' ? ' aria-current="page"' : '' ?>>Messages</a>
                <span class="front-nav-disabled" aria-disabled="true">Notifications</span>
                <a href="<?= e(url('dashboard')) ?>"<?= ($section ?? '') === 'profile' ? ' aria-current="page"' : '' ?>>Mon profil</a>
                <?php if ($account->getRole() === 'admin'): ?>
                    <a href="<?= e(url('admin')) ?>">Back Office</a>
                <?php endif; ?>
                <form class="inline-form" method="post" action="<?= e(url('logout')) ?>">
                    <?php require __DIR__ . '/csrf.php'; ?>
                    <button class="button button-outline front-logout" type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>">Connexion</a>
                <a class="button" href="<?= e(url('register')) ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="front-main<?= ($section ?? '') === 'home' ? ' home-main' : '' ?>">
        <?php if ($message !== null): ?>
            <p class="notice" role="status"><?= e($message) ?></p>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <?php if (($section ?? '') === 'home'): ?>
        <footer class="home-footer">
            <a class="home-footer-brand" href="<?= e(url('home')) ?>">
                <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="" width="44" height="41">
                <span>Répit <strong>Santé</strong></span>
            </a>
            <nav aria-label="Liens de pied de page">
                <a href="#about">À propos</a>
                <a href="#services">Services</a>
                <a href="#parcours">Le parcours</a>
                <a href="#contact">Contact</a>
            </nav>
            <p>© <?= date('Y') ?> Répit Santé · Photographies Pexels et Unsplash</p>
        </footer>
    <?php endif; ?>
</body>
</html>
