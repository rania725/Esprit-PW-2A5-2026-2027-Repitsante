<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$resultat = null;
$erreur = '';
$token = (string)($_GET['token'] ?? '');
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $resultat = (new UtilisateurController())->verifierEmail(hash('sha256', $token));
    } catch (Throwable $e) {
        $erreur = 'La vérification est indisponible. Vérifiez MySQL puis réessayez.';
    }
} else {
    $erreur = 'Lien de vérification invalide ou incomplet.';
}
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Vérification — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="messages-page auth-page"><header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a></nav></header>
<main class="auth-main"><section class="auth-card"><p class="eyebrow">Vérification d’adresse</p>
<?php if ($resultat): ?><h1>Adresse confirmée</h1><?php if ($resultat['role'] === 'responsable_service'): ?><p class="auth-intro">Ton e-mail est confirmé. L’administrateur doit encore activer ce compte professionnel.</p><?php else: ?><p class="auth-intro">Ton compte patient est actif. Tu peux maintenant te connecter.</p><?php endif; ?><?php else: ?><h1>Vérification impossible</h1><div class="module-alert" role="alert"><?= rsE($erreur !== '' ? $erreur : 'Ce lien a déjà été utilisé ou a expiré.') ?></div><?php endif; ?>
<a class="pink-button" href="login.php">Continuer vers la connexion</a></section></main><footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer></body></html>

