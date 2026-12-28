<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/RendezVousModel.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/CreneauController.php';

/**
 * Controller/RendezVousController.php
 * CRUD de l'entité Rendez-vous (jointure avec creneau et users) + règles métiers.
 */
class RendezVousController
{
    private PDO $db;
    private const UPLOAD_DIR = __DIR__ . '/../uploads/';
    private const MAX_SIZE = 2097152; // 2 Mo
    private const TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------------- READ ----------------
    private const JOIN_SELECT = 'SELECT r.id_rendez_vous, r.motif, r.piece_jointe, r.statut, r.created_at,
                u.id AS id_patient, u.username, u.email,
                c.id_horaire, c.id_service, c.`date`, c.heure, c.recurrence,
                m.nom AS m_nom, m.prenom AS m_prenom
            FROM rendez_vous r
            JOIN users u ON u.id = r.id_patient
            JOIN creneau c ON c.id_horaire = r.id_horaire
            LEFT JOIN medecin m ON m.id_medecin = c.id_medecin';

    public function find(int $id): ?RendezVousModel
    {
        $stmt = $this->db->prepare('SELECT * FROM rendez_vous WHERE id_rendez_vous = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? RendezVousModel::fromArray($row) : null;
    }

    /** Un rendez-vous avec les infos jointes (créneau + patient). */
    public function findJoined(int $id): ?array
    {
        $stmt = $this->db->prepare(self::JOIN_SELECT . ' WHERE r.id_rendez_vous = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Liste jointe (back office) avec recherche/filtres. */
    public function listJoined(array $f = []): array
    {
        $where = [];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(u.username LIKE :q OR u.email LIKE :q OR r.motif LIKE :q)';
            $params['q'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['statut']) && in_array($f['statut'], ['actif', 'annule'], true)) {
            $where[] = 'r.statut = :statut';
            $params['statut'] = $f['statut'];
        }
        if (!empty($f['service'])) {
            $where[] = 'c.id_service = :service';
            $params['service'] = (int) $f['service'];
        }
        $sql = self::JOIN_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY c.`date` DESC, c.heure DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Liste jointe des rendez-vous d'un patient (front office). */
    public function listByPatient(int $patientId): array
    {
        $stmt = $this->db->prepare(self::JOIN_SELECT . ' WHERE r.id_patient = :p ORDER BY c.`date` ASC, c.heure ASC');
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function listRecent(int $limit = 5): array
    {
        return $this->db->query(self::JOIN_SELECT . ' ORDER BY r.created_at DESC, r.id_rendez_vous DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    // ---------------- Outils internes ----------------
    private function validateMotif(string $motif): ?string
    {
        $len = mb_strlen($motif);
        if ($len < 5 || $len > 255) {
            return 'Le motif doit contenir entre 5 et 255 caractères.';
        }
        return null;
    }

    /** Vérifie le fichier envoyé (sans le déplacer). @return array{0:?string,1:?string} [erreur, extension] */
    private function checkUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ["Erreur lors de l'envoi du fichier.", null];
        }
        if ($file['size'] > self::MAX_SIZE) {
            return ['La pièce jointe ne doit pas dépasser 2 Mo.', null];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            return ['Format accepté : PDF, JPG ou PNG.', null];
        }
        return [null, self::TYPES[$mime]];
    }

    private function storeUpload(array $file, string $ext): ?string
    {
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], self::UPLOAD_DIR . $name) ? $name : null;
    }

    private function removeFile(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $name)) {
            @unlink(self::UPLOAD_DIR . $name);
        }
    }

    private function setDisponibilite(int $idHoraire, int $value): void
    {
        $this->db->prepare('UPDATE creneau SET disponibilite = :v WHERE id_horaire = :id')
                 ->execute(['v' => $value, 'id' => $idHoraire]);
    }

