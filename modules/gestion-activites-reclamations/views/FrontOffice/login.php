<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$tokenCsrf = rsTokenCsrf();
$erreur = '';
$email = '';
$adminInitialDisponible = false;
try {
    $controller = new UtilisateurController();
    $adminInitialDisponible = !$controller->administrateurExiste();
} catch (Throwable $e) {
    $erreur = 'La base de données n’est pas prête. Importez database/reclamations.sql dans phpMyAdmin.';
}

if (rsUtilisateur()) {
    header('Location: ' . rsUrlAccueilRole());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $motDePasse = (string)($_POST['mot_de_passe'] ?? '');
    if (!rsCsrfValide()) {
        $erreur = 'Le formulaire a expiré. Rechargez cette page puis réessayez.';
    } elseif ($email === '' || $motDePasse === '') {
        $erreur = 'Saisissez votre adresse e-mail et votre mot de passe.';
    } else {
        try {
            $utilisateur = (new UtilisateurController())->getParEmail($email);
            if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreur = 'Adresse e-mail ou mot de passe incorrect.';
            } elseif (empty($utilisateur['email_verifie_le'])) {
                $erreur = 'Vérifiez votre adresse e-mail avec le lien reçu après l’inscription.';
            } elseif ($utilisateur['statut_compte'] !== 'actif') {
                $erreur = $utilisateur['statut_compte'] === 'suspendu'
                    ? 'Ce compte est suspendu. Contactez l’administrateur.'
                    : 'Ce compte professionnel attend l’activation de l’administrateur.';
            } else {
                session_regenerate_id(true);
                $_SESSION['utilisateur'] = [
                    'id' => (int)$utilisateur['id'],
                    'nom' => $utilisateur['nom'],
                    'email' => $utilisateur['email'],
                    'role' => $utilisateur['role'],
                ];
                header('Location: ' . rsUrlAccueilRole());
                exit;
            }
        } catch (Throwable $e) {
            $erreur = 'Connexion impossible. Vérifiez MySQL et réessayez.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Répit Santé</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="messages-page auth-page">
    <header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a><ul class="messages-nav__links"><li><a href="index.php">Accueil</a></li><li><a class="active" href="login.php">Connexion</a></li></ul></nav></header>
    <main class="auth-main">
        <section class="auth-card">
            <p class="eyebrow">Votre espace Répit Santé</p><h1>Connexion</h1><p class="auth-intro">Connectez-vous pour retrouver vos messages et votre suivi.</p>
            <?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?>
            <?php if (isset($_GET['verified'])): ?><div class="success-alert" role="status">Adresse confirmée. Vous pouvez vous connecter.</div><?php endif; ?>
            <?php if (isset($_GET['reset'])): ?><div class="success-alert" role="status">Mot de passe mis à jour. Connectez-vous avec le nouveau mot de passe.</div><?php endif; ?>
            <?php if (isset($_GET['session'])): ?><div class="module-alert" role="alert">La session a expiré ou ce compte n’est plus actif. Reconnecte-toi pour continuer.</div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>">
                <div class="field-group"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="email" value="<?= rsE($email) ?>" required></div>
                <div class="field-group"><label for="mot_de_passe">Mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required></div>
                <button class="pink-button" type="submit">Se connecter</button>
            </form>
            <div class="auth-links"><a href="forgot-password.php">Mot de passe oublié ?</a><span>Pas encore de compte ? <a href="register.php">S’inscrire</a></span></div>
            <?php if ($adminInitialDisponible): ?><p class="bootstrap-note">Première installation locale : <a href="setup-admin.php">créer le compte administrateur initial</a>.</p><?php endif; ?>
        </section>
    </main>
    <footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
</body>
</html>

