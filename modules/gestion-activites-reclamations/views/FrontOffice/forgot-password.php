<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$tokenCsrf = rsTokenCsrf();
$erreur = '';
$lienReset = '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Recharge la page puis réessaie.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreur = 'Indique une adresse e-mail valide.';
    else {
        try {
            $utilisateur = (new UtilisateurController())->getParEmail($email);
            $message = 'Si un compte vérifié correspond à cette adresse, un lien de réinitialisation est prêt.';
            if ($utilisateur && !empty($utilisateur['email_verifie_le'])) {
                $token = bin2hex(random_bytes(32));
                (new UtilisateurController())->creerTokenReinitialisation((int)$utilisateur['id'], hash('sha256', $token));
                $lienReset = 'reset-password.php?token=' . rawurlencode($token);
            }
        } catch (Throwable $e) {
            $erreur = 'La demande est indisponible. Vérifie MySQL puis réessaie.';
        }
    }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Mot de passe oublié — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="messages-page auth-page"><header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a><ul class="messages-nav__links"><li><a href="login.php">Connexion</a></li></ul></nav></header>
<main class="auth-main"><section class="auth-card"><p class="eyebrow">Accès au compte</p><h1>Réinitialiser le mot de passe</h1><p class="auth-intro">Nous préparons un lien de réinitialisation valable une heure.</p>
<?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="success-alert" role="status"><?= rsE($message) ?><?php if ($lienReset !== ''): ?><br><span class="dev-link-label">Lien local XAMPP :</span> <a class="verification-link" href="<?= rsE($lienReset) ?>">Choisir un nouveau mot de passe</a><?php endif; ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><div class="field-group"><label for="email">Adresse e-mail du compte</label><input id="email" name="email" type="email" autocomplete="email" required></div><button class="pink-button" type="submit">Préparer le lien</button></form><div class="auth-links"><a href="login.php">Retour à la connexion</a></div></section></main>
<footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer></body></html>