    // ---------------- CREATE ----------------
    /**
     * Réserve un créneau.
     * Règles : créneau libre et futur, un patient ne peut pas avoir deux rendez-vous actifs au même moment.
     * Le créneau devient indisponible (transaction + verrou).
     */
    public function book(array $post, array $files, int $patientId): array
    {
        $errors = [];
        $idHoraire = (int) ($post['id_horaire'] ?? 0);
        $motif = trim($post['motif'] ?? '');

        if ($idHoraire <= 0) {
            $errors[] = 'Veuillez choisir un créneau.';
        }
        if ($e = $this->validateMotif($motif)) {
            $errors[] = $e;
        }
        $chk = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'user'");
        $chk->execute(['id' => $patientId]);
        if (!$chk->fetch()) {
            $errors[] = 'Patient invalide.';
        }
        [$fileError, $ext] = $this->checkUpload($files['piece_jointe'] ?? []);
        if ($fileError) {
            $errors[] = $fileError;
        }
        if ($errors) {
            return $errors;
        }

        $stored = null;
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT * FROM creneau WHERE id_horaire = :id FOR UPDATE');
            $stmt->execute(['id' => $idHoraire]);
            $c = $stmt->fetch();

            if (!$c) {
                $errors[] = 'Créneau introuvable.';
            } elseif ((int) $c['disponibilite'] !== 1) {
                $errors[] = "Ce créneau n'est plus disponible.";
            } elseif ($c['date'] . ' ' . $c['heure'] <= date('Y-m-d H:i:s')) {
                $errors[] = 'Ce créneau est déjà passé.';
            } else {
                $stmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM rendez_vous r JOIN creneau c ON c.id_horaire = r.id_horaire
                     WHERE r.id_patient = :p AND r.statut = 'actif' AND c.`date` = :d AND c.heure = :h"
                );
                $stmt->execute(['p' => $patientId, 'd' => $c['date'], 'h' => $c['heure']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $errors[] = 'Ce patient a déjà un rendez-vous à cette date et à cette heure.';
                }
            }

            if ($errors) {
                $this->db->rollBack();
                return $errors;
            }

            if ($ext) {
                $stored = $this->storeUpload($files['piece_jointe'], $ext);
                if (!$stored) {
                    $this->db->rollBack();
                    return ["Impossible d'enregistrer la pièce jointe."];
                }
            }

            $this->db->prepare(
                'INSERT INTO rendez_vous (id_patient, id_horaire, motif, piece_jointe) VALUES (:p, :h, :m, :f)'
            )->execute(['p' => $patientId, 'h' => $idHoraire, 'm' => $motif, 'f' => $stored]);
            $this->setDisponibilite($idHoraire, 0);
            $this->db->commit();
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removeFile($stored);
            return ["Une erreur est survenue lors de l'enregistrement."];
        }
    }

    // ---------------- UPDATE ----------------
    /**
     * Modifie motif / pièce jointe (patient propriétaire ou admin).
     * L'admin peut aussi changer le statut (libère ou reprend le créneau).
     */
    public function update(int $id, array $post, array $files, bool $isAdmin, int $userId): array
    {
        $rdv = $this->find($id);
        if (!$rdv) {
            return ['Rendez-vous introuvable.'];
        }
        if (!$isAdmin && $rdv->getIdPatient() !== $userId) {
            return ['Accès refusé à ce rendez-vous.'];
        }
        if (!$isAdmin && $rdv->getStatut() !== 'actif') {
            return ['Un rendez-vous annulé ne peut plus être modifié.'];
        }

        $errors = [];
        $motif = trim($post['motif'] ?? '');
        if ($e = $this->validateMotif($motif)) {
            $errors[] = $e;
        }
        $newStatut = $rdv->getStatut();
        if ($isAdmin && isset($post['statut'])) {
            if (!in_array($post['statut'], ['actif', 'annule'], true)) {
                $errors[] = 'Statut invalide.';
            } else {
                $newStatut = $post['statut'];
            }
        }
        [$fileError, $ext] = $this->checkUpload($files['piece_jointe'] ?? []);
        if ($fileError) {
            $errors[] = $fileError;
        }
        if ($errors) {
            return $errors;
        }

        $newFile = null;
        try {
            $this->db->beginTransaction();

            if ($newStatut !== $rdv->getStatut()) {
                $stmt = $this->db->prepare('SELECT * FROM creneau WHERE id_horaire = :id FOR UPDATE');
                $stmt->execute(['id' => $rdv->getIdHoraire()]);
                $c = $stmt->fetch();
                if ($newStatut === 'annule') {
                    $this->setDisponibilite($rdv->getIdHoraire(), 1);
                } else { // réactivation : le créneau doit être libre et futur
                    if (!$c || (int) $c['disponibilite'] !== 1 || $c['date'] . ' ' . $c['heure'] <= date('Y-m-d H:i:s')) {
                        $this->db->rollBack();
                        return ['Réactivation impossible : le créneau est déjà pris ou passé.'];
                    }
                    $this->setDisponibilite($rdv->getIdHoraire(), 0);
                }
            }

            $file = $rdv->getPieceJointe();
            if ($ext) {
                $newFile = $this->storeUpload($files['piece_jointe'], $ext);
                if (!$newFile) {
                    $this->db->rollBack();
                    return ["Impossible d'enregistrer la pièce jointe."];
                }
                $file = $newFile;
            } elseif (!empty($post['remove_file'])) {
                $file = null;
            }

            $this->db->prepare('UPDATE rendez_vous SET motif = :m, piece_jointe = :f, statut = :s WHERE id_rendez_vous = :id')
                     ->execute(['m' => $motif, 'f' => $file, 's' => $newStatut, 'id' => $id]);
            $this->db->commit();

            if ($file !== $rdv->getPieceJointe()) {
                $this->removeFile($rdv->getPieceJointe());
            }
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removeFile($newFile);
            return ['Une erreur est survenue lors de la modification.'];
        }
    }

    // ---------------- Annulation (front office) ----------------
    /** Règle : le patient ne peut pas annuler moins de 24 h avant le rendez-vous. */
    public function cancel(int $id, int $userId): array
    {
        $rdv = $this->findJoined($id);
        if (!$rdv || (int) $rdv['id_patient'] !== $userId) {
            return ['Rendez-vous introuvable.'];
        }
        if ($rdv['statut'] !== 'actif') {
            return ['Ce rendez-vous est déjà annulé.'];
        }
        if (strtotime($rdv['date'] . ' ' . $rdv['heure']) - time() < 86400) {
            return ["Annulation impossible moins de 24 h avant le rendez-vous. Contactez le service."];
        }
        try {
            $this->db->beginTransaction();
            $this->db->prepare("UPDATE rendez_vous SET statut = 'annule' WHERE id_rendez_vous = :id")->execute(['id' => $id]);
            $this->setDisponibilite((int) $rdv['id_horaire'], 1);
            $this->db->commit();
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ["Une erreur est survenue lors de l'annulation."];
        }
    }

    // ---------------- DELETE (back office) ----------------
    public function delete(int $id): array
    {
        $rdv = $this->find($id);
        if (!$rdv) {
            return ['Rendez-vous introuvable.'];
        }
        try {
            $this->db->beginTransaction();
            if ($rdv->getStatut() === 'actif') {
                $this->setDisponibilite($rdv->getIdHoraire(), 1);
            }
            $this->db->prepare('DELETE FROM rendez_vous WHERE id_rendez_vous = :id')->execute(['id' => $id]);
            $this->db->commit();
            $this->removeFile($rdv->getPieceJointe());
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['Une erreur est survenue lors de la suppression.'];
        }
    }

    // ---------------- Pages Front Office (patient) ----------------
    public function frontList(): void
    {
        AuthController::requireRole('user');
        render('RendezVous/front_list', [
            'title' => 'Mes rendez-vous', 'liste' => $this->listByPatient(AuthController::userId()),
        ]);
    }

    public function frontNew(): void
    {
        AuthController::requireRole('user');
        $errors = [];
        $old = ['id_horaire' => (int) ($_GET['creneau'] ?? 0), 'motif' => ''];
        if (isPost()) {
            $old = ['id_horaire' => (int) ($_POST['id_horaire'] ?? 0), 'motif' => $_POST['motif'] ?? ''];
            $errors = $this->book($_POST, $_FILES, AuthController::userId());
            if (!$errors) {
                flash('success', 'Votre rendez-vous est confirmé.');
                redirect('mes_rdv');
            }
        }
        $creneau = (new CreneauController())->find($old['id_horaire']);
        if (!$creneau || (!isPost() && !$creneau->isDisponible())) {
            flash('error', "Ce créneau n'est plus disponible.");
            redirect('accueil');
        }
        render('RendezVous/front_form', [
            'title' => 'Prendre rendez-vous', 'mode' => 'new', 'creneau' => $creneau,
            'old' => $old, 'errors' => $errors, 'rdv' => null,
        ]);
    }

    public function frontEdit(): void
    {
        AuthController::requireRole('user');
        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->findJoined($id);
        if (!$rdv || (int) $rdv['id_patient'] !== AuthController::userId() || $rdv['statut'] !== 'actif') {
            flash('error', 'Rendez-vous introuvable ou non modifiable.');
            redirect('mes_rdv');
        }
        $errors = [];
        $old = ['id_horaire' => (int) $rdv['id_horaire'], 'motif' => $rdv['motif']];
        if (isPost()) {
            $old['motif'] = $_POST['motif'] ?? '';
            $errors = $this->update($id, $_POST, $_FILES, false, AuthController::userId());
            if (!$errors) {
                flash('success', 'Rendez-vous modifié.');
                redirect('mes_rdv');
            }
        }
        render('RendezVous/front_form', [
            'title' => 'Modifier mon rendez-vous', 'mode' => 'edit',
            'creneau' => (new CreneauController())->find((int) $rdv['id_horaire']),
            'old' => $old, 'errors' => $errors, 'rdv' => $rdv,
        ]);
    }

    public function frontCancel(): void
    {
        AuthController::requireRole('user');
        if (isPost()) {
            $errors = $this->cancel((int) ($_POST['id'] ?? 0), AuthController::userId());
            $errors ? flash('error', $errors[0]) : flash('success', 'Rendez-vous annulé.');
        }
        redirect('mes_rdv');
    }

    // ---------------- Pages Back Office (admin) ----------------
    public function adminIndex(): void
    {
        AuthController::requireRole('admin');
        $filters = [
            'q' => trim($_GET['q'] ?? ''), 'statut' => $_GET['statut'] ?? '', 'service' => (int) ($_GET['service'] ?? 0),
        ];
        render('RendezVous/admin_list', [
            'title' => 'Rendez-vous', 'active' => 'admin_rdv',
            'liste' => $this->listJoined($filters), 'filters' => $filters,
        ], 'back');
    }

    public function adminNew(): void
    {
        AuthController::requireRole('admin');
        $errors = [];
        $old = ['id_patient' => 0, 'id_horaire' => (int) ($_GET['creneau'] ?? 0), 'motif' => ''];
        if (isPost()) {
            $old = [
                'id_patient' => (int) ($_POST['id_patient'] ?? 0),
                'id_horaire' => (int) ($_POST['id_horaire'] ?? 0), 'motif' => $_POST['motif'] ?? '',
            ];
            $errors = $this->book($_POST, $_FILES, $old['id_patient']);
            if (!$errors) {
                flash('success', 'Rendez-vous créé.');
                redirect('admin_rdv');
            }
        }
        render('RendezVous/admin_form', [
            'title' => 'Ajouter un rendez-vous', 'active' => 'admin_rdv', 'mode' => 'new', 'old' => $old,
            'errors' => $errors, 'rdv' => null,
            'patients' => (new AuthController())->listPatients(), 'libres' => (new CreneauController())->listAvailable(),
        ], 'back');
    }

    public function adminEdit(): void
    {
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->findJoined($id);
        if (!$rdv) {
            flash('error', 'Rendez-vous introuvable.');
            redirect('admin_rdv');
        }
        $errors = [];
        $old = ['motif' => $rdv['motif'], 'statut' => $rdv['statut']];
        if (isPost()) {
            $old = ['motif' => $_POST['motif'] ?? '', 'statut' => $_POST['statut'] ?? $rdv['statut']];
            $errors = $this->update($id, $_POST, $_FILES, true, AuthController::userId());
            if (!$errors) {
                flash('success', 'Rendez-vous modifié.');
                redirect('admin_rdv');
            }
        }
        render('RendezVous/admin_form', [
            'title' => 'Modifier un rendez-vous', 'active' => 'admin_rdv', 'mode' => 'edit', 'old' => $old,
            'errors' => $errors, 'rdv' => $rdv, 'patients' => [], 'libres' => [],
        ], 'back');
    }

    public function adminDelete(): void
    {
        AuthController::requireRole('admin');
        if (isPost()) {
            $errors = $this->delete((int) ($_POST['id'] ?? 0));
            $errors ? flash('error', $errors[0]) : flash('success', 'Rendez-vous supprimé.');
        }
        redirect('admin_rdv');
    }
}
