<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    $currentPage = $_GET['action'] ?? 'medical';
    $workspaceRole = (string) ($_SESSION['role'] ?? 'medecin');
    $workspaceTitle = match ($workspaceRole) {
        'admin' => 'Administrateur',
        'responsable_service' => 'Responsable de service',
        'user' => 'Utilisateur',
        default => 'Médecin',
    };
    $displayUserName = 'Répit Santé';
    if (isset($_SESSION['user_id'])) {
        $stName = Database::getConnection()->prepare('SELECT username, first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $stName->execute([(int) $_SESSION['user_id']]);
        if ($uRow = $stName->fetch()) {
            $full = trim((string) ($uRow['first_name'] ?? '') . ' ' . (string) ($uRow['last_name'] ?? ''));
            $displayUserName = $full !== '' ? $full : (string) $uRow['username'];
        }
    }
    $pageTitles = ['medical' => 'Tableau de bord', 'records' => 'Fiches médicales', 'record-detail' => 'Fiche médicale', 'record-create' => 'Ajouter une fiche', 'record-edit' => 'Modifier une fiche', 'prescriptions' => 'Ordonnances', 'prescription-detail' => 'Ordonnance', 'prescription-create' => 'Ajouter une ordonnance', 'prescription-edit' => 'Modifier une ordonnance', 'medical-statistics' => 'Statistiques'];
    $rsNavPrefix = '';
    ?>
    <title><?= e($pageTitles[$currentPage] ?? 'Espace Médical') ?> | Répit Santé</title>
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Medical/views/assets/css/app.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Modules/Medical/views/assets/vendor/sweetalert2/sweetalert2.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/unified-shell.css') . '?v=' . filemtime(dirname(__DIR__, 4) . '/Views/assets/css/unified-shell.css')) ?>">
    <script src="<?= e(assetUrl('Modules/Medical/views/assets/vendor/sweetalert2/sweetalert2.all.min.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Modules/Medical/views/assets/js/app.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/app.js')) ?>" defer></script>
    <script src="<?= e(assetUrl('Views/assets/js/rs-form-validate.js') . '?v=' . filemtime(dirname(__DIR__, 4) . '/Views/assets/js/rs-form-validate.js')) ?>" defer></script>
</head>
<body class="back-layout">
<div class="admin-shell">
    <aside class="sidebar">
        <a class="sidebar-brand" href="<?= e(url($workspaceRole === 'medecin' ? 'medical' : 'home')) ?>" aria-label="Répit Santé">
            <img src="<?= e(assetUrl('Modules/Medical/views/assets/img/repit-sante-logo.png')) ?>" alt="Répit Santé" class="sidebar-brand-logo">
        </a>
        <nav class="sidebar-navigation" id="workspace-nav" aria-label="Navigation principale">
            <?php require dirname(__DIR__, 4) . '/Views/shared/sidebar-nav.php'; ?>
        </nav>
        <div class="rs-sidebar-footer">
            <div class="rs-sidebar-user">
                <span class="rs-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($displayUserName, 0, 1))) ?></span>
                <div class="rs-sidebar-user-meta">
                    <strong><?= e($displayUserName) ?></strong>
                    <span><?= e($workspaceTitle) ?></span>
                </div>
            </div>
            <form method="post" action="<?= e(url('logout')) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button class="rs-sidebar-logout" type="submit">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/></svg>
                    <span>Se déconnecter</span>
                </button>
            </form>
            <a class="rs-sidebar-home-link" href="<?= e(url('home')) ?>">← Retour à l’accueil</a>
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
<button type="button" id="chat-btn" aria-label="Ouvrir l’assistant Répit Santé" title="Assistant Répit Santé">💬</button>
<div id="chat-box" data-csrf="<?= e(csrfToken()) ?>" data-url="<?= e(url('chatbot')) ?>" data-api-base="" role="dialog" aria-label="Assistant Répit Santé">
    <div class="chat-head">
        <div class="chat-head-title">
            <span class="chat-head-avatar" aria-hidden="true">🤖</span>
            <div>
                Assistant Répit Santé
                <span class="chat-head-sub">Aide instantanée · RDV, dons, fiches</span>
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
<script src="<?= e(assetUrl('Modules/Appointments/repitsante/assets/js/chatbot.js') . '?v=' . filemtime(dirname(__DIR__, 4) . '/Modules/Appointments/repitsante/assets/js/chatbot.js')) ?>" defer></script>
</body>
</html>
