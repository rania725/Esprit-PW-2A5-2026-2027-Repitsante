<?php
class Commentaire
{
    public const STATUTS = ['en_attente', 'valide', 'rejete'];
    /** Règle avancée : termes refusés (à enrichir avec votre propre liste). */
    private const TERMES_INTERDITS = ['idiot', 'imbécile', 'débile', 'crétin', 'ferme-la'];

    private PDO $pdo;

    public function __construct() { $this->pdo = Database::get(); }

    public function parArticle(int $articleId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM commentaire WHERE article_id = :a AND statut <> 'rejete'
             ORDER BY date_creation ASC");
        $st->execute(['a' => $articleId]);
        return $st->fetchAll();
    }

    /** Jointure INNER JOIN avec l'article pour la modération. */
    public function allWithArticle(?string $statut = null): array
    {
        $sql = 'SELECT c.*, a.titre AS article_titre
                FROM commentaire c INNER JOIN article a ON a.id = c.article_id';
        $params = [];
        if ($statut) { $sql .= ' WHERE c.statut = :s'; $params['s'] = $statut; }
        $sql .= ' ORDER BY c.date_creation DESC';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM commentaire WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(int $articleId, string $auteur, string $contenu): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO commentaire (article_id, auteur, contenu, statut)
             VALUES (:a, :auteur, :contenu, 'en_attente')");
        $st->execute(['a' => $articleId, 'auteur' => $auteur, 'contenu' => $contenu]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Une modification renvoie le commentaire en modération. */
    public function update(int $id, string $auteur, string $contenu): void
    {
        $st = $this->pdo->prepare(
            "UPDATE commentaire SET auteur = :auteur, contenu = :contenu, statut = 'en_attente'
             WHERE id = :id");
        $st->execute(['auteur' => $auteur, 'contenu' => $contenu, 'id' => $id]);
    }

    public function setStatut(int $id, string $statut): void
    {
        if (!in_array($statut, self::STATUTS, true)) return;
        $st = $this->pdo->prepare('UPDATE commentaire SET statut = :s WHERE id = :id');
        $st->execute(['s' => $statut, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM commentaire WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public function valider(array $d): array
    {
        $e = [];
        $n = mb_strlen($d['auteur']);
        if ($n < 2 || $n > 80) $e['auteur'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        $c = mb_strlen($d['contenu']);
        if ($c < 10 || $c > 500) $e['contenu'] = 'Le commentaire doit contenir entre 10 et 500 caractères.';
        elseif ($this->contientTermeInterdit($d['contenu']))
            $e['contenu'] = 'Ce commentaire contient des termes non acceptés. Reformulez-le avec bienveillance.';
        return $e;
    }

    private function contientTermeInterdit(string $texte): bool
    {
        foreach (self::TERMES_INTERDITS as $mot) {
            if (mb_stripos($texte, $mot) !== false) return true;
        }
        return false;
    }
}
