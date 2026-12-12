<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/services.php';
require_once __DIR__ . '/../models/CreneauModel.php';

/**
 * controllers/CreneauController.php
 * CRUD de l'entité Créneau + règles métiers.
 */
class CreneauController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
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
        $sql = 'SELECT * FROM creneau
                WHERE disponibilite = 1 AND TIMESTAMP(`date`, heure) > NOW()
                ORDER BY `date`, heure';
        return $this->db->query($sql)->fetchAll();
    }

    /** Tous les créneaux + nombre de rendez-vous actifs liés (jointure LEFT JOIN, back office). */
    public function listWithStats(?int $serviceId = null): array
    {
        $sql = "SELECT c.*, COUNT(r.id_rendez_vous) AS nb_rdv
                FROM creneau c
                LEFT JOIN rendez_vous r ON r.id_horaire = c.id_horaire AND r.statut = 'actif'";
        $params = [];
        if ($serviceId) {
            $sql .= ' WHERE c.id_service = :s';
            $params['s'] = $serviceId;
        }
        $sql .= ' GROUP BY c.id_horaire ORDER BY c.`date` DESC, c.heure DESC';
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

        // Règle : un créneau réservé ne peut plus être déplacé ni rouvert à la main
        if (!$errors && $existing && $this->hasActiveRdv($existing->getIdHoraire())) {
            if ($existing->getDate() !== $date || $existing->getHeure() !== $heure || $existing->getIdService() !== $service) {
                $errors[] = 'Ce créneau a un rendez-vous actif : service, date et heure ne peuvent pas être modifiés.';
            }
            $dispo = 0;
        }

        return [$errors, [
            'id_service' => $service, 'date' => $date, 'heure' => $heure . ':00',
            'recurrence' => $recurrence, 'disponibilite' => $dispo,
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
            'INSERT INTO creneau (id_service, `date`, heure, recurrence, disponibilite)
             VALUES (:id_service, :date, :heure, :recurrence, :disponibilite)'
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
             recurrence = :recurrence, disponibilite = :disponibilite WHERE id_horaire = :id'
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
}
