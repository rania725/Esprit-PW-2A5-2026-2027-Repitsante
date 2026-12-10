<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/FicheMedicale.php';

class FicheMedicaleController
{
    public function addFicheMedicale(FicheMedicale $fiche): int
    {
        $sql = 'INSERT INTO FicheMedicale (type_sanguin, maladies, description, `date`, id_user)
                VALUES (:type_sanguin, :maladies, :description, :date, :id_user)';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute([
                'type_sanguin' => $fiche->getTypeSanguin(),
                'maladies' => $fiche->getMaladies(),
                'description' => $fiche->getDescription(),
                'date' => $fiche->getDate(),
                'id_user' => $fiche->getIdUser(),
            ]);
            return (int) config::getConnexion()->lastInsertId();
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController addFicheMedicale: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getAllFichesMedicales(array $filters = [], ?int $userId = null): array
    {
        $sql = 'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
                FROM FicheMedicale f
                LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
                WHERE 1 = 1';
        $parameters = [];

        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (f.maladies LIKE :search_maladies OR f.description LIKE :search_description OR CAST(f.id_user AS CHAR) LIKE :search_user)';
            $search = '%' . $filters['search'] . '%';
            $parameters['search_maladies'] = $search;
            $parameters['search_description'] = $search;
            $parameters['search_user'] = $search;
        }
        if (!empty($filters['type_sanguin'])) {
            $sql .= ' AND f.type_sanguin = :type_sanguin';
            $parameters['type_sanguin'] = $filters['type_sanguin'];
        }
        if (!empty($filters['date'])) {
            $sql .= ' AND f.`date` = :date';
            $parameters['date'] = $filters['date'];
        }
        $sql .= ' GROUP BY f.id_fiche ORDER BY f.`date` DESC, f.id_fiche DESC';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($parameters);
            return $query->fetchAll();
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController getAllFichesMedicales: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getFicheMedicaleById(int $id, ?int $userId = null): ?array
    {
        $sql = 'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
                FROM FicheMedicale f
                LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
                WHERE f.id_fiche = :id';
        $parameters = ['id' => $id];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        $sql .= ' GROUP BY f.id_fiche';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($parameters);
            $fiche = $query->fetch();
            return $fiche ?: null;
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController getFicheMedicaleById: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getFicheMedicaleByUserId(int $userId): ?array
    {
        $sql = 'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
                FROM FicheMedicale f
                LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
                WHERE f.id_user = :user_id
                GROUP BY f.id_fiche
                ORDER BY f.id_fiche DESC LIMIT 1';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['user_id' => $userId]);
            $fiche = $query->fetch();
            return $fiche ?: null;
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController getFicheMedicaleByUserId: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function getOrdonnancesByFiche(int $ficheId, ?int $userId = null): array
    {
        $sql = 'SELECT o.*, f.id_fiche FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE f.id_fiche = :fiche_id';
        $parameters = ['fiche_id' => $ficheId];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        $sql .= ' ORDER BY o.`date` DESC, o.id_ordonnance DESC';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($parameters);
            return $query->fetchAll();
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController getOrdonnancesByFiche: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function updateFicheMedicale(FicheMedicale $fiche, int $id): void
    {
        $sql = 'UPDATE FicheMedicale
                SET type_sanguin = :type_sanguin, maladies = :maladies,
                    description = :description, `date` = :date, id_user = :id_user
                WHERE id_fiche = :id';

        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute([
                'id' => $id,
                'type_sanguin' => $fiche->getTypeSanguin(),
                'maladies' => $fiche->getMaladies(),
                'description' => $fiche->getDescription(),
                'date' => $fiche->getDate(),
                'id_user' => $fiche->getIdUser(),
            ]);
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController updateFicheMedicale: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function deleteFicheMedicale(int $id): void
    {
        try {
            $query = config::getConnexion()->prepare('DELETE FROM FicheMedicale WHERE id_fiche = :id');
            $query->execute(['id' => $id]);
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController deleteFicheMedicale: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function statistics(): array
    {
        try {
            $db = config::getConnexion();
            $total = (int) $db->query('SELECT COUNT(*) FROM FicheMedicale')->fetchColumn();
            $bloodTypes = $db->query(
                'SELECT type_sanguin, COUNT(*) AS total FROM FicheMedicale
                 GROUP BY type_sanguin ORDER BY type_sanguin'
            )->fetchAll();
            return ['total' => $total, 'blood_types' => $bloodTypes];
        } catch (PDOException $exception) {
            error_log('FicheMedicaleController statistics: ' . $exception->getMessage());
            throw $exception;
        }
    }

    public function index(): void
    {
        require_role('doctor');
        $filters = $this->recordFilters();
        render('BackOffice/records', [
            'records' => $this->getAllFichesMedicales($filters),
            'filters' => $filters,
        ], 'back');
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

        $fiche = $this->getFicheMedicaleById($id, $userId);
        if (!$fiche) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Fiche medicale introuvable.'], $front ? 'front' : 'back');
            return;
        }
        render($front ? 'FrontOffice/record_detail' : 'BackOffice/record_detail', [
            'record' => $fiche,
            'prescriptions' => $this->getOrdonnancesByFiche((int) $fiche['id_fiche'], $userId),
        ], $front ? 'front' : 'back');
    }

    public function myRecord(): void
    {
        require_role('patient');
        $fiche = $this->getFicheMedicaleByUserId((int) $_SESSION['demo_user_id']);
        render('FrontOffice/my_record', ['record' => $fiche], 'front');
    }

    public function form(?int $id = null): void
    {
        require_role('doctor');
        $fiche = $id ? $this->getFicheMedicaleById($id) : [
            'type_sanguin' => '', 'maladies' => '', 'description' => '',
            'date' => date('Y-m-d'), 'id_user' => '',
        ];
        if (!$fiche) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Fiche medicale introuvable.'], 'back');
            return;
        }

        $errors = $_SESSION['form_errors'] ?? [];
        $old = $_SESSION['form_old'] ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_old']);
        $fiche = array_merge($fiche, $old);
        render('BackOffice/record_form', [
            'record' => $fiche,
            'errors' => $errors,
            'editing' => $id !== null,
        ], 'back');
    }

    public function save(?int $id = null): void
    {
        require_role('doctor');
        verify_csrf();
        $data = [
            'type_sanguin' => trim((string) ($_POST['type_sanguin'] ?? '')),
            'maladies' => trim((string) ($_POST['maladies'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'date' => trim((string) ($_POST['date'] ?? '')),
            'id_user' => filter_var($_POST['id_user'] ?? null, FILTER_VALIDATE_INT),
        ];
        $errors = [];
        if (!in_array($data['type_sanguin'], allowed_blood_types(), true)) {
            $errors['type_sanguin'] = 'Selectionnez un groupe sanguin valide.';
        }
        foreach (['maladies' => 'Le champ maladies est obligatoire.', 'description' => 'La description est obligatoire.'] as $field => $message) {
            if ($data[$field] === '') {
                $errors[$field] = $message;
            }
        }
        if ($data['date'] === '' || !valid_date($data['date']) || $data['date'] > date('Y-m-d')) {
            $errors['date'] = 'Saisissez une date valide qui ne se trouve pas dans le futur.';
        }
        if (!$data['id_user'] || !in_array($data['id_user'], [9001, 9002], true)) {
            $errors['id_user'] = 'Utilisez un identifiant fictif disponible : 9001 ou 9002.';
        }
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_old'] = array_map(static fn($value) => $value === false ? '' : $value, $data);
            redirect($id ? 'record-edit' : 'record-create', $id ? ['id' => $id] : []);
        }

        $fiche = new FicheMedicale(
            $data['type_sanguin'],
            $data['maladies'],
            $data['description'],
            $data['date'],
            (int) $data['id_user']
        );
        if ($id) {
            if (!$this->getFicheMedicaleById($id)) {
                http_response_code(404);
                render('shared/not_found', ['message' => 'Fiche medicale introuvable.'], 'back');
                return;
            }
            $this->updateFicheMedicale($fiche, $id);
            flash('success', 'Fiche medicale mise a jour.');
            redirect('record-detail', ['id' => $id]);
        }
        $newId = $this->addFicheMedicale($fiche);
        flash('success', 'Fiche medicale ajoutee.');
        redirect('record-detail', ['id' => $newId]);
    }

    public function delete(): never
    {
        require_role('doctor');
        verify_csrf();
        $id = filter_var($_POST['id_fiche'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->getFicheMedicaleById((int) $id)) {
            flash('error', 'La fiche medicale demandee est introuvable.');
            redirect('records');
        }
        $this->deleteFicheMedicale((int) $id);
        flash('success', 'Fiche medicale et ordonnances associees supprimees.');
        redirect('records');
    }

    private function recordFilters(): array
    {
        $date = trim((string) ($_GET['date'] ?? ''));
        if ($date !== '' && !valid_date($date)) {
            $date = '';
        }
        $blood = trim((string) ($_GET['type_sanguin'] ?? ''));
        return [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'type_sanguin' => in_array($blood, allowed_blood_types(), true) ? $blood : '',
            'date' => $date,
        ];
    }
}
