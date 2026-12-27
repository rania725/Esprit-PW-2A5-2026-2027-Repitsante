<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$tokenCsrf = rsTokenCsrf();
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$valide = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$erreur = '';
$termine = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['mot_de_passe'] ?? '');
    $confirmation = (string)($_POST['confirmation'] ?? '');
    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Recharge la page puis réessaie.';
    elseif (!$valide) $erreur = 'Ce lien est invalide ou incomplet.';
    elseif (strlen($password) < 12) $erreur = 'Le mot de passe doit contenir au moins 12 caractères.';
    elseif ($password !== $confirmation) $erreur = 'Les deux mots de passe ne correspondent pas.';
    else {
        try {
            $termine = (new UtilisateurController())->reinitialiserMotDePasse(hash('sha256', $token), password_hash($password, PASSWORD_DEFAULT));
            if (!$termine) $erreur = 'Ce lien a expiré ou a déjà été utilisé.';
        } catch (Throwable $e) {
            $erreur = 'La réinitialisation est indisponible. Vérifie MySQL puis réessaie.';
        }
    }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Nouveau mot de passe — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="messages-page auth-page"><header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a></nav></header>
<main class="auth-main"><section class="auth-card"><p class="eyebrow">Sécurité du compte</p><h1>Nouveau mot de passe</h1><?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?>
<?php if ($termine): ?><div class="success-alert" role="status">Mot de passe mis à jour.</div><a class="pink-button" href="login.php?reset=1">Se connecter</a><?php elseif ($valide): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><input type="hidden" name="token" value="<?= rsE($token) ?>"><div class="field-group"><label for="mot_de_passe">Nouveau mot de passe (12 caractères minimum)</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="12" autocomplete="new-password" required></div><div class="field-group"><label for="confirmation">Confirmer</label><input id="confirmation" name="confirmation" type="password" minlength="12" autocomplete="new-password" required></div><button class="pink-button" type="submit">Mettre à jour</button></form><?php endif; ?></section></main>
<footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer></body></html>

