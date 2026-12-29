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
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Integration/assets/css/phase2.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/interface.css') . '?v=' . filemtime(dirname(__DIR__, 2) . '/Views/assets/css/interface.css')) ?>">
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
        <script src="<?= e(assetUrl('Views/assets/js/home.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/home.js')) ?>" defer></script>
    <?php endif; ?>
    <script src="<?= e(assetUrl('Views/assets/js/rs-form-validate.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/rs-form-validate.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Views/assets/js/validation.js') . '?v=' . filemtime($validationScriptPath)) ?>" defer></script>
</head>
<body class="front-body<?= ($section ?? '') === 'messages' ? ' messages-page' : '' ?>">
    <header class="front-header<?= isset($account) ? ' rs-signed' : '' ?><?= ($section ?? '') === 'home' ? ' home-header' : '' ?>">
        <a class="wordmark front-brand" href="<?= e(url('home')) ?>">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="" width="58" height="54">
            <span>Répit <strong>Santé</strong></span>
        </a>
        <button type="button" class="rs-menu" aria-expanded="false" aria-controls="rs-nav" onclick="document.getElementById('rs-nav').classList.toggle('is-open')">Menu</button>
        <nav id="rs-nav" class="front-navigation<?= ($section ?? '') === 'home' ? ' home-navigation' : '' ?>" aria-label="Navigation principale">
            <?php if (($section ?? '') === 'home' && !isset($account)): ?>
                <a href="#home-top" aria-current="page">Accueil</a>
                <a href="#about">À propos</a>
                <a href="#services">Services</a>
                <a href="#parcours">Notre parcours</a>
                <a href="#contact">Contact</a>
                <a href="<?= e(url('login')) ?>">Connexion</a>
                <a class="button" href="<?= e(url('register')) ?>">Créer un compte</a>
            <?php elseif (isset($account)): ?>
                <a href="<?= e(url('home')) ?>">Accueil</a>
                <a href="<?= e(url('messages')) ?>"<?= ($section ?? '') === 'messages' ? ' aria-current="page"' : '' ?>>Messages</a>
                <a href="<?= e(url('dashboard')) ?>"<?= ($section ?? '') === 'profile' ? ' aria-current="page"' : '' ?>><?php require __DIR__ . '/../shared/avatar.php'; ?> Mon profil</a>
                <?php if ($account->getRole() === 'user'): ?>
                    <a href="<?= e(url('accueil')) ?>"<?= ($section ?? '') === 'appointments' ? ' aria-current="page"' : '' ?>>Rendez-vous</a>
                    <a href="<?= e(url('my-record')) ?>"<?= ($section ?? '') === 'medical' ? ' aria-current="page"' : '' ?>>Ma fiche</a>
                    <a href="<?= e(url('my-prescriptions')) ?>">Ordonnances</a>
                    <a href="Modules/ActivitiesComplaints/views/FrontOffice/messages.php">Réclamations</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'admin'): ?>
                    <a href="<?= e(url('admin')) ?>">Back Office</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'medecin'): ?>
                    <a href="<?= e(url('medical')) ?>">Espace médecin</a>
                <?php endif; ?>
                <?php if ($account->getRole() === 'responsable_service'): ?>
                    <a href="<?= e(url('service-space')) ?>">Espace service</a>
                <?php endif; ?>
                <a href="Modules/ActivitiesComplaints/views/FrontOffice/index.php">Activités</a>
                <a href="Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
                <a href="Modules/SponsorsEvents/index.php?page=public_sponsors">Sponsors</a>
                <a href="index.html">Articles</a>
                <a href="dons.html">Dons</a>
                <form class="inline-form" method="post" action="<?= e(url('logout')) ?>">
                    <?php require __DIR__ . '/csrf.php'; ?>
                    <button class="button button-outline front-logout" type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('home')) ?>">Accueil</a>
                <a href="Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
                <a href="Modules/SponsorsEvents/index.php?page=public_sponsors">Sponsors</a>
                <a href="Modules/ActivitiesComplaints/views/FrontOffice/index.php">Activités</a>
                <a href="index.html">Articles</a>
                <a href="dons.html">Dons</a>
                <a href="<?= e(url('login')) ?>">Connexion</a>
                <a class="button" href="<?= e(url('register')) ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="front-main<?= ($section ?? '') === 'home' ? ' home-main' : '' ?>">
        <?php if ($message !== null): ?>
            <p class="notice" role="status"><?= e($message) ?></p>
        <?php endif; ?>
        <?php if (($moduleAssets ?? '') === 'appointments' && ($account ?? null)?->getRole() === 'user'): ?>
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
            <div class="footer-links">
                <a href="#about">À propos</a>
                <a href="#services">Services</a>
                <a href="#parcours">Le parcours</a>
                <a href="#contact">Contact</a>
                <a href="Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
                <a href="index.html">Articles</a>
                <a href="dons.html">Dons de sang</a>
            </div>
            <p>© <?= date('Y') ?> Répit Santé · Photographies Pexels et Unsplash</p>
        </footer>
    <?php endif; ?>
    <?php if (isset($account)): ?>
        <button type="button" id="chat-btn" aria-label="Ouvrir l’assistant">💬</button>
        <div id="chat-box" data-csrf="<?= e(csrfToken()) ?>" data-url="<?= e(url('chatbot')) ?>" data-api-base="" role="dialog" aria-label="Assistant Répit Santé">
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
