<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Répit Santé</title>
    <?php
    $stylePath = __DIR__ . '/../assets/css/style.css';
    $validationScriptPath = __DIR__ . '/../assets/js/validation.js';
    $medicalScriptPath = __DIR__ . '/../../Modules/Medical/views/assets/js/app.js';
    ?>
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/style.css') . '?v=' . filemtime($stylePath)) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Integration/assets/css/modules.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/repit-theme.css')) ?>">
<?php if ($moduleAssets !== 'appointments'): ?>
    <script src="<?= e(assetUrl('Views/assets/js/validation.js') . '?v=' . filemtime($validationScriptPath)) ?>" defer></script>
    <?php endif; ?>
    <?php if (($moduleAssets ?? '') === 'appointments'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('Modules/Appointments/repitsante/assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../../Modules/Appointments/repitsante/assets/css/style.css')) ?>">
        <script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/validation.js')) ?>" defer></script>
    <?php elseif (($moduleAssets ?? '') === 'medical'): ?>
        <script src="<?= e(assetUrl('Modules/Medical/views/assets/js/app.js') . '?v=' . filemtime($medicalScriptPath)) ?>" defer></script>
    <?php endif; ?>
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
                <a href="<?= e(url('public-events')) ?>">Événements</a>
                <a href="<?= e(url('activites-page')) ?>">Activités</a>
                <a href="<?= e(url('articles-page')) ?>">Articles</a>
                <a href="<?= e(url('dons-page')) ?>">Dons</a>
                <a href="<?= e(url('dashboard')) ?>"<?= ($section ?? '') === 'profile' ? ' aria-current="page"' : '' ?>>Mon profil</a>
                <?php if ($account->getRole() === 'user'): ?>
                    <a href="<?= e(url('accueil')) ?>"<?= ($section ?? '') === 'appointments' ? ' aria-current="page"' : '' ?>>Rendez-vous</a>
                    <a href="<?= e(url('my-record')) ?>"<?= ($section ?? '') === 'medical' ? ' aria-current="page"' : '' ?>>Ma fiche</a>
                    <a href="<?= e(url('my-prescriptions')) ?>">Ordonnances</a>
                    <a href="<?= e(url('reclamations-page')) ?>">Réclamations</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'responsable_service'): ?>
                    <a href="<?= e(url('service-space')) ?>">Espace service</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'admin'): ?>
                    <a href="<?= e(url('admin')) ?>">Back Office</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'medecin'): ?>
                    <a href="<?= e(url('medical')) ?>">Espace médecin</a>
                <?php endif; ?>
                <form class="inline-form" method="post" action="<?= e(url('logout')) ?>">
                    <?php require __DIR__ . '/csrf.php'; ?>
                    <button class="button button-outline front-logout" type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('public-events')) ?>">Événements</a>
                <a href="<?= e(url('activites-page')) ?>">Activités</a>
                <a href="<?= e(url('articles-page')) ?>">Articles</a>
                <a href="<?= e(url('dons-page')) ?>">Dons</a>
                <a href="<?= e(url('login')) ?>">Connexion</a>
                <a class="button" href="<?= e(url('register')) ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="front-main<?= ($section ?? '') === 'home' ? ' home-main' : '' ?>">
        <?php if ($message !== null): ?>
            <p class="notice" role="status"><?= e($message) ?></p>
        <?php endif; ?>
        <?php if ($moduleAssets === 'appointments' && ($account ?? null)?->getRole() === 'user'): ?>
            <nav class="module-appointments" aria-label="Rendez-vous">
                <div class="actions">
                    <?php foreach (['accueil' => 'Créneaux disponibles', 'mes_rdv' => 'Mes rendez-vous', 'calendrier' => 'Calendrier'] as $route => $label): ?>
                        <a class="btn btn-sm<?= requestText($_GET, 'action') === $route ? '' : ' btn-outline' ?>" href="<?= e(url($route)) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </nav>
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
    <?php if (isset($account)): ?>
        <button type="button" id="chat-btn" aria-label="Ouvrir l’assistant">💬</button>
        <div id="chat-box" data-csrf="<?= e(csrfToken()) ?>" data-url="<?= e(url('chatbot')) ?>" role="dialog" aria-label="Assistant Répit Santé">
            <div class="chat-head">Assistant Répit Santé</div>
            <div class="chat-log" id="chat-log"></div>
            <div class="chat-sug" id="chat-sug">
                <button type="button">Créneaux libres</button>
                <button type="button">Médecins</button>
                <button type="button">Comment réserver ?</button>
                <button type="button">Horaires</button>
            </div>
            <form class="chat-form" id="chat-form" autocomplete="off">
                <input type="text" id="chat-input" maxlength="200" placeholder="Votre question…">
                <button type="submit">Envoyer</button>
            </form>
        </div>
        <script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/chatbot.js')) ?>" defer></script>
    <?php endif; ?>
</body>
</html>
