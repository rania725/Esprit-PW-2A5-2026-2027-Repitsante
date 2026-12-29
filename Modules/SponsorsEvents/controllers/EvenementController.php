<?php
declare(strict_types=1);

final class EvenementController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function index(): void
    {
        spRender('BackOffice/evenements/index', array('events' => $this->all()), 'admin');
    }

    public function publicIndex(): void
    {
        $category = trim((string) ($_GET['categorie'] ?? ''));
        $dateFilter = trim((string) ($_GET['date'] ?? ''));
        $search = trim((string) ($_GET['recherche'] ?? ''));
        spRender('FrontOffice/evenements/public', array(
            'events' => $this->all(true, $category, $dateFilter, $search),
            'categories' => $this->categories(),
            'selectedCategory' => $category,
            'selectedDate' => $dateFilter,
            'selectedSearch' => $search,
        ), 'front');
    }

    public function show(): void
    {
        $event = $this->requireEvent();
        spRender('BackOffice/evenements/show', array(
            'event' => $event,
            'sponsors' => $this->eventSponsors((int) $event['idE']),
        ), 'admin');
    }

    public function publicShow(): void
    {
        $event = $this->requireEvent();
        spRender('FrontOffice/evenements/public_show', array(
            'event' => $event,
            'sponsors' => $this->eventSponsors((int) $event['idE']),
        ), 'front');
    }

    public function home(): void
    {
        spRender('FrontOffice/home', array('events' => array_slice($this->all(true), 0, 3)), 'front');
    }

    public function dashboard(): void
    {
        $events = $this->all();
        $sponsors = $this->allSponsorsWithStatistics();
        spRender('BackOffice/dashboard', array(
            'eventCount' => count($events),
            'upcomingCount' => count($this->all(true)),
            'sponsorCount' => count($sponsors),
            'sponsoredCount' => count(array_filter($sponsors, function (array $sponsor): bool {
                return (int) $sponsor['nombre_evenements'] > 0;
            })),
            'latestEvents' => array_slice($events, 0, 5),
        ), 'admin');
    }

    public function form(?int $id = null): void
    {
        $event = $id === null ? null : $this->requireEvent($id);
        $errors = array();
        $selectedSponsorIds = $id === null ? array() : $this->sponsorIds($id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrfToken();
            $data = $this->validatedData($_POST, $errors);
            $selectedSponsorIds = $data['sponsor_ids'];
            if (!$errors) {
                try {
                    $image = uploadImage('affiche', 'evenements');
                    $data['affiche'] = $image ?: ($event['affiche'] ?? null);
                    $entity = new Evenement(
                        $data['date'],
                        $data['sujet'],
                        $data['type'],
                        $data['secteur'],
                        (bool) $data['payant'],
                        (float) $data['montant'],
                        $data['affiche'],
                        (bool) $data['en_ligne'],
                        $data['lien'],
                        $data['description'],
                        $data['heure'],
                        $data['lieu'],
                        (int) $data['participants_max'],
                        $data['statut'],
                        $data['idS'],
                        $data['sponsor_ids']
                    );
                    $eventId = $this->save($entity, $id);
                    setFlash(
                        'success',
                        $id === null ? 'Événement ajouté avec succès.' : 'Événement modifié avec succès.'
                    );
                    spRedirect('?page=event_show&id=' . $eventId);
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (PDOException $exception) {
                    $errors[] = 'Impossible d’enregistrer l’événement. Vérifiez la base de données.';
                }
            }
        }

        spRender('BackOffice/evenements/form', array(
            'event' => $event,
            'sponsors' => $this->allSponsors(),
            'selectedSponsorIds' => $selectedSponsorIds,
            'errors' => $errors,
            'values' => $_POST,
        ), 'admin');
    }

    public function delete(): void
    {
        verifyCsrfToken();
        try {
            $statement = $this->pdo->prepare('DELETE FROM Evenement WHERE idE = :id');
            $statement->execute(array('id' => $this->requiredId('id')));
            setFlash('success', 'Événement supprimé avec succès.');
        } catch (PDOException $exception) {
            setFlash('error', 'Impossible de supprimer cet événement.');
        }
        spRedirect('?page=events');
    }

    public function unlinkSponsor(): void
    {
        verifyCsrfToken();
        $id = $this->requiredId('id');
        try {
            $this->pdo->beginTransaction();
            $delete = $this->pdo->prepare('DELETE FROM Evenement_Sponsor WHERE idE = :id');
            $delete->execute(array('id' => $id));
            $update = $this->pdo->prepare('UPDATE Evenement SET idS = NULL WHERE idE = :id');
            $update->execute(array('id' => $id));
            $this->pdo->commit();
            setFlash('success', 'Association aux sponsors retirée avec succès.');
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            setFlash('error', 'Impossible de retirer l’association aux sponsors.');
        }
        spRedirect('?page=event_show&id=' . $id);
    }

    private function all(
        bool $upcomingOnly = false,
        string $category = '',
        string $dateFilter = '',
        string $search = ''
    ): array
    {
        $sql = 'SELECT e.*,
                    (SELECT GROUP_CONCAT(s.nom ORDER BY s.nom SEPARATOR \', \')
                     FROM Evenement_Sponsor es
                     JOIN Sponsor s ON s.idS = es.idS
                     WHERE es.idE = e.idE) AS sponsor_nom,
                    (SELECT s.logo FROM Evenement_Sponsor es
                     JOIN Sponsor s ON s.idS = es.idS
                     WHERE es.idE = e.idE ORDER BY s.nom ASC LIMIT 1) AS sponsor_logo
                FROM Evenement e';
        $conditions = array();
        $parameters = array();
        if ($upcomingOnly) {
            $conditions[] = 'e.`date` >= CURDATE()';
        }
        if ($category !== '') {
            $conditions[] = 'e.`type` = :category';
            $parameters['category'] = $category;
        }
        if ($dateFilter !== '') {
            $conditions[] = 'e.`date` = :date_filter';
            $parameters['date_filter'] = $dateFilter;
        }
        if ($search !== '') {
            $conditions[] = '(e.sujet LIKE :search_subject OR e.description LIKE :search_description)';
            $parameters['search_subject'] = '%' . $search . '%';
            $parameters['search_description'] = '%' . $search . '%';
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY e.`date` ASC, e.idE DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    private function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT e.*,
                    (SELECT GROUP_CONCAT(s.nom ORDER BY s.nom SEPARATOR \', \')
                     FROM Evenement_Sponsor es
                     JOIN Sponsor s ON s.idS = es.idS
                     WHERE es.idE = e.idE) AS sponsor_nom,
                    (SELECT s.logo FROM Evenement_Sponsor es
                     JOIN Sponsor s ON s.idS = es.idS
                     WHERE es.idE = e.idE ORDER BY s.nom ASC LIMIT 1) AS sponsor_logo
             FROM Evenement e WHERE e.idE = :id'
        );
        $statement->execute(array('id' => $id));
        $event = $statement->fetch();
        return $event ?: null;
    }

    private function save(Evenement $event, ?int $id): int
    {
        $data = array(
            'date' => $event->getDate(),
            'sujet' => $event->getSujet(),
            'type' => $event->getType(),
            'secteur' => $event->getSecteur(),
            'payant' => $event->isPayant() ? 1 : 0,
            'montant' => $event->getMontant(),
            'affiche' => $event->getAffiche(),
            'en_ligne' => $event->isEnLigne() ? 1 : 0,
            'lien' => $event->getLien(),
            'description' => $event->getDescription(),
            'heure' => $event->getHeure(),
            'lieu' => $event->getLieu(),
            'participants_max' => $event->getParticipantsMax(),
            'statut' => $event->getStatut(),
            'idS' => $event->getIdS(),
        );

        $this->pdo->beginTransaction();
        try {
            if ($id === null) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche,
                     en_ligne, lien, description, heure, lieu, participants_max, statut, idS)
                     VALUES (:date, :sujet, :type, :secteur, :payant, :montant, :affiche,
                     :en_ligne, :lien, :description, :heure, :lieu, :participants_max, :statut, :idS)'
                );
                $statement->execute($data);
                $eventId = (int) $this->pdo->lastInsertId();
            } else {
                $data['id'] = $id;
                $statement = $this->pdo->prepare(
                    'UPDATE Evenement SET `date` = :date, sujet = :sujet, `type` = :type,
                     secteur = :secteur, payant = :payant, montant = :montant,
                     affiche = :affiche, en_ligne = :en_ligne, lien = :lien,
                     description = :description, heure = :heure, lieu = :lieu,
                     participants_max = :participants_max, statut = :statut, idS = :idS
                     WHERE idE = :id'
                );
                $statement->execute($data);
                $eventId = $id;
            }

            $this->syncSponsors($eventId, $event->getSponsorIds());
            $this->pdo->commit();
            return $eventId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function syncSponsors(int $eventId, array $sponsorIds): void
    {
        $delete = $this->pdo->prepare('DELETE FROM Evenement_Sponsor WHERE idE = :id');
        $delete->execute(array('id' => $eventId));

        $insert = $this->pdo->prepare(
            'INSERT INTO Evenement_Sponsor (idE, idS) VALUES (:event_id, :sponsor_id)'
        );
        foreach ($sponsorIds as $sponsorId) {
            $insert->execute(array('event_id' => $eventId, 'sponsor_id' => $sponsorId));
        }
    }

    private function sponsorIds(int $eventId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT idS FROM Evenement_Sponsor WHERE idE = :id ORDER BY idS'
        );
        $statement->execute(array('id' => $eventId));
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    private function eventSponsors(int $eventId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.idS, s.nom, s.logo FROM Evenement_Sponsor es
             JOIN Sponsor s ON s.idS = es.idS
             WHERE es.idE = :id ORDER BY s.nom ASC'
        );
        $statement->execute(array('id' => $eventId));
        return $statement->fetchAll();
    }

    private function allSponsors(): array
    {
        return $this->pdo->query('SELECT * FROM Sponsor ORDER BY nom ASC')->fetchAll();
    }

    private function categories(): array
    {
        return $this->pdo->query(
            'SELECT DISTINCT `type` FROM Evenement WHERE `type` <> \'\' ORDER BY `type`'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    private function allSponsorsWithStatistics(): array
    {
        return $this->pdo->query(
            'SELECT s.*, COUNT(es.idE) AS nombre_evenements
             FROM Sponsor s LEFT JOIN Evenement_Sponsor es ON es.idS = s.idS
             GROUP BY s.idS
             ORDER BY s.nom ASC'
        )->fetchAll();
    }

    private function requireEvent(?int $id = null): array
    {
        $event = $this->find($id ?? $this->requiredId('id'));
        if ($event === null) {
            http_response_code(404);
            exit('Événement introuvable.');
        }
        return $event;
    }

    private function requiredId(string $key): int
    {
        $id = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            http_response_code(400);
            exit('Identifiant invalide.');
        }
        return $id;
    }

    private function validatedData(array $input, array &$errors): array
    {
        $date = trim((string) ($input['date'] ?? ''));
        $subject = trim((string) ($input['sujet'] ?? ''));
        $type = trim((string) ($input['type'] ?? ''));
        $sector = trim((string) ($input['secteur'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $time = trim((string) ($input['heure'] ?? ''));
        $place = trim((string) ($input['lieu'] ?? ''));
        $participants = trim((string) ($input['participants_max'] ?? ''));
        $status = trim((string) ($input['statut'] ?? ''));
        $amount = $input['montant'] ?? '';
        $online = isset($input['en_ligne']) && (string) $input['en_ligne'] === '1';
        $paid = isset($input['payant']) && (string) $input['payant'] === '1';
        $link = trim((string) ($input['lien'] ?? ''));
        $sponsorIds = $this->validatedIds($input['sponsor_ids'] ?? array(), $errors);

        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $parsedTime = DateTimeImmutable::createFromFormat('!H:i', $time);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            $errors[] = 'Saisissez une date d’événement valide.';
        }
        if ($subject === '') {
            $errors[] = 'Le sujet de l’événement est obligatoire.';
        }
        if ($type === '' || $sector === '') {
            $errors[] = 'Le type et le secteur sont obligatoires.';
        }
        if ($description === '' || $place === '') {
            $errors[] = 'La description et le lieu sont obligatoires.';
        }
        if (!$parsedTime || $parsedTime->format('H:i') !== $time) {
            $errors[] = 'Saisissez une heure valide.';
        }
        if (!ctype_digit($participants) || (int) $participants < 1 || (int) $participants > 100000) {
            $errors[] = 'Le nombre maximum de participants doit être compris entre 1 et 100 000.';
        }
        if (!in_array($status, array('a_venir', 'en_cours', 'termine'), true)) {
            $errors[] = 'Le statut sélectionné est invalide.';
        } elseif ($parsedDate && $parsedDate->format('Y-m-d') === $date) {
            $today = date('Y-m-d');
            if ($status === 'termine' && $date >= $today) {
                $errors[] = 'Un événement terminé doit avoir une date antérieure à aujourd’hui.';
            } elseif ($status === 'en_cours' && $date !== $today) {
                $errors[] = 'Un événement en cours doit avoir la date d’aujourd’hui.';
            } elseif ($status === 'a_venir' && $date <= $today) {
                $errors[] = 'Un événement à venir doit avoir une date future.';
            }
        }
        if (!is_numeric($amount) || !is_finite((float) $amount)
            || (float) $amount < 0 || (float) $amount > 99999999.99) {
            $errors[] = 'Le montant doit être compris entre 0 et 99 999 999,99.';
        }
        if ($online && ($link === '' || filter_var($link, FILTER_VALIDATE_URL) === false)) {
            $errors[] = 'Un lien de participation valide est obligatoire pour un événement en ligne.';
        }
        foreach ($sponsorIds as $sponsorId) {
            $statement = $this->pdo->prepare(
                'SELECT COUNT(*) FROM Sponsor
                 WHERE idS = :id AND date_debut <= :event_start AND date_fin >= :event_end'
            );
            $statement->execute(array(
                'id' => (int) $sponsorId,
                'event_start' => $date,
                'event_end' => $date,
            ));
            if ((int) $statement->fetchColumn() !== 1) {
                $errors[] = 'Un sponsor sélectionné est introuvable ou son partenariat ne couvre pas la date.';
            }
        }

        return array(
            'date' => $date,
            'sujet' => $subject,
            'type' => $type,
            'secteur' => $sector,
            'payant' => $paid ? 1 : 0,
            'montant' => is_numeric($amount) ? number_format((float) $amount, 2, '.', '') : '0.00',
            'affiche' => null,
            'en_ligne' => $online ? 1 : 0,
            'lien' => $online ? $link : null,
            'description' => $description,
            'heure' => $time,
            'lieu' => $place,
            'participants_max' => ctype_digit($participants) ? (int) $participants : 0,
            'statut' => $status,
            'idS' => $sponsorIds[0] ?? null,
            'sponsor_ids' => $sponsorIds,
        );
    }

    private function validatedIds($input, array &$errors): array
    {
        if (!is_array($input)) {
            $errors[] = 'La sélection des sponsors est invalide.';
            return array();
        }

        $ids = array();
        foreach ($input as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $errors[] = 'Un sponsor sélectionné est invalide.';
                continue;
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }
}