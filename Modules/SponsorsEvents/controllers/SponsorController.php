<?php
declare(strict_types=1);

final class SponsorController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function index(bool $public = false): void
    {
        spRender($public ? 'FrontOffice/sponsors/public' : 'BackOffice/sponsors/index', array(
            'sponsors' => $this->allWithStatistics(),
        ), $public ? 'front' : 'admin');
    }

    public function show(): void
    {
        $sponsor = $this->requireSponsor();
        spRender('BackOffice/sponsors/show', array(
            'sponsor' => $sponsor,
            'events' => $this->events((int) $sponsor['idS']),
        ), 'admin');
    }

    public function form(?int $id = null): void
    {
        $sponsor = $id === null ? null : $this->requireSponsor($id);
        $errors = array();
        $selectedEventIds = $id === null ? array() : $this->eventIds($id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrfToken();
            $data = $this->validatedData($_POST, $errors, $id);
            $selectedEventIds = $data['event_ids'];
            if (!$errors) {
                try {
                    $logo = uploadImage('logo', 'sponsors');
                    $data['logo'] = $logo ?: ($sponsor['logo'] ?? null);
                    $entity = new Sponsor(
                        $data['nom'],
                        $data['date_debut'],
                        $data['date_fin'],
                        $data['site_web'],
                        $data['logo'],
                        $data['description'],
                        $data['categorie'],
                        $data['type_partenariat'],
                        (bool) $data['est_prospect']
                    );
                    $sponsorId = $this->save($entity, $id, $selectedEventIds);
                    setFlash(
                        'success',
                        $id === null ? 'Sponsor ajouté avec succès.' : 'Sponsor modifié avec succès.'
                    );
                    spRedirect('?page=sponsor_show&id=' . $sponsorId);
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (PDOException $exception) {
                    $errors[] = 'Impossible d’enregistrer le sponsor. Vérifiez la base de données.';
                }
            }
        }

        spRender('BackOffice/sponsors/form', array(
            'sponsor' => $sponsor,
            'events' => $this->allEvents(),
            'selectedEventIds' => $selectedEventIds,
            'errors' => $errors,
            'values' => $_POST,
        ), 'admin');
    }

    public function delete(): void
    {
        verifyCsrfToken();
        try {
            $statement = $this->pdo->prepare('DELETE FROM Sponsor WHERE idS = :id');
            $statement->execute(array('id' => $this->requiredId()));
            setFlash('success', 'Sponsor supprimé avec succès.');
        } catch (PDOException $exception) {
            setFlash('error', 'Impossible de supprimer ce sponsor.');
        }
        spRedirect('?page=sponsors');
    }

    private function allWithStatistics(): array
    {
        return $this->pdo->query(
            'SELECT s.*, COUNT(es.idE) AS nombre_evenements
             FROM Sponsor s LEFT JOIN Evenement_Sponsor es ON es.idS = s.idS
             GROUP BY s.idS
             ORDER BY s.nom ASC'
        )->fetchAll();
    }

    private function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM Sponsor WHERE idS = :id');
        $statement->execute(array('id' => $id));
        $sponsor = $statement->fetch();
        return $sponsor ?: null;
    }

    private function events(int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT e.idE, e.`date`, e.sujet, e.`type`, e.secteur
             FROM Evenement e JOIN Evenement_Sponsor es ON es.idE = e.idE
             WHERE es.idS = :id ORDER BY e.`date` DESC'
        );
        $statement->execute(array('id' => $id));
        return $statement->fetchAll();
    }

    private function save(Sponsor $sponsor, ?int $id, array $eventIds): int
    {
        $data = array(
            'nom' => $sponsor->getNom(),
            'date_debut' => $sponsor->getDateDebut(),
            'date_fin' => $sponsor->getDateFin(),
            'site_web' => $sponsor->getSiteWeb(),
            'logo' => $sponsor->getLogo(),
            'description' => $sponsor->getDescription(),
            'categorie' => $sponsor->getCategorie(),
            'type_partenariat' => $sponsor->getTypePartenariat(),
            'est_prospect' => $sponsor->isProspect() ? 1 : 0,
        );

        $this->pdo->beginTransaction();
        try {
            if ($id === null) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo,
                     description, categorie, type_partenariat, est_prospect)
                     VALUES (:nom, :date_debut, :date_fin, :site_web, :logo,
                     :description, :categorie, :type_partenariat, :est_prospect)'
                );
                $statement->execute($data);
                $sponsorId = (int) $this->pdo->lastInsertId();
            } else {
                $data['id'] = $id;
                $statement = $this->pdo->prepare(
                    'UPDATE Sponsor SET nom = :nom, date_debut = :date_debut, date_fin = :date_fin,
                     site_web = :site_web, logo = :logo, description = :description,
                     categorie = :categorie, type_partenariat = :type_partenariat,
                     est_prospect = :est_prospect WHERE idS = :id'
                );
                $statement->execute($data);
                $sponsorId = $id;
            }
            $this->syncEvents($sponsorId, $eventIds);
            $this->pdo->commit();
            return $sponsorId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function syncEvents(int $sponsorId, array $eventIds): void
    {
        $delete = $this->pdo->prepare('DELETE FROM Evenement_Sponsor WHERE idS = :id');
        $delete->execute(array('id' => $sponsorId));

        $insert = $this->pdo->prepare(
            'INSERT INTO Evenement_Sponsor (idE, idS) VALUES (:event_id, :sponsor_id)'
        );
        foreach ($eventIds as $eventId) {
            $insert->execute(array('event_id' => $eventId, 'sponsor_id' => $sponsorId));
        }
    }

    private function eventIds(int $sponsorId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT idE FROM Evenement_Sponsor WHERE idS = :id ORDER BY idE'
        );
        $statement->execute(array('id' => $sponsorId));
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    private function allEvents(): array
    {
        return $this->pdo->query(
            'SELECT idE, `date`, sujet FROM Evenement ORDER BY `date` ASC'
        )->fetchAll();
    }

    private function requireSponsor(?int $id = null): array
    {
        $sponsor = $this->find($id ?? $this->requiredId());
        if ($sponsor === null) {
            http_response_code(404);
            exit('Sponsor introuvable.');
        }
        return $sponsor;
    }

    private function requiredId(): int
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            http_response_code(400);
            exit('Identifiant invalide.');
        }
        return $id;
    }

    private function validatedData(array $input, array &$errors, ?int $id): array
    {
        $name = trim((string) ($input['nom'] ?? ''));
        $start = trim((string) ($input['date_debut'] ?? ''));
        $end = trim((string) ($input['date_fin'] ?? ''));
        $website = trim((string) ($input['site_web'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $category = trim((string) ($input['categorie'] ?? ''));
        $partnershipType = trim((string) ($input['type_partenariat'] ?? ''));
        $prospect = isset($input['est_prospect']) && (string) $input['est_prospect'] === '1';
        $eventIds = $this->validatedIds($input['event_ids'] ?? array(), $errors);
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end);

        if ($name === '') {
            $errors[] = 'Le nom du sponsor est obligatoire.';
        }
        if ($description === '' || $category === '' || $partnershipType === '') {
            $errors[] = 'La description, la catégorie et le type de partenariat sont obligatoires.';
        }
        if (!$startDate || $startDate->format('Y-m-d') !== $start) {
            $errors[] = 'La date de début est invalide.';
        }
        if (!$endDate || $endDate->format('Y-m-d') !== $end) {
            $errors[] = 'La date de fin est invalide.';
        } elseif ($startDate && $endDate <= $startDate) {
            $errors[] = 'La date de fin doit être postérieure à la date de début.';
        }
        if ($startDate && $endDate && $endDate > $startDate) {
            foreach ($eventIds as $eventId) {
                $statement = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM Evenement
                     WHERE idE = :id
                       AND (`date` >= :start_date AND `date` <= :end_date)'
                );
                $statement->execute(array(
                    'id' => $eventId,
                    'start_date' => $start,
                    'end_date' => $end,
                ));
                if ((int) $statement->fetchColumn() !== 1) {
                    $errors[] = 'Un événement associé est introuvable ou en dehors des dates du partenariat.';
                }
            }
        }
        if (!filter_var($website, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $website)) {
            $errors[] = 'Saisissez une adresse web valide commençant par http:// ou https://.';
        }

        return array(
            'nom' => $name,
            'date_debut' => $start,
            'date_fin' => $end,
            'site_web' => $website,
            'logo' => null,
            'description' => $description,
            'categorie' => $category,
            'type_partenariat' => $partnershipType,
            'est_prospect' => $prospect ? 1 : 0,
            'event_ids' => $eventIds,
        );
    }

    private function validatedIds($input, array &$errors): array
    {
        if (!is_array($input)) {
            $errors[] = 'La sélection des événements est invalide.';
            return array();
        }

        $ids = array();
        foreach ($input as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $errors[] = 'Un événement sélectionné est invalide.';
                continue;
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }
}