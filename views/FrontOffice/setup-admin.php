<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$tokenCsrf = rsTokenCsrf();
$erreur = '';
$cree = false;
try {
    $controller = new UtilisateurController();
    if ($controller->administrateurExiste()) {
        http_response_code(410);
        $erreur = 'Le compte administrateur initial existe déjà. Connecte-toi normalement.';
    }
} catch (Throwable $e) {
    $erreur = 'La base de données n’est pas prête. Importez database/reclamations.sql dans phpMyAdmin.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erreur === '') {
    $nom = trim((string)($_POST['nom'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['mot_de_passe'] ?? '');
    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Rechargez puis réessayez.';
    elseif ($nom === '' || strlen($nom) > 120) $erreur = 'Indique un nom valide.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreur = 'Indique une adresse e-mail valide.';
    elseif (strlen($password) < 12) $erreur = 'Le mot de passe doit contenir au moins 12 caractères.';
    else {
        try {
            $controller = new UtilisateurController();
            if ($controller->administrateurExiste()) {
                http_response_code(410);
                $erreur = 'Le compte administrateur initial existe déjà.';
            } elseif ($controller->getParEmail($email)) {
                $erreur = 'Cette adresse e-mail est déjà utilisée.';
            } else {
                $user = new Utilisateur($nom, $email, password_hash($password, PASSWORD_DEFAULT), 'administrateur');
                $adminId = $controller->creerAdministrateurInitial($user);
                session_regenerate_id(true);
                $_SESSION['utilisateur'] = ['id' => $adminId, 'nom' => $nom, 'email' => $email, 'role' => 'administrateur'];
                $cree = true;
                header('Location: ../BackOffice/utilisateurs.php?admin_created=1');
                exit;
            }
        } catch (Throwable $e) {
            $erreur = 'Impossible de créer le compte administrateur. Vérifie MySQL.';
        }
    }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Configuration administrateur — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="messages-page auth-page"><header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a></nav></header>
<main class="auth-main"><section class="auth-card"><p class="eyebrow">Première installation locale</p><h1>Créer l’administrateur</h1><p class="auth-intro">Ce formulaire se ferme automatiquement dès que le premier compte administrateur est créé. À utiliser uniquement sur ton installation locale.</p>
<?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?>
<?php if (!$cree && http_response_code() !== 410): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><div class="field-group"><label for="nom">Nom</label><input id="nom" name="nom" maxlength="120" required></div><div class="field-group"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="email" required></div><div class="field-group"><label for="mot_de_passe">Mot de passe (12 caractères minimum)</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="12" autocomplete="new-password" required></div><button class="pink-button" type="submit">Créer l’administrateur</button></form><?php endif; ?>
<div class="auth-links"><a href="login.php">Retour à la connexion</a></div></section></main><footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer></body></html>

