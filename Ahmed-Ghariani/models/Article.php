<?php
class Article
{
    public const CATEGORIES = [
        'Santé mentale', 'Handicap et accessibilité', 'Nutrition',
        'Activité physique adaptée', 'Sommeil', 'Soins et accompagnement',
    ];
    public const STATUTS = ['brouillon', 'publie'];

    private PDO $pdo;

    public function __construct() { $this->pdo = Database::get(); }

    /** Liste avec jointure LEFT JOIN sur les commentaires (compteurs). */
    public function allWithCount(?string $statut = null, ?string $categorie = null): array
    {
        $sql = "SELECT a.*,
                       COUNT(c.id) AS nb_total,
                       COALESCE(SUM(c.statut = 'valide'), 0)     AS nb_valides,
                       COALESCE(SUM(c.statut = 'en_attente'), 0) AS nb_attente
                FROM article a
                LEFT JOIN commentaire c ON c.article_id = a.id
                WHERE 1 = 1";
        $params = [];
        if ($statut)    { $sql .= ' AND a.statut = :statut';       $params['statut'] = $statut; }
        if ($categorie) { $sql .= ' AND a.categorie = :categorie'; $params['categorie'] = $categorie; }
        $sql .= ' GROUP BY a.id ORDER BY a.date_creation DESC';

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM article WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO article (titre, contenu, categorie, statut)
             VALUES (:titre, :contenu, :categorie, :statut)');
        $st->execute($this->champs($d));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->pdo->prepare(
            'UPDATE article SET titre = :titre, contenu = :contenu,
                    categorie = :categorie, statut = :statut WHERE id = :id');
        $st->execute($this->champs($d) + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM article WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    private function champs(array $d): array
    {
        return [
            'titre' => $d['titre'], 'contenu' => $d['contenu'],
            'categorie' => $d['categorie'], 'statut' => $d['statut'],
        ];
    }

    /** Règle simple : titre unique (hors article en cours de modification). */
    public function titreExiste(string $titre, ?int $exceptId = null): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM article WHERE titre = :t AND id <> :id');
        $st->execute(['t' => $titre, 'id' => $exceptId ?? 0]);
        return (int)$st->fetchColumn() > 0;
    }

    /** Validation côté serveur + règles métiers simples. Retourne [champ => message]. */
    public function valider(array $d, ?int $id = null): array
    {
        $e = [];
        $len = mb_strlen($d['titre']);
        if ($len < 5 || $len > 150)                      $e['titre'] = 'Le titre doit contenir entre 5 et 150 caractères.';
        elseif ($this->titreExiste($d['titre'], $id))    $e['titre'] = 'Un article porte déjà ce titre.';
        if (!in_array($d['categorie'], self::CATEGORIES, true)) $e['categorie'] = 'Choisissez une catégorie dans la liste.';
        if (!in_array($d['statut'], self::STATUTS, true))       $e['statut'] = 'Statut invalide.';
        if ($d['contenu'] === '')                        $e['contenu'] = 'Le contenu est obligatoire.';
        elseif ($d['statut'] === 'publie' && mb_strlen($d['contenu']) < 50)
            $e['contenu'] = 'Pour publier, le contenu doit faire au moins 50 caractères.';
        return $e;
    }

    /** Règle avancée : temps de lecture estimé (≈ 200 mots/minute). */
    public static function tempsLecture(string $contenu): int
    {
        $mots = count(preg_split('/\s+/u', trim($contenu), -1, PREG_SPLIT_NO_EMPTY));
        return max(1, (int)ceil($mots / 200));
    }
}
