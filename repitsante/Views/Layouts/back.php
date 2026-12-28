<?php
/** Views/Layouts/back.php — habillage du Back Office. Attend : $title, $content, $active */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$active = $active ?? 'admin';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Administration') ?> - Répit Santé Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="back">
<div class="admin-wrapper">
    <aside class="sidebar">
        <div class="brand">Répit <span>Santé</span></div>
        <a href="index.php?action=admin" class="<?= $active === 'admin' ? 'active' : '' ?>">Tableau de bord</a>
        <a href="index.php?action=admin_creneaux" class="<?= $active === 'admin_creneaux' ? 'active' : '' ?>">Créneaux</a>
        <a href="index.php?action=admin_medecins" class="<?= $active === 'admin_medecins' ? 'active' : '' ?>">Médecins</a>
        <a href="index.php?action=admin_rdv" class="<?= $active === 'admin_rdv' ? 'active' : '' ?>">Rendez-vous</a>
        <a href="index.php?action=calendrier" class="<?= $active === 'calendrier' ? 'active' : '' ?>">Calendrier</a>
        <div class="sidebar-footer">
            <?= e($_SESSION['username'] ?? '') ?> · Administrateur
            <form method="POST" action="index.php?action=logout" style="margin:0">
                <?= csrfField() ?>
                <button type="submit" class="linkbtn">Se déconnecter</button>
            </form>
        </div>
    </aside>
    <div class="main">
        <div class="topbar"><h1><?= e($title ?? '') ?></h1><span class="env">BACK OFFICE</span></div>
        <div class="content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/chatbot.php'; ?>
<script src="assets/js/validation.js" defer></script>
</body>
</html>
