<?php
class ArticleController
{
    private Article $model;
    private Commentaire $commentaires;

    public function __construct()
    {
        $this->model = new Article();
        $this->commentaires = new Commentaire();
    }

    public function categories(): array { return ['categories' => Article::CATEGORIES]; }

    /* ---------- FRONT OFFICE ---------- */

    public function liste(string $categorie = ''): array
    {
        if (!in_array($categorie, Article::CATEGORIES, true)) $categorie = '';
        $articles = $this->model->allWithCount('publie', $categorie ?: null);
        foreach ($articles as &$a) {
            $a['temps_lecture'] = Article::tempsLecture($a['contenu']);
            $a['extrait'] = mb_strimwidth($a['contenu'], 0, 180, '…');
            unset($a['contenu']);
        }
        return ['articles' => $articles];
    }

    public function voir(int $id): array
    {
        $article = $this->model->find($id);
        if (!$article || $article['statut'] !== 'publie') {
            Api::fail('Cet article n’existe pas ou n’est pas publié.', 404);
        }
        $mes = array_map('intval', $_SESSION['mes_commentaires'] ?? []);
        // Visiteur : commentaires validés + ses propres commentaires en attente.
        $visibles = array_values(array_filter($this->commentaires->parArticle($id),
            fn($c) => $c['statut'] === 'valide' || in_array((int)$c['id'], $mes, true)));
        return [
            'article'      => $article,
            'commentaires' => $visibles,
            'mes'          => $mes,
            'temps'        => Article::tempsLecture($article['contenu']),
        ];
    }

    /* ---------- BACK OFFICE ---------- */

    public function adminListe(): array { return ['articles' => $this->model->allWithCount()]; }

    public function adminVoir(int $id): array
    {
        $article = $this->model->find($id);
        if (!$article) Api::fail('Article introuvable.', 404);
        return ['article' => $article];
    }

    public function adminEnregistrer(array $b): array
    {
        $id = (int)($b['id'] ?? 0) ?: null;
        $d = [
            'titre'     => trim((string)($b['titre'] ?? '')),
            'categorie' => (string)($b['categorie'] ?? ''),
            'contenu'   => trim((string)($b['contenu'] ?? '')),
            'statut'    => (string)($b['statut'] ?? 'brouillon'),
        ];
        $erreurs = $this->model->valider($d, $id);
        if ($erreurs) Api::fail('Formulaire invalide.', 422, $erreurs);

        if ($id) { $this->model->update($id, $d); return ['message' => 'Article mis à jour.', 'id' => $id]; }
        return ['message' => 'Article créé.', 'id' => $this->model->create($d)];
    }

    public function adminSupprimer(array $b): array
    {
        $this->model->delete((int)($b['id'] ?? 0));
        return ['message' => 'Article supprimé, ainsi que ses commentaires.'];
    }
}
