<?php
$onDashboard = $section === 'dashboard';
$isMedicalDoctor = $account->getRole() === 'medecin';
$isService = $account->getRole() === 'responsable_service';
$searchAction = $section === 'medical' ? 'medical' : ($section === 'blocked-users' ? 'blocked-users' : 'users');
$medicalScriptPath = __DIR__ . '/../../Modules/Medical/views/assets/js/app.js';
$rsNavPrefix = '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Répit Santé</title>
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Integration/assets/css/modules.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Integration/assets/css/phase2.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/interface.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/unified-shell.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/unified-shell.css')) ?>">
    <script src="<?= e(assetUrl('Views/assets/js/dashboard.js')) ?>" defer></script>
    <?php if (($moduleAssets ?? '') !== 'appointments'): ?>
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
        <a class="sidebar-brand" href="<?= e(url($isService ? 'service-space' : ($isMedicalDoctor ? 'medical' : 'admin'))) ?>">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="Répit Santé — Un parcours médical coordonné, moins de déplacements" width="292" height="269">
        </a>
        <nav class="sidebar-nav" id="rs-nav" aria-label="<?= e($isMedicalDoctor ? 'Espace médecin' : ($isService ? 'Espace service' : 'Administration')) ?>">
            <?php require __DIR__ . '/../shared/sidebar-nav.php'; ?>
        </nav>
        <div class="rs-sidebar-footer">
            <div class="rs-sidebar-user">
                <?php require __DIR__ . '/../shared/avatar.php'; ?>
                <div class="rs-sidebar-user-meta">
                    <strong><?= e($account->getFullName()) ?></strong>
                    <span><?= e($account->roleLabel()) ?></span>
                </div>
            </div>
            <form method="post" action="<?= e(url('logout')) ?>" style="margin:0;">
                <?php require __DIR__ . '/csrf.php'; ?>
                <button type="submit" class="rs-sidebar-logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/></svg>
                    <span>Se déconnecter</span>
                </button>
            </form>
            <a class="rs-sidebar-home-link" href="<?= e(url('home')) ?>">← Retour à l’accueil</a>
        </div>
    </aside>
    <main class="admin-main">
        <header class="admin-header">
            <div class="page-heading">
                <span class="eyebrow" style="color:#f32972;font-size:11px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;display:block;margin-bottom:2px;"><?= e($isMedicalDoctor ? 'Espace Médecin' : ($isService ? 'Espace Service' : 'Administration')) ?></span>
                <h1><?= e($title) ?></h1>
                <p><?= $onDashboard ? 'Activité des services et des comptes.' : (in_array($section, ['medical', 'medical-records', 'prescriptions', 'medical-statistics'], true) ? 'Dossiers médicaux et prescriptions' : (in_array($section, ['planning', 'appointments', 'medecins', 'rendez-vous', 'calendar'], true) ? 'Créneaux et rendez-vous' : 'Gestion des comptes et des droits d’accès')) ?></p>
            </div>
            <div class="top-controls">
                <?php if (isset($query)): ?>
                    <form class="search" action="index.php" method="get" role="search">
                        <input type="hidden" name="action" value="<?= e($searchAction) ?>">
                        <button type="submit" aria-label="Lancer la recherche"><?php $icon('search'); ?></button>
                        <input type="search" name="q" aria-label="Rechercher" placeholder="Rechercher…" value="<?= e($query ?? '') ?>" maxlength="150">
                    </form>
                <?php endif; ?>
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
        <script>
        document.querySelectorAll('[data-open-chatbot]').forEach(el => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                document.getElementById('chat-btn')?.click();
            });
        });
        </script>
    <?php endif; ?>
</body>
</html>
