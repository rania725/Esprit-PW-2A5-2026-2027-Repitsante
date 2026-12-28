<?php
/** Views/Layouts/front.php — habillage du Front Office. Attend : $title, $content */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$act = $_GET['action'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Répit Santé') ?> - Répit Santé</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topnav">
    <div class="brand">Répit <span>Santé</span></div>
    <nav>
        <?php if (AuthController::isAuthenticated()): ?>
            <a href="index.php?action=accueil" class="<?= $act === 'accueil' ? 'active' : '' ?>">Accueil</a>
            <a href="index.php?action=mes_rdv" class="<?= $act === 'mes_rdv' ? 'active' : '' ?>">Mes rendez-vous</a>
            <a href="index.php?action=calendrier" class="<?= $act === 'calendrier' ? 'active' : '' ?>">Calendrier</a>
            <form method="POST" action="index.php?action=logout" style="margin:0">
                <?= csrfField() ?>
                <button type="submit" class="linkbtn">Déconnexion (<?= e($_SESSION['username'] ?? '') ?>)</button>
            </form>
        <?php else: ?>
            <a href="index.php?action=login">Connexion</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>
<?php require __DIR__ . '/chatbot.php'; ?>
<script src="assets/js/validation.js" defer></script>
</body>
</html>
