<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$tokenCsrf = rsTokenCsrf();
$erreur = '';
$lienVerification = '';
$valeurs = ['nom' => '', 'email' => '', 'role' => 'patient'];
if (rsUtilisateur()) {
    header('Location: ' . rsUrlAccueilRole());
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $champ => $defaut) $valeurs[$champ] = trim((string)($_POST[$champ] ?? $defaut));
    $password = (string)($_POST['mot_de_passe'] ?? '');
    $confirmation = (string)($_POST['confirmation'] ?? '');

    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
    elseif ($valeurs['nom'] === '' || strlen($valeurs['nom']) > 120) $erreur = 'Indiquez votre nom (120 caractères maximum).';
    elseif (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) || strlen($valeurs['email']) > 190) $erreur = 'Indiquez une adresse e-mail valide.';
    elseif (!in_array($valeurs['role'], ['patient', 'responsable_service'], true)) $erreur = 'Le rôle choisi n’est pas autorisé.';
    elseif (strlen($password) < 12) $erreur = 'Le mot de passe doit contenir au moins 12 caractères.';
    elseif ($password !== $confirmation) $erreur = 'Les deux mots de passe ne correspondent pas.';
    else {
        try {
            $controller = new UtilisateurController();
            if ($controller->getParEmail($valeurs['email'])) {
                $erreur = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                $tokenBrut = bin2hex(random_bytes(32));
                $role = $valeurs['role'];
                $utilisateur = new Utilisateur($valeurs['nom'], $valeurs['email'], password_hash($password, PASSWORD_DEFAULT), $role);
                $controller->creer($utilisateur, 'en_attente', hash('sha256', $tokenBrut));
                $lienVerification = 'verify-email.php?token=' . rawurlencode($tokenBrut);
                $valeurs = ['nom' => '', 'email' => '', 'role' => 'patient'];
            }
        } catch (Throwable $e) {
            $erreur = 'Inscription impossible pour le moment. Vérifiez la base de données et réessayez.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="messages-page auth-page">
    <header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a><ul class="messages-nav__links"><li><a href="index.php">Accueil</a></li><li><a class="active" href="register.php">Inscription</a></li></ul></nav></header>
    <main class="auth-main"><section class="auth-card auth-card-wide">
        <p class="eyebrow">Créer votre espace</p><h1>Inscription</h1><p class="auth-intro">Les patients peuvent commencer le suivi après confirmation de leur adresse. Les responsables de service attendent aussi l’activation d’un administrateur.</p>
        <?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?>
        <?php if ($lienVerification !== ''): ?>
            <div class="success-alert" role="status"><strong>Compte créé.</strong> Pour cette démonstration XAMPP, confirme ton adresse avec le lien local ci-dessous. En production, ce lien doit être envoyé par e-mail.<br><a class="verification-link" href="<?= rsE($lienVerification) ?>">Confirmer mon adresse e-mail</a><?php if ($_POST['role'] === 'responsable_service'): ?><p>Après confirmation, l’administrateur devra activer le compte service.</p><?php endif; ?></div>
            <a class="pink-button" href="login.php">Aller à la connexion</a>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>">
                <div class="field-group"><label for="nom">Nom complet</label><input id="nom" name="nom" maxlength="120" autocomplete="name" value="<?= rsE($valeurs['nom']) ?>" required></div>
                <div class="field-group"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="<?= rsE($valeurs['email']) ?>" required></div>
                <div class="field-group"><label for="role">Profil</label><select id="role" name="role"><option value="patient" <?= $valeurs['role'] === 'patient' ? 'selected' : '' ?>>Patient</option><option value="responsable_service" <?= $valeurs['role'] === 'responsable_service' ? 'selected' : '' ?>>Responsable de service</option></select></div>
                <div class="form-row"><div class="field-group"><label for="mot_de_passe">Mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="12" autocomplete="new-password" required></div><div class="field-group"><label for="confirmation">Confirmer le mot de passe</label><input id="confirmation" name="confirmation" type="password" minlength="12" autocomplete="new-password" required></div></div>
                <button class="pink-button" type="submit">Créer mon compte</button>
            </form>
            <div class="auth-links"><span>Déjà inscrit ? <a href="login.php">Se connecter</a></span></div>
        <?php endif; ?>
    </section></main>
    <footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
</body>
</html>

