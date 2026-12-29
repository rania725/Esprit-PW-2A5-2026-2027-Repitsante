<?php
$onDashboard = $section === 'dashboard';
$isMedicalDoctor = $account->getRole() === 'medecin';
$searchAction = $section === 'medical' ? 'medical' : ($section === 'blocked-users' ? 'blocked-users' : 'users');
$medicalScriptPath = __DIR__ . '/../../Modules/Medical/views/assets/js/app.js';
$navigation = $isMedicalDoctor ? [
    ['route', 'Coordination médicale', url('medical'), $section === 'medical'],
    ['users', 'Fiches médicales', url('records'), $section === 'medical-records'],
    ['layers', 'Ordonnances', url('prescriptions'), $section === 'prescriptions'],
    ['layers', 'Statistiques médicales', url('medical-statistics'), $section === 'medical-statistics'],
    ['calendar', 'Calendrier', url('calendrier'), $section === 'calendar'],
    ['calendar', 'Événements', url('public-events'), false],
    ['grid', 'Articles', url('articles-page'), false],
] : [
    ['grid', 'Tableau de bord', url('admin'), $section === 'dashboard'],
    ['users', 'Gestion des utilisateurs', url('users'), in_array($section, ['users', 'user-create', 'user-edit', 'user-details'], true)],
    ['plus', 'Ajouter un utilisateur', url('user-create'), $section === 'user-create'],
    ['layers', 'Statistiques', url('statistics'), $section === 'statistics'],
    ['lock', 'Utilisateurs bloqués', url('blocked-users'), $section === 'blocked-users'],
    ['user', 'Comptes & Notifications', 'admin/comptes.html', false],
    ['calendar', 'Suivi des rendez-vous', url('admin_planning'), $section === 'planning'],
    ['calendar', 'Créneaux', url('admin_creneaux'), $section === 'appointments'],
    ['user', 'Médecins', url('admin_medecins'), $section === 'medecins'],
    ['calendar', 'Rendez-vous', url('admin_rdv'), $section === 'rendez-vous'],
    ['calendar', 'Calendrier', url('calendrier'), $section === 'calendar'],
    ['route', 'Coordination médicale', url('admin-medical'), $section === 'medical'],
    ['calendar', 'Sponsors & Événements', url('admin-events'), false],
    ['layers', 'Activités & Réclamations', url('service-space'), false],
    ['grid', 'Articles & Commentaires', 'admin/index.html', false],
    ['plus', 'Dons de sang', 'admin/dons.html', false],
    ['user', 'Profil administrateur', url('admin-profile'), $section === 'admin-profile'],
    ['settings', 'Paramètres', url('admin-settings'), $section === 'settings'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Répit Santé</title>
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Integration/assets/css/modules.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/repit-theme.css')) ?>">
    <script src="<?= e(assetUrl('Views/assets/js/dashboard.js')) ?>" defer></script>
<?php if ($moduleAssets !== 'appointments'): ?>
    <script src="<?= e(assetUrl('Views/assets/js/validation.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if (($moduleAssets ?? '') === 'appointments'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('Modules/Appointments/repitsante/assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../../Modules/Appointments/repitsante/assets/css/style.css')) ?>">
        <script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/validation.js')) ?>" defer></script>
    <?php elseif (($moduleAssets ?? '') === 'medical'): ?>
        <script src="<?= e(assetUrl('Modules/Medical/views/assets/js/app.js') . '?v=' . filemtime($medicalScriptPath)) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="admin-body">
    <aside class="sidebar">
        <a class="sidebar-brand" href="<?= e(url($isMedicalDoctor ? 'medical' : 'admin')) ?>">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="Répit Santé — Un parcours médical coordonné, moins de déplacements" width="292" height="269">
        </a>
        <nav class="sidebar-nav" aria-label="<?= $isMedicalDoctor ? 'Espace médical' : 'Back Office' ?>">
            <?php foreach ($navigation as [$symbol, $label, $href, $active]): ?>
                <a href="<?= e($href) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <?php $icon($symbol); ?><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <img class="sidebar-hospital" src="<?= e(assetUrl('Views/assets/img/hopital.png')) ?>" alt="" width="311" height="209">
    </aside>
    <main class="admin-main">
        <header class="admin-header">
            <div class="page-heading">
                <h1><?= e($title) ?></h1>
                <p><?= $onDashboard ? 'Vue générale et suivi des utilisateurs' : (in_array($section, ['medical', 'medical-records', 'prescriptions', 'medical-statistics'], true) ? 'Dossiers médicaux et prescriptions' : (in_array($section, ['planning', 'appointments', 'medecins', 'rendez-vous', 'calendar'], true) ? 'Créneaux et rendez-vous' : 'Gestion des comptes et des droits d’accès')) ?></p>
            </div>
            <div class="top-controls">
                <?php if (isset($query)): ?>
                    <form class="search" action="index.php" method="get" role="search">
                        <input type="hidden" name="action" value="<?= e($searchAction) ?>">
                        <button type="submit" aria-label="Lancer la recherche"><?php $icon('search'); ?></button>
                        <input type="search" name="q" aria-label="<?= $onDashboard ? 'Rechercher un parcours médical' : 'Rechercher un utilisateur' ?>" placeholder="<?= $onDashboard ? 'Rechercher un parcours médical…' : 'Rechercher un utilisateur…' ?>" value="<?= e($query ?? '') ?>" maxlength="150">
                    </form>
                <?php endif; ?>
                <details class="account-menu">
                    <summary>
                        <img src="<?= e(assetUrl('Views/assets/img/avatar.png')) ?>" alt="" width="58" height="58">
                        <span><?= e($account->getFullName()) ?></span>
                        <?php $icon('down'); ?>
                    </summary>
                    <div class="account-dropdown">
                        <strong><?= e($account->getUsername()) ?></strong>
                        <a href="<?= e(url('dashboard')) ?>">Mon espace</a>
                        <form method="post" action="<?= e(url('logout')) ?>">
                            <?php require __DIR__ . '/csrf.php'; ?>
                            <button type="submit">Se déconnecter</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>
        <?php if ($message !== null): ?>
            <p class="notice" role="status"><?= e($message) ?></p>
        <?php endif; ?>
        <?= $content ?>
    </main>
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
