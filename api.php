<?php
declare(strict_types=1);

/**
 * API JSON unifiée Répit Santé : Articles, Commentaires, Dons de sang, Comptes (unifiés sur `users`),
 * Notifications e-mail et Chatbot persistant.
 */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

ob_start();
header('Content-Type: application/json; charset=utf-8');

try {
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }

    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/DonMailer.php';
    require_once __DIR__ . '/core/Api.php';
    require_once __DIR__ . '/Models/Article.php';
    require_once __DIR__ . '/Models/Commentaire.php';
    require_once __DIR__ . '/Models/DemandeDon.php';
    require_once __DIR__ . '/controllers/ArticleController.php';
    require_once __DIR__ . '/controllers/CommentaireController.php';
    require_once __DIR__ . '/controllers/DemandeDonController.php';
    require_once __DIR__ . '/controllers/DonAccountController.php';
    require_once __DIR__ . '/controllers/AzizChatbotController.php';

    Api::demarrer();

    $action = (string) ($_GET['action'] ?? '');
    $methode = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    if ($methode === 'GET' && $action === 'csrf') {
        Api::json(['success' => true, 'token' => Api::jeton()]);
    }

    if ($methode === 'GET' && $action === 'captcha_puzzle') {
        $comptesDon = new DonAccountController();
        Api::json($comptesDon->captchaPuzzle((string) ($_GET['form'] ?? 'default')));
    }

    $actionsPost = [
        'connexion',
        'deconnexion',
        'don_register',
        'don_verify_email',
        'don_resend',
        'don_login',
        'don_forgot',
        'don_reset',
        'don_profile_update',
        'don_logout',
        'don_deactivate',
        'chatbot',
        'chatbot_new',
        'admin_don_active',
        'admin_forgot',
        'admin_reset',
        'don_update',
        'don_delete',
        'commentaire_creer',
        'commentaire_modifier',
        'commentaire_supprimer',
        'admin_article_enregistrer',
        'admin_article_supprimer',
        'admin_commentaire_statut',
        'admin_commentaire_supprimer',
        'don_creer',
        'admin_don_statut',
        'admin_don_supprimer',
    ];

    $corps = [];
    if (in_array($action, $actionsPost, true)) {
        if ($methode !== 'POST') {
            Api::fail('Méthode non autorisée.', 405);
        }
        Api::verifierCsrf();

        if (in_array($action, ['don_creer', 'don_profile_update'], true)) {
            $corps = $_POST;
            if ($action === 'don_profile_update' && isset($_FILES['photo'])) {
                $corps['photo'] = $_FILES['photo'];
            }
        } else {
            $corps = Api::corps();
        }
    }

    $actionsAdminSansConnexion = ['admin_forgot', 'admin_reset'];
    if (
        str_starts_with($action, 'admin_')
        && !in_array($action, $actionsAdminSansConnexion, true)
        && !Api::isAdmin()
    ) {
        Api::fail('Connexion administrateur requise.', 401);
    }

    $articles = new ArticleController();
    $commentaires = new CommentaireController();
    $dons = new DemandeDonController();
    $comptesDon = new DonAccountController();
    $chatbot = new AzizChatbotController();

    $reponse = match ($action) {
        'connexion' => Api::connecter($corps),
        'deconnexion' => Api::deconnecter(),

        'don_register' => $comptesDon->register($corps),
        'don_verify_email' => $comptesDon->verify($corps),
        'don_resend' => $comptesDon->resend($corps),
        'don_login' => $comptesDon->login($corps),
        'don_forgot' => $comptesDon->forgot($corps),
        'don_reset' => $comptesDon->reset($corps),
        'don_me' => $comptesDon->me(),
        'don_profile_update' => $comptesDon->profile($corps),
        'don_mes_demandes' => $comptesDon->ownDonations(),
        'don_logout' => $comptesDon->logout(),
        'don_deactivate' => $comptesDon->deactivate(),
        'don_update' => $comptesDon->updateDonation($corps),
        'don_delete' => $comptesDon->deleteDonation($corps),

        'admin_don_users' => $comptesDon->adminUsers(),
        'admin_don_active' => $comptesDon->adminActive($corps),
        'admin_forgot' => $comptesDon->adminForgot($corps),
        'admin_reset' => $comptesDon->adminReset($corps),
        'admin_session' => ['success' => true, 'connecte' => true, 'user' => Api::currentUser()],

        'categories' => $articles->categories(),
        'articles' => $articles->liste((string) ($_GET['categorie'] ?? '')),
        'article' => $articles->voir((int) ($_GET['id'] ?? 0)),

        'commentaire' => $commentaires->voir((int) ($_GET['id'] ?? 0)),
        'commentaire_creer' => $commentaires->creer($corps),
        'commentaire_modifier' => $commentaires->modifier($corps),
        'commentaire_supprimer' => $commentaires->supprimer($corps),

        'admin_articles' => $articles->adminListe(),
        'admin_article' => $articles->adminVoir((int) ($_GET['id'] ?? 0)),
        'admin_article_enregistrer' => $articles->adminEnregistrer($corps),
        'admin_article_supprimer' => $articles->adminSupprimer($corps),

        'admin_commentaires' => $commentaires->adminListe((string) ($_GET['statut'] ?? '')),
        'admin_commentaire_statut' => $commentaires->adminStatut($corps),
        'admin_commentaire_supprimer' => $commentaires->adminSupprimer($corps),

        'don_options' => $dons->options(),
        'dons' => $dons->liste((string) ($_GET['type_sang'] ?? '')),
        'don_creer' => $dons->creer($corps, $_FILES['image'] ?? null),

        'admin_dons' => $dons->adminListe((string) ($_GET['statut'] ?? '')),
        'admin_don_statut' => $dons->adminStatut($corps),
        'admin_don_supprimer' => $dons->adminSupprimer($corps),

        'chatbot_history' => $chatbot->history($_GET),
        'chatbot_new' => $chatbot->newConversation(),
        'chatbot' => $chatbot->send($corps),

        default => Api::fail('Action inconnue : ' . $action, 404),
    };

    Api::json($reponse);
} catch (Throwable $e) {
    error_log('API error: ' . $e->getMessage());
    Api::json(['success' => false, 'message' => 'Erreur interne du serveur.'], 500);
}
