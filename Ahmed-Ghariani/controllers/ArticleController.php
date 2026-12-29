<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Api.php';
require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Commentaire.php';

class ArticleController
{
    private Article $model;
    private Commentaire $commentaires;

    public function __construct()
    {
        $this->model = new Article();
        $this->commentaires = new Commentaire();
    }

    /* =====================================
       CATEGORIES
    ===================================== */

    public function categories(): array
    {
        return [
            'categories' => Article::CATEGORIES
        ];
    }

    /* =====================================
       FRONT OFFICE
    ===================================== */

    public function liste(string $categorie = ''): array
    {
        $categorie = trim($categorie);

        // Vérifier la catégorie demandée
        if (
            $categorie !== '' &&
            !in_array($categorie, Article::CATEGORIES, true)
        ) {
            $categorie = '';
        }

        $articles = $this->model->allWithCount(
            'publie',
            $categorie !== '' ? $categorie : null
        );

        foreach ($articles as &$article) {

            $contenu = (string)($article['contenu'] ?? '');

            $article['temps_lecture'] =
                Article::tempsLecture($contenu);

            $article['extrait'] = function_exists('mb_strimwidth')
                ? mb_strimwidth($contenu, 0, 180, '…')
                : substr($contenu, 0, 180);

            unset($article['contenu']);
        }

        unset($article);

        return [
            'articles' => $articles
        ];
    }

    public function voir(int $id): array
    {
        if ($id <= 0) {
            Api::fail('Identifiant invalide.', 400);
        }

        $article = $this->model->find($id);

        if (
            !$article ||
            ($article['statut'] ?? '') !== 'publie'
        ) {
            Api::fail(
                'Cet article n’existe pas ou n’est pas publié.',
                404
            );
        }

        $mes = [];

        if (!empty($_SESSION['utilisateur_id'])) {

            $commentairesUtilisateur =
                $this->commentaires->parUtilisateur(
                    (int)$_SESSION['utilisateur_id']
                );

            $mes = array_map(
                'intval',
                array_column($commentairesUtilisateur, 'id')
            );
        }

        $tous = $this->commentaires->parArticle($id);

        // Afficher les commentaires validés
        // et les commentaires personnels en attente
        $visibles = array_values(
            array_filter(
                $tous,
                function ($commentaire) use ($mes) {

                    return
                        ($commentaire['statut'] ?? '') === 'valide'
                        ||
                        in_array(
                            (int)$commentaire['id'],
                            $mes,
                            true
                        );
                }
            )
        );

        return [
            'article' => $article,
            'commentaires' => $visibles,
            'mes' => $mes,
            'temps' => Article::tempsLecture(
                (string)$article['contenu']
            )
        ];
    }

    /* =====================================
       BACK OFFICE
    ===================================== */

    public function adminListe(): array
    {
        return [
            'articles' => $this->model->allWithCount()
        ];
    }

    public function adminVoir(int $id): array
    {
        if ($id <= 0) {
            Api::fail('Identifiant invalide.', 400);
        }

        $article = $this->model->find($id);

        if (!$article) {
            Api::fail('Article introuvable.', 404);
        }

        return [
            'article' => $article
        ];
    }

    /* =====================================
       CREER / MODIFIER UN ARTICLE
    ===================================== */

    public function adminEnregistrer(array $b): array
    {
        // Récupération de l'identifiant
        $id = (int)($b['id'] ?? 0);

        $id = $id > 0 ? $id : null;

        // Récupération et nettoyage des champs
        $titre = trim((string)($b['titre'] ?? ''));

        $categorie = trim(
            (string)($b['categorie'] ?? '')
        );

        $contenu = trim(
            (string)($b['contenu'] ?? '')
        );

        $statut = trim(
            (string)($b['statut'] ?? 'brouillon')
        );

        // Normalisation de la catégorie
        // pour respecter exactement Article::CATEGORIES
        $categorieTrouvee = false;

        foreach (Article::CATEGORIES as $cat) {

            if (
                mb_strtolower($categorie, 'UTF-8') ===
                mb_strtolower($cat, 'UTF-8')
            ) {
                $categorie = $cat;
                $categorieTrouvee = true;
                break;
            }
        }

        // Si le champ est vide, laisser la validation
        // du modèle afficher l'erreur correspondante.
        if ($categorie === '') {
            $categorieTrouvee = false;
        }

        // Préparation des données
        $donnees = [
            'titre' => $titre,
            'categorie' => $categorie,
            'contenu' => $contenu,
            'statut' => $statut
        ];

        // Validation des champs
        $erreurs = $this->model->valider(
            $donnees,
            $id
        );

        // Ajouter une erreur explicite de catégorie
        if (!$categorieTrouvee && $categorie !== '') {
            $erreurs['categorie'] =
                'Veuillez choisir une catégorie valide.';
        }

        if (!empty($erreurs)) {
            Api::fail(
                'Formulaire invalide.',
                422,
                $erreurs
            );
        }

        // Refuser une modification si l'identifiant ne correspond à aucun article.
        if ($id !== null && !$this->model->find($id)) {
            Api::fail('Article introuvable.', 404);
        }

        // Modification d'un article existant
        if ($id !== null) {

            $this->model->update(
                $id,
                $donnees
            );

            return [
                'message' => 'Article mis à jour avec succès.',
                'id' => $id
            ];
        }

        // Création d'un nouvel article
        $nouvelId = $this->model->create($donnees);

        return [
            'message' => 'Article créé avec succès.',
            'id' => $nouvelId
        ];
    }

    /* =====================================
       SUPPRIMER UN ARTICLE
    ===================================== */

    public function adminSupprimer(array $b): array
    {
        $id = (int)($b['id'] ?? 0);

        if ($id <= 0) {
            Api::fail('Identifiant invalide.', 400);
        }

        $article = $this->model->find($id);

        if (!$article) {
            Api::fail('Article introuvable.', 404);
        }

        $this->model->delete($id);

        return [
            'message' =>
                'Article supprimé, ainsi que ses commentaires.'
        ];
    }
}
