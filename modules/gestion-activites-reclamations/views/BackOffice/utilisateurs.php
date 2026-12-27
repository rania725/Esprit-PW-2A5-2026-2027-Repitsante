<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
$admin = rsExigerRole(['administrateur'], '../FrontOffice/login.php');
$tokenCsrf = rsTokenCsrf();
$erreur = '';
$info = isset($_GET['admin_created']) ? 'Compte administrateur initial créé.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!rsCsrfValide()) $erreur = 'Le formulaire a expiré. Recharge puis réessaie.';
    else {
        try {
            $controller = new UtilisateurController();
            $action = (string)($_POST['action'] ?? '');
            $id = (int)($_POST['id'] ?? 0);
            if ($action === 'activer') {
                if ($controller->activerResponsable($id)) $info = 'Compte professionnel activé.';
                else $erreur = 'Ce compte doit confirmer son e-mail avant son activation.';
            } elseif ($action === 'role') {
                if ($controller->modifierRole($id, (string)($_POST['role'] ?? ''))) $info = 'Rôle mis à jour.';
                else $erreur = 'Le rôle ne peut pas être modifié.';
            } elseif ($action === 'suspendre') {
                if ($controller->suspendre($id)) $info = 'Compte suspendu.';
                else $erreur = 'Ce compte ne peut pas être suspendu.';
            } elseif ($action === 'reactiver') {
                if ($controller->reactiver($id)) $info = 'Compte réactivé.';
                else $erreur = 'Le compte n’a pas pu être réactivé.';
            }
        } catch (Throwable $e) {
            $erreur = 'Action impossible. Vérifie la base de données.';
        }
    }
}
try { $utilisateurs = (new UtilisateurController())->getTous(); } catch (Throwable $e) { $utilisateurs = []; $erreur = 'La base de données n’est pas prête.'; }
function rsDate(string $date): string { $timestamp = strtotime($date); return $timestamp ? date('d/m/Y · H:i', $timestamp) : $date; }
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Utilisateurs et accès — Répit Santé</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="service-page"><header class="service-header"><a class="service-brand" href="reclamations.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a><div><span class="service-role">Administrateur</span><a class="service-front-link" href="../FrontOffice/profile.php">Mon profil · <?= rsE($admin['nom']) ?></a><a class="service-front-link" href="../FrontOffice/logout.php">Déconnexion</a></div></header>
<div class="service-layout"><aside class="service-sidebar"><p class="sidebar-label">Administration</p><a href="reclamations.php">Réclamations</a><a class="active" href="utilisateurs.php">Utilisateurs et accès</a></aside>
<main class="service-content"><div class="service-page-title"><div><p class="eyebrow">Module 1 · Utilisateurs et accès</p><h1>Gestion des comptes</h1><p>Confirmez les accès professionnels et gérez les rôles.</p></div><a class="outline-button" href="../FrontOffice/register.php">Inscription publique ↗</a></div>
<?php if ($erreur !== ''): ?><div class="module-alert" role="alert"><?= rsE($erreur) ?></div><?php endif; ?><?php if ($info !== ''): ?><div class="success-alert" role="status"><?= rsE($info) ?></div><?php endif; ?>
<section class="service-list-card"><div class="service-list-heading"><div><h2>Utilisateurs</h2><p><?= count($utilisateurs) ?> compte<?= count($utilisateurs) === 1 ? '' : 's' ?></p></div></div>
<?php if (empty($utilisateurs)): ?><div class="service-empty"><h3>Aucun compte</h3></div><?php else: ?><div class="table-scroll"><table class="service-table"><thead><tr><th>Nom / E-mail</th><th>Rôle</th><th>Compte</th><th>Adresse</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($utilisateurs as $user): ?><tr><td><strong><?= rsE($user['nom']) ?></strong><span><?= rsE($user['email']) ?></span></td>
<td><?php if ($user['role'] !== 'administrateur'): ?><form method="post" class="role-inline"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><select name="role" aria-label="Rôle de <?= rsE($user['nom']) ?>"><option value="patient" <?= $user['role'] === 'patient' ? 'selected' : '' ?>>Patient</option><option value="responsable_service" <?= $user['role'] === 'responsable_service' ? 'selected' : '' ?>>Responsable service</option></select><button class="small-action" type="submit">Enregistrer</button></form><?php else: ?>Administrateur<?php endif; ?></td>
<td><span class="status-pill <?= $user['statut_compte'] === 'actif' ? 'status-resolue' : ($user['statut_compte'] === 'suspendu' ? 'status-nouvelle' : 'status-en_cours') ?>"><?= rsE($user['statut_compte'] === 'actif' ? 'Actif' : ($user['statut_compte'] === 'suspendu' ? 'Suspendu' : 'En attente')) ?></span></td>
<td><?= empty($user['email_verifie_le']) ? 'À confirmer' : 'Confirmée' ?></td><td><div class="user-actions">
<?php if ($user['role'] === 'responsable_service' && $user['statut_compte'] !== 'actif' && !empty($user['email_verifie_le'])): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><input type="hidden" name="action" value="activer"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="small-action" type="submit">Activer</button></form><?php endif; ?>
<?php if ($user['role'] !== 'administrateur' && $user['statut_compte'] !== 'suspendu'): ?><form method="post" onsubmit="return confirm('Suspendre ce compte ?')"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><input type="hidden" name="action" value="suspendre"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="text-action danger-action" type="submit">Suspendre</button></form><?php endif; ?>
<?php if ($user['statut_compte'] === 'suspendu'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= rsE($tokenCsrf) ?>"><input type="hidden" name="action" value="reactiver"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="role" value="<?= rsE($user['role']) ?>"><button class="small-action" type="submit">Réactiver</button></form><?php endif; ?></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section></main></div></body></html>

