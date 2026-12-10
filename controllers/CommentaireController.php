<?php
class CommentaireController
{
    private const LIMITE_PAR_MINUTE = 3;

    private Commentaire $model;
    private Article $articles;

    public function __construct()
    {
        $this->model = new Commentaire();
        $this->articles = new Article();
    }

    /* ---------- FRONT OFFICE ---------- */

    public function creer(array $b): array
    {
        $article = $this->articles->find((int)($b['article_id'] ?? 0));
        // Règle simple : on ne commente qu'un article publié.
        if (!$article || $article['statut'] !== 'publie') {
            Api::fail('Cet article n’accepte pas de commentaires.', 404);
        }
        $d = [
            'auteur'  => trim((string)($b['auteur'] ?? '')),
            'contenu' => trim((string)($b['contenu'] ?? '')),
        ];
        $erreurs = $this->model->valider($d);

        // Règle avancée : anti-spam (3 commentaires max par minute et par session).
        $maintenant = time();
        $_SESSION['essais'] = array_values(array_filter($_SESSION['essais'] ?? [], fn($t) => $maintenant - $t < 60));
        if (!$erreurs && count($_SESSION['essais']) >= self::LIMITE_PAR_MINUTE) {
            $erreurs['contenu'] = 'Vous commentez très vite. Patientez une minute avant de réessayer.';
        }
        if ($erreurs) Api::fail('Formulaire invalide.', 422, $erreurs);

        $_SESSION['essais'][] = $maintenant;
        $id = $this->model->create((int)$article['id'], $d['auteur'], $d['contenu']);
        $_SESSION['mes_commentaires'][] = $id;
        return ['message' => 'Merci ! Votre commentaire sera visible après validation.', 'id' => $id];
    }

    public function voir(int $id): array { return ['commentaire' => $this->proprietaire($id)]; }

    public function modifier(array $b): array
    {
        $c = $this->proprietaire((int)($b['id'] ?? 0));
        $d = [
            'auteur'  => trim((string)($b['auteur'] ?? '')),
            'contenu' => trim((string)($b['contenu'] ?? '')),
        ];
        $erreurs = $this->model->valider($d);
        if ($erreurs) Api::fail('Formulaire invalide.', 422, $erreurs);
        $this->model->update((int)$c['id'], $d['auteur'], $d['contenu']);
        return ['message' => 'Commentaire modifié. Il repasse en modération.', 'article_id' => (int)$c['article_id']];
    }

    public function supprimer(array $b): array
    {
        $c = $this->proprietaire((int)($b['id'] ?? 0));
        $this->model->delete((int)$c['id']);
        return ['message' => 'Commentaire supprimé.'];
    }

    /** Règle : un visiteur ne modifie/supprime que les commentaires écrits pendant sa session. */
    private function proprietaire(int $id): array
    {
        $c = $this->model->find($id);
        if (!$c || !in_array($id, array_map('intval', $_SESSION['mes_commentaires'] ?? []), true)) {
            Api::fail('Vous ne pouvez pas modifier ce commentaire.', 403);
        }
        return $c;
    }

    /* ---------- BACK OFFICE ---------- */

    public function adminListe(string $statut = ''): array
    {
        if (!in_array($statut, Commentaire::STATUTS, true)) $statut = '';
        return ['commentaires' => $this->model->allWithArticle($statut ?: null)];
    }

    public function adminStatut(array $b): array
    {
        $this->model->setStatut((int)($b['id'] ?? 0), (string)($b['statut'] ?? ''));
        return ['message' => 'Statut du commentaire mis à jour.'];
    }

    public function adminSupprimer(array $b): array
    {
        $this->model->delete((int)($b['id'] ?? 0));
        return ['message' => 'Commentaire supprimé.'];
    }
}
