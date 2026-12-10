<?php
// Point d'entrée unique de l'API JSON (le routeur du MVC).
require __DIR__ . '/core/Api.php';
Api::demarrer();

$action = $_GET['action'] ?? '';
$actionsPost = [
    'connexion', 'deconnexion',
    'commentaire_creer', 'commentaire_modifier', 'commentaire_supprimer',
    'admin_article_enregistrer', 'admin_article_supprimer',
    'admin_commentaire_statut', 'admin_commentaire_supprimer',
    'don_creer', 'admin_don_statut', 'admin_don_supprimer',
];

// Toutes les actions admin_* exigent une connexion.
if (str_starts_with($action, 'admin_') && empty($_SESSION['admin'])) {
    Api::fail('Connexion requise.', 401);
}

$corps = [];
if (in_array($action, $actionsPost, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') Api::fail('Méthode non autorisée.', 405);
    Api::verifierCsrf();
    // 'don_creer' est envoyé en multipart (image) ; les autres en JSON.
    $corps = $action === 'don_creer' ? $_POST : Api::corps();
}

try {
    $articles = new ArticleController();
    $commentaires = new CommentaireController();
    $dons = new DemandeDonController();

    $reponse = match ($action) {
        'csrf'                      => ['token' => Api::jeton()],
        'categories'                => $articles->categories(),
        'connexion'                 => Api::connecter($corps),
        'deconnexion'               => Api::deconnecter(),
        'admin_session'             => ['connecte' => true],
        // Front Office
        'articles'                  => $articles->liste((string)($_GET['categorie'] ?? '')),
        'article'                   => $articles->voir((int)($_GET['id'] ?? 0)),
        'commentaire'               => $commentaires->voir((int)($_GET['id'] ?? 0)),
        'commentaire_creer'         => $commentaires->creer($corps),
        'commentaire_modifier'      => $commentaires->modifier($corps),
        'commentaire_supprimer'     => $commentaires->supprimer($corps),
        // Back Office
        'admin_articles'            => $articles->adminListe(),
        'admin_article'             => $articles->adminVoir((int)($_GET['id'] ?? 0)),
        'admin_article_enregistrer' => $articles->adminEnregistrer($corps),
        'admin_article_supprimer'   => $articles->adminSupprimer($corps),
        'admin_commentaires'        => $commentaires->adminListe((string)($_GET['statut'] ?? '')),
        'admin_commentaire_statut'  => $commentaires->adminStatut($corps),
        'admin_commentaire_supprimer' => $commentaires->adminSupprimer($corps),
        // Demandes de don
        'don_options'               => $dons->options(),
        'dons'                      => $dons->liste((string)($_GET['type_sang'] ?? '')),
        'don_creer'                 => $dons->creer($corps, $_FILES['image'] ?? null),
        'admin_dons'                => $dons->adminListe((string)($_GET['statut'] ?? '')),
        'admin_don_statut'          => $dons->adminStatut($corps),
        'admin_don_supprimer'       => $dons->adminSupprimer($corps),
        default                     => Api::fail('Action inconnue.', 404),
    };
    Api::json($reponse);
} catch (PDOException $e) {
    Api::fail('Erreur de base de données.', 500);
}
