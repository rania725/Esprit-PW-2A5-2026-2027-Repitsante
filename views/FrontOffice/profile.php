<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
$utilisateur = rsExigerRole(['patient', 'responsable_service', 'administrateur'], 'login.php');
$tokenCsrf = rsTokenCsrf();
$erreur = '';
$succes = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string)($_POST['nom'] ?? ''));
    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Recharge la page puis réessaie.';
    elseif ($nom === '' || strlen($nom) > 120) $erreur = 'Indique un nom valide (120 caractères maximum).';
    else {
        try {
            $controller = new UtilisateurController();
            if (!$controller->mettreAJourProfil((int)$utilisateur['id'], $nom)) $erreur = 'Le profil n’a pas été modifié.';
            else {
                $_SESSION['utilisateur']['nom'] = $nom;
                $utilisateur['nom'] = $nom;
                if (!empty($_POST['nouveau_mot_de_passe'])) {
                    $current = $controller->getParEmail($utilisateur['email']);
                    $nouveau = (string)$_POST['nouveau_mot_de_passe'];
                    if (!$current || !password_verify((string)($_POST['mot_de_passe_actuel'] ?? ''), $current['mot_de_passe'])) {
                        $erreur = 'Le mot de passe actuel est incorrect; le nom a été enregistré.';
                    } elseif (strlen($nouveau) < 12 || $nouveau !== (string)($_POST['confirmation'] ?? '')) {
                        $erreur = 'Le nouveau mot de passe doit contenir 12 caractères et les deux champs doivent correspondre; le nom a été enregistré.';
                    } else {
                        $controller->changerMotDePasse((int)$utilisateur['id'], password_hash($nouveau, PASSWORD_DEFAULT));
                        $succes = 'Profil et mot de passe mis à jour.';
                    }
                } else {
                    $succes = 'Profil mis à jour.';
                }
            }
        } catch (Throwable $e) {
            $erreur = 'Mise à jour impossible. Vérifie la base de données.';
        }
    }
}
$retour = rsUrlAccueilRole();
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Mon profil — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="messages-page auth-page"><header class="messages-header"><nav class="messages-nav"><a class="messages-brand" href="<?= rsE($retour) ?>"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a><ul class="messages-nav__links"><li><a href="<?= rsE($retour) ?>">Retour à l’espace</a></li><li><a class="active" href="profile.php">Mon profil</a></li><li><a href="logout.php">Déconnexion</a></li></ul></nav></header>
<main class="auth-main"><section class="auth-card"><p class="eyebrow">Paramètres du compte</p><h1>Mon profil</h1><p class="auth-intro">Rôle : <?= rsE(['patient' => 'Patient', 'responsable_service' => 'Responsable de service', 'administrateur' => 'Administrateur'][$utilisateur['role']] ?? $utilisateur['role']) ?></p>
<?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?><?php if ($succes !== ''): ?><div class="success-alert" role="status"><?= rsE($succes) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><div class="field-group"><label for="nom">Nom</label><input id="nom" name="nom" maxlength="120" value="<?= rsE($utilisateur['nom']) ?>" required></div><div class="field-group"><label for="email">Adresse e-mail</label><input id="email" value="<?= rsE($utilisateur['email']) ?>" disabled></div><hr class="auth-divider"><p class="auth-intro">Pour changer ton mot de passe, saisis les trois champs ci-dessous.</p><div class="field-group"><label for="mot_de_passe_actuel">Mot de passe actuel</label><input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password"></div><div class="field-group"><label for="nouveau_mot_de_passe">Nouveau mot de passe</label><input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="12" autocomplete="new-password"></div><div class="field-group"><label for="confirmation">Confirmer le nouveau mot de passe</label><input id="confirmation" name="confirmation" type="password" minlength="12" autocomplete="new-password"></div><button class="pink-button" type="submit">Enregistrer le profil</button></form></section></main>
<footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
<?php if (in_array($utilisateur['role'], ['patient', 'responsable_service'], true)): ?><script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script><?php endif; ?>
</body></html>

