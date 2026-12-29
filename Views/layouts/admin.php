<?php
$onDashboard = $section === 'dashboard';
$isMedicalDoctor = $account->getRole() === 'medecin';
$isService = $account->getRole() === 'responsable_service';
$currentAction = (string) ($_GET['action'] ?? $section);
$searchAction = $section === 'medical' ? 'medical' : ($section === 'blocked-users' ? 'blocked-users' : 'users');
$medicalScriptPath = __DIR__ . '/../../Modules/Medical/views/assets/js/app.js';
$rsNavPrefix = '';

// En-tête dynamique adapté au contenu réel de chaque page et au rôle connecté
$defaultRoleEyebrow = match ($account->getRole()) {
    'admin' => 'Administration',
    'medecin' => 'Espace Médecin',
    'responsable_service' => 'Espace Service',
    default => 'Espace Utilisateur',
};

[$rsEyebrow, $rsSubtitle] = match ($currentAction) {
    'messages', 'message-new', 'conversation' => ['Messagerie', 'Échangez avec votre équipe de soins'],
    'dons-view', 'demande-don-view', 'compte-don-view' => ['Dons de sang', 'Ensemble, contribuons à sauver des vies'],
    'admin-dons-view' => ['Dons de sang', 'Modérez et suivez les demandes solidaires'],
    'articles-view', 'article-view', 'commentaire-edit-view' => ['Articles & Conseils', 'Informations validées pour votre bien-être'],
    'admin-articles-view', 'admin-article-form-view' => ['Articles', 'Publiez et gérez les contenus de la plateforme'],
    'admin-commentaires-view' => ['Commentaires', 'Modération des échanges lecteurs'],
    'admin-comptes-view' => ['Notifications & Comptes', 'Suivi des comptes et historique e-mail'],
    'dashboard', 'profile-edit', 'password-change' => [$defaultRoleEyebrow, 'Retrouvez et gérez vos informations personnelles'],
    'admin-profile', 'admin-settings' => ['Mon compte', 'Informations et sécurité de votre compte administrateur'],
    'accueil', 'mes_rdv', 'rdv_new', 'rdv_edit', 'calendrier' => ['Rendez-vous', 'Organisez votre parcours médical'],
    'admin_planning', 'admin_creneaux', 'admin_creneau_new', 'admin_creneau_edit', 'admin_medecins', 'admin_medecin_new', 'admin_medecin_edit', 'admin_rdv', 'admin_rdv_new', 'admin_rdv_edit' => ['Planning & Rendez-vous', 'Gérez les médecins, créneaux et rendez-vous'],
    'medical', 'records', 'record-detail', 'record-create', 'record-edit', 'prescriptions', 'prescription-detail', 'prescription-create', 'prescription-edit', 'medical-statistics' => ['Espace Médical', 'Dossiers médicaux, ordonnances et suivi clinique'],
    'my-record', 'my-record-detail', 'my-prescriptions', 'my-prescription-detail' => ['Mon Dossier Médical', 'Consultez vos fiches et ordonnances en toute sécurité'],
    'admin' => ['Administration', 'Vue d’ensemble de la plateforme Répit Santé'],
    'users', 'blocked-users', 'user-create', 'user-edit', 'user-details', 'user-delete', 'statistics' => ['Administration', 'Gestion des comptes et des droits d’accès'],
    default => [$defaultRoleEyebrow, 'Votre espace coordonné Répit Santé'],
};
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
    <?php if (in_array($section, ['messages', 'profile'], true)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/' . ($section === 'messages' ? 'messaging' : 'profile') . '.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/' . ($section === 'messages' ? 'messaging' : 'profile') . '.css')) ?>">
    <?php endif; ?>
    <script src="<?= e(assetUrl('Views/assets/js/dashboard.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Views/assets/js/rs-form-validate.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/rs-form-validate.js')) ?>" defer></script>
    <?php if (($moduleAssets ?? '') !== 'appointments'): ?>
        <script src="<?= e(assetUrl('Views/assets/js/validation.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/validation.js')) ?>" defer></script>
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
        <a class="sidebar-brand" href="<?= e(url($isService ? 'service-space' : ($isMedicalDoctor ? 'medical' : ($account->getRole() === 'admin' ? 'admin' : 'dashboard')))) ?>">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="Répit Santé — Un parcours médical coordonné, moins de déplacements" width="292" height="269">
        </a>
        <nav class="sidebar-nav" id="rs-nav" aria-label="<?= e($defaultRoleEyebrow) ?>">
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
                <span class="rs-header-eyebrow"><?= e($rsEyebrow) ?></span>
                <h1><?= e($title) ?></h1>
                <p><?= e($rsSubtitle) ?></p>
            </div>
            <div class="top-controls">
                <?php if (isset($query) && in_array($section, ['users', 'blocked-users', 'medical'], true)): ?>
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
        <button type="button" id="chat-btn" aria-label="Ouvrir l’assistant Répit Santé" title="Assistant Répit Santé">💬</button>
        <div id="chat-box" data-csrf="<?= e(csrfToken()) ?>" data-url="<?= e(url('chatbot')) ?>" data-api-base="" data-role="<?= e($account->getRole()) ?>" role="dialog" aria-label="Assistant Répit Santé">
            <div class="chat-head">
                <div class="chat-head-title">
                    <span class="chat-head-avatar" aria-hidden="true">🤖</span>
                    <div>
                        Assistant Répit Santé
                        <span class="chat-head-sub">Aide instantanée · RDV, dons, articles</span>
                    </div>
                </div>
                <div class="chat-head-actions">
                    <button type="button" id="chat-clear" title="Nouvelle conversation" aria-label="Nouvelle conversation">🗑</button>
                    <button type="button" id="chat-close" title="Fermer" aria-label="Fermer">✕</button>
                </div>
            </div>
            <div class="chat-log" id="chat-log"></div>
            <div class="chat-sug" id="chat-sug">
                <button type="button">Créneaux libres</button>
                <button type="button">Médecins</button>
                <button type="button">Dons de sang</button>
                <button type="button">Articles</button>
            </div>
            <form class="chat-form" id="chat-form" autocomplete="off">
                <input type="text" id="chat-input" maxlength="200" placeholder="Posez votre question…">
                <button type="submit">Envoyer</button>
            </form>
        </div>
        <script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/chatbot.js') . '?v=' . filemtime(__DIR__ . '/../../Modules/Appointments/repitsante/assets/js/chatbot.js')) ?>" defer></script>
    <?php endif; ?>
</body>
</html>
