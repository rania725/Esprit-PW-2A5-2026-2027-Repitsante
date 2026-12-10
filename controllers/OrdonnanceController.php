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

    public function searchMedicines(): never
    {
        $term = $_GET['q'] ?? '';
        if (!is_string($term) || strlen($term) > 240) {
            $this->jsonResponse(['error' => 'Saisissez un nom de médicament valide.'], 400);
        }

        $term = preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', trim($term)) ?? '';
        $term = trim(preg_replace('/\s+/u', ' ', $term) ?? '');
        if (strlen($term) < 2) {
            $this->jsonResponse(['error' => 'Saisissez au moins deux caractères.'], 400);
        }

        $apiKey = trim((string) getenv('OPENFDA_API_KEY'));
        if ($apiKey === '') {
            $this->jsonResponse(['error' => 'La recherche openFDA n’est pas configurée. Définissez OPENFDA_API_KEY côté serveur.'], 503);
        }
        if (!function_exists('curl_init')) {
            $this->jsonResponse(['error' => 'La recherche openFDA est indisponible : l’extension PHP cURL est désactivée.'], 503);
        }

        $search = '(openfda.brand_name:"' . $term . '" OR openfda.generic_name:"' . $term . '")';
        $url = 'https://api.fda.gov/drug/label.json?' . http_build_query([
            'search' => $search,
            'limit' => 5,
        ], '', '&', PHP_QUERY_RFC3986);
        $curl = curl_init($url);
        if ($curl === false) {
            $this->jsonResponse(['error' => 'Impossible de démarrer la recherche openFDA.'], 503);
        }

        $optionsSet = curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($apiKey . ':'),
            ],
        ]);
        if (!$optionsSet) {
            $curlError = curl_error($curl);
            curl_close($curl);
            error_log('OrdonnanceController searchMedicines cURL setup error: ' . $curlError);
            $this->jsonResponse(['error' => 'Impossible de préparer la recherche openFDA.'], 503);
        }
        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($body === false) {
            error_log('OrdonnanceController searchMedicines cURL error: ' . $curlError);
            $this->jsonResponse(['error' => 'Connexion à openFDA impossible. Vérifiez la connexion et réessayez.'], 502);
        }

        try {
            $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('OrdonnanceController searchMedicines invalid JSON response.');
            $this->jsonResponse(['error' => 'La réponse openFDA est invalide. Réessayez plus tard.'], 502);
        }
        if (!is_array($response)) {
            error_log('OrdonnanceController searchMedicines non-object JSON response.');
            $this->jsonResponse(['error' => 'La réponse openFDA ne peut pas être traitée.'], 502);
        }

        if ($status === 404 && ($response['error']['code'] ?? '') === 'NOT_FOUND') {
            $this->jsonResponse(['items' => []], 200);
        }
        if ($status < 200 || $status >= 300) {
            error_log('OrdonnanceController searchMedicines HTTP status: ' . $status);
            $this->jsonResponse(['error' => 'openFDA a refusé la recherche (HTTP ' . $status . '). Vérifiez la clé API puis réessayez.'], 502);
        }
        if (!is_array($response['results'] ?? null)) {
            error_log('OrdonnanceController searchMedicines missing results.');
            $this->jsonResponse(['error' => 'La réponse openFDA ne contient pas de résultats exploitables.'], 502);
        }

        $items = [];
        foreach (array_slice($response['results'], 0, 5) as $result) {
            if (!is_array($result)) {
                continue;
            }
            $openFda = is_array($result['openfda'] ?? null) ? $result['openfda'] : [];
            $items[] = [
                'brand_names' => $this->apiStrings($openFda['brand_name'] ?? []),
                'active_ingredients' => array_values(array_unique(array_merge(
                    $this->apiStrings($result['active_ingredient'] ?? []),
                    $this->apiStrings($openFda['generic_name'] ?? [])
                ))),
                'manufacturers' => $this->apiStrings($openFda['manufacturer_name'] ?? []),
                'purpose' => $this->apiStrings($result['purpose'] ?? []),
                'indications' => $this->apiStrings($result['indications_and_usage'] ?? []),
                'warnings' => $this->apiStrings($result['warnings'] ?? []),
            ];
        }

        $this->jsonResponse(['items' => $items], 200);
    }

    private function apiStrings(mixed $value): array
    {
        if (is_string($value)) {
            $value = [$value];
        }
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        foreach (array_slice($value, 0, 2) as $item) {
            if (!is_string($item)) {
                continue;
            }
            $item = trim(preg_replace('/\s+/u', ' ', $item) ?? $item);
            if (strlen($item) > 1800) {
                $item = substr($item, 0, 1800);
                while ($item !== '' && preg_match('//u', $item) !== 1) {
                    $item = substr($item, 0, -1);
                }
                $item .= '…';
            }
            if ($item !== '') {
                $items[] = $item;
            }
        }
        return $items;
    }

    private function jsonResponse(array $data, int $status): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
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
