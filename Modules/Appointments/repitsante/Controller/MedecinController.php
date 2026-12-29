<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/services.php';
require_once __DIR__ . '/../Models/MedecinModel.php';

/**
 * Controller/MedecinController.php
 * CRUD de l'entité Médecin + règles métiers.
 * Lien avec Créneau : creneau.id_medecin -> medecin.id_medecin (un médecin a plusieurs créneaux).
 */
class MedecinController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // ---------------- READ ----------------
    public function find(int $id): ?MedecinModel
    {
        $stmt = $this->db->prepare('SELECT * FROM medecin WHERE id_medecin = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? MedecinModel::fromArray($row) : null;
    }

    /** Médecins actifs (listes déroulantes, chatbot). */
    public function listActive(?int $serviceId = null): array
    {
        $sql = 'SELECT * FROM medecin WHERE actif = 1';
        $params = [];
        if ($serviceId) {
            $sql .= ' AND id_service = :s';
            $params['s'] = $serviceId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY nom, prenom');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Back office : recherche (q), filtre par service, tri (liste blanche) + nombre de créneaux (LEFT JOIN).
     */
    public function listWithStats(string $q = '', ?int $serviceId = null, string $tri = 'nom', string $ordre = 'asc'): array
    {
        $colonnes = ['nom' => 'm.nom', 'specialite' => 'm.specialite', 'service' => 'm.id_service', 'creneaux' => 'nb_creneaux'];
        $colonne = $colonnes[$tri] ?? 'm.nom';
        $sens = strtolower($ordre) === 'desc' ? 'DESC' : 'ASC';

        $sql = 'SELECT m.*, COUNT(c.id_horaire) AS nb_creneaux
                FROM medecin m
                LEFT JOIN creneau c ON c.id_medecin = m.id_medecin';
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(m.nom LIKE :q OR m.prenom LIKE :q2 OR m.specialite LIKE :q3)';
            $params['q2'] = $params['q3'] = $params['q'] = '%' . $q . '%';
        }
        if ($serviceId) {
            $where[] = 'm.id_service = :s';
            $params['s'] = $serviceId;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' GROUP BY m.id_medecin ORDER BY ' . $colonne . ' ' . $sens . ', m.nom ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM medecin WHERE actif = 1')->fetchColumn();
    }

    // ---------------- Règles métiers / validation ----------------
    private function countCreneaux(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM creneau WHERE id_medecin = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /** Rendez-vous actifs à venir sur les créneaux de ce médecin. */
    private function countFutureRdv(int $id): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM creneau c
             JOIN rendez_vous r ON r.id_horaire = c.id_horaire AND r.statut = 'actif'
             WHERE c.id_medecin = :id AND TIMESTAMP(c.`date`, c.heure) > NOW()"
        );
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{0: array, 1: array} [erreurs, données nettoyées]
     */
    private function validate(array $post, ?MedecinModel $existing = null): array
    {
        $errors = [];
        $nom = trim($post['nom'] ?? '');
        $prenom = trim($post['prenom'] ?? '');
        $specialite = trim($post['specialite'] ?? '');
        $service = (int) ($post['id_service'] ?? 0);
        $tel = preg_replace('/\s+/', '', trim($post['telephone'] ?? ''));
        $email = trim($post['email'] ?? '');
        $actif = isset($post['actif']) && $post['actif'] === '1' ? 1 : 0;

        $nomRegex = "/^[\\p{L}][\\p{L}\\s'\\-]*$/u";
        foreach (['Le nom' => $nom, 'Le prénom' => $prenom] as $label => $val) {
            $len = mb_strlen($val);
            if ($len < 2 || $len > 50) {
                $errors[] = $label . ' doit contenir entre 2 et 50 caractères.';
            } elseif (!preg_match($nomRegex, $val)) {
                $errors[] = $label . ' ne doit contenir que des lettres.';
            }
        }
        $len = mb_strlen($specialite);
        if ($len < 3 || $len > 60) {
            $errors[] = 'La spécialité doit contenir entre 3 et 60 caractères.';
        }
        if (!isset(SERVICES[$service])) {
            $errors[] = 'Veuillez choisir un service valide.';
        }
        if ($tel !== '' && !preg_match('/^(\+216)?\d{8}$/', $tel)) {
            $errors[] = 'Téléphone invalide (8 chiffres, ex. 71234567 ou +21671234567).';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }

        // Règle : email unique
        if (!$errors && $email !== '') {
            $stmt = $this->db->prepare('SELECT id_medecin FROM medecin WHERE email = :e AND id_medecin <> :id LIMIT 1');
            $stmt->execute(['e' => $email, 'id' => $existing ? $existing->getIdMedecin() : 0]);
            if ($stmt->fetch()) {
                $errors[] = 'Cet email est déjà utilisé par un autre médecin.';
            }
        }

        if (!$errors && $existing) {
            $id = $existing->getIdMedecin();
            // Règle : le service ne change pas si le médecin a déjà des créneaux
            if ($existing->getIdService() !== $service && $this->countCreneaux($id) > 0) {
                $errors[] = 'Ce médecin a des créneaux : son service ne peut plus être modifié.';
            }
            // Règle : on ne désactive pas un médecin qui a des rendez-vous à venir
            if ($existing->isActif() && $actif === 0 && $this->countFutureRdv($id) > 0) {
                $errors[] = 'Désactivation impossible : ce médecin a des rendez-vous actifs à venir.';
            }
        }

        return [$errors, [
            'nom' => $nom, 'prenom' => $prenom, 'specialite' => $specialite, 'id_service' => $service,
            'telephone' => $tel !== '' ? $tel : null, 'email' => $email !== '' ? $email : null, 'actif' => $actif,
        ]];
    }

    // ---------------- CREATE ----------------
    public function create(array $post): array
    {
        [$errors, $d] = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO medecin (nom, prenom, specialite, id_service, telephone, email, actif)
             VALUES (:nom, :prenom, :specialite, :id_service, :telephone, :email, :actif)'
        );
        $stmt->execute($d);
        return [];
    }

    // ---------------- UPDATE ----------------
    public function update(int $id, array $post): array
    {
        $existing = $this->find($id);
        if (!$existing) {
            return ['Médecin introuvable.'];
        }
        [$errors, $d] = $this->validate($post, $existing);
        if ($errors) {
            return $errors;
        }
        $d['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE medecin SET nom = :nom, prenom = :prenom, specialite = :specialite, id_service = :id_service,
             telephone = :telephone, email = :email, actif = :actif WHERE id_medecin = :id'
        );
        $stmt->execute($d);
        return [];
    }

    // ---------------- DELETE ----------------
    public function delete(int $id): array
    {
        if (!$this->find($id)) {
            return ['Médecin introuvable.'];
        }
        // Règle : on ne supprime pas un médecin lié à des créneaux (on le désactive)
        if ($this->countCreneaux($id) > 0) {
            return ['Suppression impossible : des créneaux sont liés à ce médecin. Désactivez-le plutôt.'];
        }
        $this->db->prepare('DELETE FROM medecin WHERE id_medecin = :id')->execute(['id' => $id]);
        return [];
    }

    // ---------------- Pages Back Office (appelées par le routeur index.php) ----------------
    public function adminIndex(): void
    {
        AuthController::requireRole('admin');
        $q = trim($_GET['q'] ?? '');
        $service = (int) ($_GET['service'] ?? 0);
        $tri = (string) ($_GET['tri'] ?? 'nom');
        $ordre = (string) ($_GET['ordre'] ?? 'asc');
        render('Medecin/admin_list', [
            'title' => 'Médecins', 'active' => 'admin_medecins',
            'liste' => $this->listWithStats($q, $service ?: null, $tri, $ordre),
            'q' => $q, 'service' => $service, 'tri' => $tri, 'ordre' => $ordre,
        ], 'back');
    }

    public function adminForm(bool $editing): void
    {
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $medecin = $editing ? $this->find($id) : null;
        if ($editing && !$medecin) {
            flash('error', 'Médecin introuvable.');
            redirect('admin_medecins');
        }
        $errors = [];
        $old = $medecin ? [
            'nom' => $medecin->getNom(), 'prenom' => $medecin->getPrenom(), 'specialite' => $medecin->getSpecialite(),
            'id_service' => $medecin->getIdService(), 'telephone' => $medecin->getTelephone(),
            'email' => $medecin->getEmail(), 'actif' => $medecin->isActif() ? '1' : '0',
        ] : ['nom' => '', 'prenom' => '', 'specialite' => '', 'id_service' => 0, 'telephone' => '', 'email' => '', 'actif' => '1'];
        if (isPost()) {
            $old = [
                'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'specialite' => $_POST['specialite'] ?? '',
                'id_service' => (int) ($_POST['id_service'] ?? 0), 'telephone' => $_POST['telephone'] ?? '',
                'email' => $_POST['email'] ?? '', 'actif' => $_POST['actif'] ?? '0',
            ];
            $errors = $editing ? $this->update($id, $_POST) : $this->create($_POST);
            if (!$errors) {
                flash('success', $editing ? 'Médecin modifié.' : 'Médecin ajouté.');
                redirect('admin_medecins');
            }
        }
        render('Medecin/admin_form', [
            'title' => $editing ? 'Modifier un médecin' : 'Ajouter un médecin', 'active' => 'admin_medecins',
            'editing' => $editing, 'id' => $id, 'old' => $old, 'errors' => $errors,
        ], 'back');
    }

    public function adminDelete(): void
    {
        AuthController::requireRole('admin');
        if (isPost()) {
            $errors = $this->delete((int) ($_POST['id'] ?? 0));
            $errors ? flash('error', $errors[0]) : flash('success', 'Médecin supprimé.');
        }
        redirect('admin_medecins');
    }
}
