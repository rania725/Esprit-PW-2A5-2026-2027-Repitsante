<?php

// =====================================================
// API JSON - ROUTEUR PRINCIPAL
// =====================================================

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Capturer les sorties parasites pour protéger le JSON
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {

    // 1. Chargement de Composer et PHPMailer
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    }

    // Variables du fichier .env (SMTP, ADMIN_EMAIL)
    if (is_file(__DIR__ . '/.env')) {
        foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            if ($ligne[0] !== '#' && str_contains($ligne, '=')) {
                [$cle, $valeur] = explode('=', $ligne, 2);
                putenv(trim($cle) . '=' . trim($valeur, " \t\"'"));
            }
        }
    }

    // 2. Chargement de l'API
    require_once __DIR__ . '/core/Api.php';

    Api::demarrer();

    $action = $_GET['action'] ?? '';
    $methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // 3. Récupération du jeton CSRF
    // Cette route doit fonctionner avant les contrôleurs.
    if ($methode === 'GET' && $action === 'csrf') {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        Api::json([
            'success' => true,
            'token' => Api::jeton()
        ]);
    }

    if ($methode === 'GET' && $action === 'captcha_puzzle') {
        $comptesDon = new DonAccountController();
        Api::json($comptesDon->captchaPuzzle((string) ($_GET['form'] ?? '')));
    }

    // 4. Liste des actions POST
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
        'admin_don_supprimer'
    ];

    // 5. Vérification des actions POST
    $corps = [];

    if (in_array($action, $actionsPost, true)) {

        if ($methode !== 'POST') {
            Api::fail('Méthode non autorisée.', 405);
        }

        Api::verifierCsrf();

        // Formulaire multipart pour les images
        if (in_array($action, ['don_creer', 'don_profile_update'], true)) {
            $corps = $_POST;
            if ($action === 'don_profile_update' && isset($_FILES['photo'])) {
                $corps['photo'] = $_FILES['photo'];
            }
        } else {
            $corps = Api::corps();

            if (!is_array($corps)) {
                Api::fail('Données envoyées invalides.', 400);
            }
        }
    }

    // 6. Protection des routes administrateur
    $actionsAdminSansConnexion = [
        'admin_forgot',
        'admin_reset'
    ];

    if (
        str_starts_with($action, 'admin_')
        && !in_array($action, $actionsAdminSansConnexion, true)
        && empty($_SESSION['admin'])
    ) {
        Api::fail('Connexion administrateur requise.', 401);
    }

    // 7. Création des contrôleurs
    $articles = new ArticleController();
    $commentaires = new CommentaireController();
    $dons = new DemandeDonController();
    $comptesDon = new DonAccountController();
    $chatbot = new ChatbotController();

    // 8. Exécution des routes
    $reponse = match ($action) {

        // Authentification générale
        'connexion' => Api::connecter($corps),
        'deconnexion' => Api::deconnecter(),

        // Comptes donneurs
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

        // Administration des comptes
        'admin_don_users' => $comptesDon->adminUsers(),
        'admin_don_active' => $comptesDon->adminActive($corps),
        'admin_forgot' => $comptesDon->adminForgot($corps),
        'admin_reset' => $comptesDon->adminReset($corps),

        // Gestion des demandes des donneurs
        'don_update' => $comptesDon->updateDonation($corps),
        'don_delete' => $comptesDon->deleteDonation($corps),

        // Session administrateur
        'admin_session' => ['connecte' => true],

        // Front Office - Articles
        'categories' => $articles->categories(),
        'articles' => $articles->liste(
            (string)($_GET['categorie'] ?? '')
        ),
        'article' => $articles->voir(
            (int)($_GET['id'] ?? 0)
        ),

        // Front Office - Commentaires
        'commentaire' => $commentaires->voir(
            (int)($_GET['id'] ?? 0)
        ),
        'commentaire_creer' => $commentaires->creer($corps),
        'commentaire_modifier' => $commentaires->modifier($corps),
        'commentaire_supprimer' => $commentaires->supprimer($corps),

        // Back Office - Articles
        'admin_articles' => $articles->adminListe(),
        'admin_article' => $articles->adminVoir(
            (int)($_GET['id'] ?? 0)
        ),
        'admin_article_enregistrer' => $articles->adminEnregistrer($corps),
        'admin_article_supprimer' => $articles->adminSupprimer($corps),

        // Back Office - Commentaires
        'admin_commentaires' => $commentaires->adminListe(
            (string)($_GET['statut'] ?? '')
        ),
        'admin_commentaire_statut' => $commentaires->adminStatut($corps),
        'admin_commentaire_supprimer' => $commentaires->adminSupprimer($corps),

        // Demandes de don
        'don_options' => $dons->options(),
        'dons' => $dons->liste(
            (string)($_GET['type_sang'] ?? '')
        ),
        'don_creer' => $dons->creer(
            $corps,
            $_FILES['image'] ?? null
        ),
        'admin_dons' => $dons->adminListe(
            (string)($_GET['statut'] ?? '')
        ),
        'admin_don_statut' => $dons->adminStatut($corps),
        'admin_don_supprimer' => $dons->adminSupprimer($corps),

        // Chatbot local Répit Santé (Ollama / Qwen 2.5)
        'chatbot_history' => $chatbot->history($_GET),
        'chatbot_new' => $chatbot->newConversation(),
        'chatbot' => $chatbot->send($corps),

        // Route inconnue
        default => null
    };

    // 9. Vérifier la route
    if ($reponse === null) {
        Api::fail('Action inconnue : ' . $action, 404);
    }

    // 10. Envoyer une réponse JSON propre
    if (ob_get_level() > 0) {
        ob_clean();
    }

    Api::json($reponse);

} catch (Throwable $e) {

    // Enregistrer l'erreur réelle dans le journal PHP
    error_log(
        'ERREUR API : ' . get_class($e)
        . ' - ' . $e->getMessage()
        . ' - Fichier : ' . $e->getFile()
        . ' - Ligne : ' . $e->getLine()
        . PHP_EOL
        . $e->getTraceAsString()
    );

    // Nettoyer toute sortie parasite
    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code(500);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => 'Erreur interne du serveur. Consultez le journal PHP.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}
