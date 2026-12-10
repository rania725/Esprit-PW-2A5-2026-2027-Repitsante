<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Ordonnance.php';
require_once __DIR__ . '/FicheMedicaleController.php';

class OrdonnanceController
{
    public function addOrdonnance(Ordonnance $ordonnance): int
    {
        $sql = 'INSERT INTO Ordonnance (medicaments, `date`, conseils, id_fiche)
                VALUES (:medicaments, :date, :conseils, :id_fiche)';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute([
                'medicaments' => $ordonnance->getMedicaments(),
                'date' => $ordonnance->getDate(),
                'conseils' => $ordonnance->getConseils(),
                'id_fiche' => $ordonnance->getIdFiche(),
            ]);
            return (int) config::getConnexion()->lastInsertId();
        } catch (PDOException $exception) {
            error_log('OrdonnanceController addOrdonnance: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getAllOrdonnances(array $filters = [], ?int $userId = null): array
    {
        $sql = 'SELECT o.*, f.type_sanguin, f.maladies, f.id_user
                FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE 1 = 1';
        $parameters = [];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (o.medicaments LIKE :search_medicaments OR o.conseils LIKE :search_conseils)';
            $search = '%' . $filters['search'] . '%';
            $parameters['search_medicaments'] = $search;
            $parameters['search_conseils'] = $search;
        }
        if (!empty($filters['date'])) {
            $sql .= ' AND o.`date` = :date';
            $parameters['date'] = $filters['date'];
        }
        $sql .= ' ORDER BY o.`date` DESC, o.id_ordonnance DESC';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($parameters);
            return $query->fetchAll();
        } catch (PDOException $exception) {
            error_log('OrdonnanceController getAllOrdonnances: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getOrdonnanceById(int $id, ?int $userId = null): ?array
    {
        $sql = 'SELECT o.*, f.type_sanguin, f.maladies, f.description AS fiche_description,
                       f.`date` AS fiche_date, f.id_user
                FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE o.id_ordonnance = :id';
        $parameters = ['id' => $id];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($parameters);
            $ordonnance = $query->fetch();
            return $ordonnance ?: null;
        } catch (PDOException $exception) {
            error_log('OrdonnanceController getOrdonnanceById: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function updateOrdonnance(Ordonnance $ordonnance, int $id): void
    {
        $sql = 'UPDATE Ordonnance
                SET medicaments = :medicaments, `date` = :date,
                    conseils = :conseils, id_fiche = :id_fiche
                WHERE id_ordonnance = :id';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute([
                'id' => $id,
                'medicaments' => $ordonnance->getMedicaments(),
                'date' => $ordonnance->getDate(),
                'conseils' => $ordonnance->getConseils(),
                'id_fiche' => $ordonnance->getIdFiche(),
            ]);
        } catch (PDOException $exception) {
            error_log('OrdonnanceController updateOrdonnance: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function deleteOrdonnance(int $id): void
    {
        try {
            $query = config::getConnexion()->prepare('DELETE FROM Ordonnance WHERE id_ordonnance = :id');
            $query->execute(['id' => $id]);
        } catch (PDOException $exception) {
            error_log('OrdonnanceController deleteOrdonnance: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function ficheMedicaleExiste(int $id): bool
    {
        try {
            $query = config::getConnexion()->prepare('SELECT 1 FROM FicheMedicale WHERE id_fiche = :id');
            $query->execute(['id' => $id]);
            return (bool) $query->fetchColumn();
        } catch (PDOException $exception) {
            error_log('OrdonnanceController ficheMedicaleExiste: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function statisticsByMonth(): array
    {
        try {
            return config::getConnexion()->query(
                "SELECT DATE_FORMAT(`date`, '%Y-%m') AS mois, COUNT(*) AS total
                 FROM Ordonnance
                 WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
                 GROUP BY DATE_FORMAT(`date`, '%Y-%m')
                 ORDER BY mois"
            )->fetchAll();
        } catch (PDOException $exception) {
            error_log('OrdonnanceController statisticsByMonth: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function countAll(): int
    {
        try {
            return (int) config::getConnexion()->query('SELECT COUNT(*) FROM Ordonnance')->fetchColumn();
        } catch (PDOException $exception) {
            error_log('OrdonnanceController countAll: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function index(): void
    {
        require_role('doctor');
        $filters = $this->filters();
        render('BackOffice/prescriptions', [
            'prescriptions' => $this->getAllOrdonnances($filters),
            'filters' => $filters,
        ], 'back');
    }

    public function myOrdonnances(): void
    {
        require_role('patient');
        render('FrontOffice/my_prescriptions', [
            'prescriptions' => $this->getAllOrdonnances([], (int) $_SESSION['demo_user_id']),
        ], 'front');
    }

    public function show(int $id, bool $front = false): void
    {
        $userId = null;
        if ($front) {
            require_role('patient');
            $userId = (int) $_SESSION['demo_user_id'];
        } else {
            require_role('doctor');
        }
        $ordonnance = $this->getOrdonnanceById($id, $userId);
        if (!$ordonnance) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Ordonnance introuvable.'], $front ? 'front' : 'back');
            return;
        }
        render($front ? 'FrontOffice/prescription_detail' : 'BackOffice/prescription_detail', [
            'prescription' => $ordonnance,
        ], $front ? 'front' : 'back');
    }

    public function form(?int $id = null): void
    {
        require_role('doctor');
        $ordonnance = $id ? $this->getOrdonnanceById($id) : [
            'medicaments' => '', 'date' => date('Y-m-d'), 'conseils' => '', 'id_fiche' => '',
        ];
        if (!$ordonnance) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Ordonnance introuvable.'], 'back');
            return;
        }
        $errors = $_SESSION['form_errors'] ?? [];
        $old = $_SESSION['form_old'] ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_old']);
        $ordonnance = array_merge($ordonnance, $old);
        render('BackOffice/prescription_form', [
            'prescription' => $ordonnance,
            'records' => (new FicheMedicaleController())->getAllFichesMedicales(),
            'errors' => $errors,
            'editing' => $id !== null,
        ], 'back');
    }

    public function save(?int $id = null): void
    {
        require_role('doctor');
        verify_csrf();
        $data = [
            'medicaments' => trim((string) ($_POST['medicaments'] ?? '')),
            'date' => trim((string) ($_POST['date'] ?? '')),
            'conseils' => trim((string) ($_POST['conseils'] ?? '')),
            'id_fiche' => filter_var($_POST['id_fiche'] ?? null, FILTER_VALIDATE_INT),
        ];
        $errors = [];
        if ($data['medicaments'] === '') {
            $errors['medicaments'] = 'Le champ medicaments est obligatoire.';
        }
        if ($data['conseils'] === '') {
            $errors['conseils'] = 'Le champ conseils est obligatoire.';
        }
        if ($data['date'] === '' || !valid_date($data['date']) || $data['date'] > date('Y-m-d')) {
            $errors['date'] = 'Saisissez une date valide qui ne se trouve pas dans le futur.';
        }
        if (!$data['id_fiche'] || !$this->ficheMedicaleExiste((int) $data['id_fiche'])) {
            $errors['id_fiche'] = 'Choisissez une fiche medicale existante.';
        }
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_old'] = array_map(static fn($value) => $value === false ? '' : $value, $data);
            redirect($id ? 'prescription-edit' : 'prescription-create', $id ? ['id' => $id] : []);
        }

        $ordonnance = new Ordonnance(
            $data['medicaments'],
            $data['date'],
            $data['conseils'],
            (int) $data['id_fiche']
        );
        if ($id) {
            if (!$this->getOrdonnanceById($id)) {
                http_response_code(404);
                render('shared/not_found', ['message' => 'Ordonnance introuvable.'], 'back');
                return;
            }
            $this->updateOrdonnance($ordonnance, $id);
            flash('success', 'Ordonnance mise a jour.');
            redirect('prescription-detail', ['id' => $id]);
        }
        $newId = $this->addOrdonnance($ordonnance);
        flash('success', 'Ordonnance ajoutee.');
        redirect('prescription-detail', ['id' => $newId]);
    }

    public function delete(): never
    {
        require_role('doctor');
        verify_csrf();
        $id = filter_var($_POST['id_ordonnance'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->getOrdonnanceById((int) $id)) {
            flash('error', 'L ordonnance demandee est introuvable.');
            redirect('prescriptions');
        }
        $this->deleteOrdonnance((int) $id);
        flash('success', 'Ordonnance supprimee.');
        redirect('prescriptions');
    }

    public function download(int $id): never
    {
        require_role('patient');
        $ordonnance = $this->getOrdonnanceById($id, (int) $_SESSION['demo_user_id']);
        if (!$ordonnance) {
            http_response_code(404);
            exit('Ordonnance introuvable.');
        }
        PdfDownload::send($ordonnance);
    }

    private function filters(): array
    {
        $date = trim((string) ($_GET['date'] ?? ''));
        return [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'date' => $date !== '' && valid_date($date) ? $date : '',
        ];
    }
}
