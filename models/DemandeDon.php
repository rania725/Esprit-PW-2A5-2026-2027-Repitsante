<?php
class DemandeDon
{
    public const TYPES_SANG = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    public const STATUTS = ['en_attente', 'validee', 'rejetee'];
    public const QUANTITE_MAX = 10;          // poches par demande
    public const IMAGE_TAILLE_MAX = 2097152; // 2 Mo
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private PDO $pdo;

    public function __construct() { $this->pdo = Database::get(); }

    public function all(?string $statut = null, ?string $typeSang = null): array
    {
        $sql = 'SELECT * FROM demande_don WHERE 1 = 1';
        $params = [];
        if ($statut)   { $sql .= ' AND statut = :statut';       $params['statut'] = $statut; }
        if ($typeSang) { $sql .= ' AND type_sang = :type_sang'; $params['type_sang'] = $typeSang; }
        $st = $this->pdo->prepare($sql . ' ORDER BY date_creation DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM demande_don WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d, ?string $image, ?int $userId = null): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO demande_don (user_id, nom, type_sang, quantite, image)
             VALUES (:user_id, :nom, :type_sang, :quantite, :image)');
        $st->execute([
            'user_id' => $userId, 'nom' => $d['nom'], 'type_sang' => $d['type_sang'],
            'quantite' => $d['quantite'], 'image' => $image,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function setStatut(int $id, string $statut): void
    {
        if (!in_array($statut, self::STATUTS, true)) Api::fail('Statut invalide.', 422);
        $st = $this->pdo->prepare('UPDATE demande_don SET statut = :s WHERE id = :id');
        $st->execute(['s' => $statut, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $d = $this->find($id);
        if ($d && $d['image']) @unlink(self::dossierImages() . '/' . basename($d['image']));
        $st = $this->pdo->prepare('DELETE FROM demande_don WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public static function dossierImages(): string { return __DIR__ . '/../uploads/dons'; }

    /** Validation serveur des champs texte. Retourne [champ => message]. */
   
/** Validation serveur des champs du formulaire. */
public function valider(array $d): array
{
    $e = [];

    // Vérification du nom
    $nom = trim($d['nom'] ?? '');
    $len = mb_strlen($nom);

    if ($len === 0) {
        $e['nom'] = 'Le nom est obligatoire.';
    }
    elseif ($len < 2 || $len > 80) {
        $e['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
    }
    elseif (!preg_match("/^[\p{L}\s'-]+$/u", $nom)) {
        $e['nom'] = 'Le nom doit contenir uniquement des lettres, espaces, apostrophes ou tirets.';
    }

    // Vérification du groupe sanguin
    $typeSang = $d['type_sang'] ?? '';

    if (!in_array($typeSang, self::TYPES_SANG, true)) {
        $e['type_sang'] = 'Type de sang invalide.';
    }

    // Vérification de la quantité
    $quantite = $d['quantite'] ?? 0;

    if (!filter_var($quantite, FILTER_VALIDATE_INT) ||
        $quantite < 1 ||
        $quantite > self::QUANTITE_MAX) {
        $e['quantite'] = 'La quantité doit être entre 1 et 10.';
    }

    return $e;
}


    /**
     * Valide et enregistre l'image (facultative).
     * Retourne [nom_de_fichier|null, message_erreur|null].
     */
    public function enregistrerImage(?array $f): array
    {
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'L’envoi de l’image a échoué.'];
        if ($f['size'] > self::IMAGE_TAILLE_MAX) return [null, 'L’image ne doit pas dépasser 2 Mo.'];

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime]) || !@getimagesize($f['tmp_name'])) {
            return [null, 'Format accepté : JPG, PNG ou WebP.'];
        }
        if (!is_dir(self::dossierImages())) mkdir(self::dossierImages(), 0755, true);
        $nom = bin2hex(random_bytes(12)) . '.' . self::IMAGE_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], self::dossierImages() . '/' . $nom)) {
            return [null, 'Impossible d’enregistrer l’image.'];
        }
        return [$nom, null];
    }
}
