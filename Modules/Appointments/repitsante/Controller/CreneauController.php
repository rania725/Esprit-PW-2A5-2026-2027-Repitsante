<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/services.php';
require_once __DIR__ . '/../Models/CreneauModel.php';
require_once __DIR__ . '/MedecinController.php';

/**
 * Controller/CreneauController.php
 * CRUD de l'entité Créneau + règles métiers.
 */
class CreneauController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // ---------------- READ ----------------
    public function find(int $id): ?CreneauModel
    {
        $stmt = $this->db->prepare('SELECT * FROM creneau WHERE id_horaire = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CreneauModel::fromArray($row) : null;
    }

    /** Créneaux libres et à venir (front office). */
    public function listAvailable(): array
    {
        $sql = 'SELECT c.*, m.nom AS m_nom, m.prenom AS m_prenom, m.specialite AS m_specialite
                FROM creneau c
                LEFT JOIN medecin m ON m.id_medecin = c.id_medecin
                WHERE c.disponibilite = 1 AND TIMESTAMP(c.`date`, c.heure) > NOW()
                ORDER BY c.`date`, c.heure';
        return $this->db->query($sql)->fetchAll();
    }

    /** Tous les créneaux + nombre de rendez-vous actifs liés (jointure LEFT JOIN, back office). */
    public function listWithStats(?int $serviceId = null): array
    {
        $sql = "SELECT c.*, m.nom AS m_nom, m.prenom AS m_prenom, COUNT(r.id_rendez_vous) AS nb_rdv
                FROM creneau c
                LEFT JOIN medecin m ON m.id_medecin = c.id_medecin
                LEFT JOIN rendez_vous r ON r.id_horaire = c.id_horaire AND r.statut = 'actif'";
        $params = [];
        if ($serviceId) {
            $sql .= ' WHERE c.id_service = :s';
            $params['s'] = $serviceId;
        }
        $sql .= ' GROUP BY c.id_horaire, m.nom, m.prenom ORDER BY c.`date` DESC, c.heure DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM creneau) AS total_creneaux,
                (SELECT COUNT(*) FROM creneau WHERE disponibilite = 1 AND TIMESTAMP(`date`, heure) > NOW()) AS libres,
                (SELECT COUNT(*) FROM rendez_vous WHERE statut = 'actif') AS rdv_actifs,
                (SELECT COUNT(*) FROM rendez_vous WHERE statut = 'annule') AS rdv_annules"
        )->fetch();
        return array_map('intval', $row);
    }

    /** Créneaux d'un mois (calendrier) avec le médecin et le nombre de rendez-vous actifs. */
    public function listByMonth(int $year, int $month): array
    {
        $debut = sprintf('%04d-%02d-01', $year, $month);
        $fin = date('Y-m-t', strtotime($debut));
        $stmt = $this->db->prepare(
            "SELECT c.*, m.nom AS m_nom, m.prenom AS m_prenom, COUNT(r.id_rendez_vous) AS nb_rdv
             FROM creneau c
             LEFT JOIN medecin m ON m.id_medecin = c.id_medecin
             LEFT JOIN rendez_vous r ON r.id_horaire = c.id_horaire AND r.statut = 'actif'
             WHERE c.`date` BETWEEN :d AND :f
             GROUP BY c.id_horaire, m.nom, m.prenom
             ORDER BY c.`date`, c.heure"
        );
        $stmt->execute(['d' => $debut, 'f' => $fin]);
        return $stmt->fetchAll();
    }

    // ---------------- Règles métiers / validation ----------------
    private function hasActiveRdv(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM rendez_vous WHERE id_horaire = :id AND statut = 'actif'");
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Valide les données saisies.
     * @return array{0: array, 1: array} [erreurs, données nettoyées]
     */
    private function validate(array $post, ?CreneauModel $existing = null): array
    {
        $errors = [];
        $service = (int) ($post['id_service'] ?? 0);
        $date = trim($post['date'] ?? '');
        $heure = trim($post['heure'] ?? '');
        $recurrence = $post['recurrence'] ?? 'aucune';
        $dispo = isset($post['disponibilite']) && $post['disponibilite'] === '1' ? 1 : 0;
        $medecin = (int) ($post['id_medecin'] ?? 0); // 0 = aucun médecin

        if (!isset(SERVICES[$service])) {
            $errors[] = 'Veuillez choisir un service valide.';
        }

        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = 'La date est invalide.';
        } else {
            if ($date < date('Y-m-d')) {
                $errors[] = 'La date ne peut pas être dans le passé.';
            }
            if ($d->format('w') === '0') {
                $errors[] = 'Aucun créneau ne peut être créé le dimanche.';
            }
        }

        $h = DateTime::createFromFormat('H:i', $heure);
        if (!$h || $h->format('H:i') !== $heure) {
            $errors[] = "L'heure est invalide (format HH:MM).";
        } elseif ($heure < '08:00' || $heure > '17:30') {
            $errors[] = "L'heure doit être comprise entre 08:00 et 17:30.";
        } elseif ((int) $h->format('i') % 15 !== 0) {
            $errors[] = 'Les créneaux sont fixés par pas de 15 minutes.';
        }

        if (!$errors && $date === date('Y-m-d') && $heure <= date('H:i')) {
            $errors[] = "L'heure du créneau doit être à venir.";
        }

        if (!in_array($recurrence, ['aucune', 'hebdomadaire', 'mensuelle'], true)) {
            $errors[] = 'Récurrence invalide.';
        }

        // Règle : un seul créneau par service, date et heure
        if (!$errors) {
            $stmt = $this->db->prepare(
                'SELECT id_horaire FROM creneau WHERE id_service = :s AND `date` = :d AND heure = :h AND id_horaire <> :id LIMIT 1'
            );
            $stmt->execute(['s' => $service, 'd' => $date, 'h' => $heure . ':00', 'id' => $existing ? $existing->getIdHoraire() : 0]);
            if ($stmt->fetch()) {
                $errors[] = 'Ce créneau existe déjà pour ce service.';
            }
        }

        // Règles médecin : actif, du même service, pas deux créneaux en même temps
        if (!$errors && $medecin) {
            $stmt = $this->db->prepare('SELECT id_service, actif FROM medecin WHERE id_medecin = :m LIMIT 1');
            $stmt->execute(['m' => $medecin]);
            $m = $stmt->fetch();
            if (!$m) {
                $errors[] = 'Médecin introuvable.';
            } elseif (!(int) $m['actif']) {
                $errors[] = 'Ce médecin est inactif : il ne peut pas recevoir de créneau.';
            } elseif ((int) $m['id_service'] !== $service) {
                $errors[] = 'Ce médecin n\'appartient pas au service choisi.';
            } else {
                $stmt = $this->db->prepare(
                    'SELECT id_horaire FROM creneau WHERE id_medecin = :m AND `date` = :d AND heure = :h AND id_horaire <> :id LIMIT 1'
                );
                $stmt->execute(['m' => $medecin, 'd' => $date, 'h' => $heure . ':00', 'id' => $existing ? $existing->getIdHoraire() : 0]);
                if ($stmt->fetch()) {
                    $errors[] = 'Ce médecin a déjà un créneau à cette date et cette heure.';
                }
            }
        }

        // Règle : un créneau réservé ne peut plus être déplacé ni rouvert à la main
        if (!$errors && $existing && $this->hasActiveRdv($existing->getIdHoraire())) {
            if ($existing->getDate() !== $date || $existing->getHeure() !== $heure || $existing->getIdService() !== $service
                || $existing->getIdMedecin() !== $medecin) {
                $errors[] = 'Ce créneau a un rendez-vous actif : service, médecin, date et heure ne peuvent pas être modifiés.';
            }
            $dispo = 0;
        }

        return [$errors, [
            'id_service' => $service, 'date' => $date, 'heure' => $heure . ':00',
            'recurrence' => $recurrence, 'disponibilite' => $dispo, 'id_medecin' => $medecin ?: null,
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
            'INSERT INTO creneau (id_service, `date`, heure, recurrence, disponibilite, id_medecin)
             VALUES (:id_service, :date, :heure, :recurrence, :disponibilite, :id_medecin)'
        );
        $stmt->execute($d);
        return [];
    }

    // ---------------- UPDATE ----------------
    public function update(int $id, array $post): array
    {
        $existing = $this->find($id);
        if (!$existing) {
            return ['Créneau introuvable.'];
        }
        [$errors, $d] = $this->validate($post, $existing);
        if ($errors) {
            return $errors;
        }
        $d['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE creneau SET id_service = :id_service, `date` = :date, heure = :heure,
             recurrence = :recurrence, disponibilite = :disponibilite, id_medecin = :id_medecin WHERE id_horaire = :id'
        );
        $stmt->execute($d);
        return [];
    }

    // ---------------- DELETE ----------------
    public function delete(int $id): array
    {
        if (!$this->find($id)) {
            return ['Créneau introuvable.'];
        }
        // Règle : on ne supprime pas un créneau lié à des rendez-vous (actifs ou historiques)
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM rendez_vous WHERE id_horaire = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ['Suppression impossible : des rendez-vous sont liés à ce créneau. Rendez-le plutôt indisponible.'];
        }
        $this->db->prepare('DELETE FROM creneau WHERE id_horaire = :id')->execute(['id' => $id]);
        return [];
    }

    // ---------------- Pages Back Office (appelées par le routeur index.php) ----------------
    public function adminIndex(): void
    {
        AuthController::requireRole('admin');
        $service = (int) ($_GET['service'] ?? 0);
        render('Creneau/admin_list', [
            'title' => 'Créneaux', 'active' => 'admin_creneaux',
            'liste' => $this->listWithStats($service ?: null), 'service' => $service,
        ], 'back');
    }

    /** Formulaire d'ajout (new) ou de modification (edit) d'un créneau. */
    public function adminForm(bool $editing): void
    {
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $creneau = $editing ? $this->find($id) : null;
        if ($editing && !$creneau) {
            flash('error', 'Créneau introuvable.');
            redirect('admin_creneaux');
        }
        $errors = [];
        $old = $creneau ? [
            'id_service' => $creneau->getIdService(), 'date' => $creneau->getDate(), 'heure' => $creneau->getHeure(),
            'recurrence' => $creneau->getRecurrence(), 'disponibilite' => $creneau->isDisponible() ? '1' : '0',
            'id_medecin' => $creneau->getIdMedecin(),
        ] : ['id_service' => 0, 'date' => '', 'heure' => '', 'recurrence' => 'aucune', 'disponibilite' => '1', 'id_medecin' => 0];
        if (isPost()) {
            $old = [
                'id_service' => (int) ($_POST['id_service'] ?? 0), 'date' => $_POST['date'] ?? '', 'heure' => $_POST['heure'] ?? '',
                'recurrence' => $_POST['recurrence'] ?? 'aucune', 'disponibilite' => $_POST['disponibilite'] ?? '0',
                'id_medecin' => (int) ($_POST['id_medecin'] ?? 0),
            ];
            $errors = $editing ? $this->update($id, $_POST) : $this->create($_POST);
            if (!$errors) {
                flash('success', $editing ? 'Créneau modifié.' : 'Créneau ajouté.');
                redirect('admin_creneaux');
            }
        }
        render('Creneau/admin_form', [
            'title' => $editing ? 'Modifier un créneau' : 'Ajouter un créneau', 'active' => 'admin_creneaux',
            'editing' => $editing, 'id' => $id, 'old' => $old, 'errors' => $errors,
            'medecins' => (new MedecinController())->listActive(),
        ], 'back');
    }

    public function adminDelete(): void
    {
        AuthController::requireRole('admin');
        if (isPost()) {
            $errors = $this->delete((int) ($_POST['id'] ?? 0));
            $errors ? flash('error', $errors[0]) : flash('success', 'Créneau supprimé.');
        }
        redirect('admin_creneaux');
    }
}
