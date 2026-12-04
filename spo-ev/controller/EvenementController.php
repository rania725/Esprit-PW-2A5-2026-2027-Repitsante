<?php
declare(strict_types=1);

final class EvenementController
{
    private Evenement $events;
    private Sponsor $sponsors;

    public function __construct(PDO $pdo)
    {
        $this->events = new Evenement($pdo);
        $this->sponsors = new Sponsor($pdo);
    }

    public function index(): void
    {
        render('evenements/index', array('events' => $this->events->all()), 'admin');
    }

    public function publicIndex(): void
    {
        render('evenements/public', array('events' => $this->events->all(true)), 'front');
    }

    public function show(): void
    {
        render('evenements/show', array('event' => $this->requireEvent()), 'admin');
    }

    public function publicShow(): void
    {
        render('evenements/public_show', array('event' => $this->requireEvent()), 'front');
    }

    public function home(): void
    {
        render('front/home', array('events' => array_slice($this->events->all(true), 0, 3)), 'front');
    }

    public function dashboard(): void
    {
        $events = $this->events->all();
        $sponsors = $this->sponsors->allWithStatistics();
        render('admin/dashboard', array(
            'eventCount' => count($events),
            'upcomingCount' => count($this->events->all(true)),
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrfToken();
            $data = $this->validatedData($_POST, $errors);
            if (!$errors) {
                try {
                    $image = uploadImage('affiche', 'evenements');
                    $data['affiche'] = $image ?: ($event['affiche'] ?? null);
                    $eventId = $this->events->save($data, $id);
                    redirect('?page=event_show&id=' . $eventId);
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }
        }

        render('evenements/form', array(
            'event' => $event,
            'sponsors' => $this->sponsors->all(),
            'errors' => $errors,
            'values' => $_POST,
        ), 'admin');
    }

    public function delete(): void
    {
        verifyCsrfToken();
        $this->events->delete($this->requiredId('id'));
        redirect('?page=events');
    }

    public function unlinkSponsor(): void
    {
        verifyCsrfToken();
        $id = $this->requiredId('id');
        $this->events->unlinkSponsor($id);
        redirect('?page=event_show&id=' . $id);
    }

    private function requireEvent(?int $id = null): array
    {
        $event = $this->events->find($id ?? $this->requiredId('id'));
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
        $amount = $input['montant'] ?? '';
        $online = isset($input['en_ligne']) && (string) $input['en_ligne'] === '1';
        $paid = isset($input['payant']) && (string) $input['payant'] === '1';
        $link = trim((string) ($input['lien'] ?? ''));
        $sponsorId = trim((string) ($input['idS'] ?? ''));

        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            $errors[] = 'Saisissez une date d’événement valide.';
        } elseif ($date < date('Y-m-d')) {
            $errors[] = 'La date de l’événement ne peut pas être dans le passé.';
        }
        if ($subject === '') {
            $errors[] = 'Le sujet de l’événement est obligatoire.';
        }
        if ($type === '' || $sector === '') {
            $errors[] = 'Le type et le secteur sont obligatoires.';
        }
        if (!is_numeric($amount) || !is_finite((float) $amount)
            || (float) $amount < 0 || (float) $amount > 99999999.99) {
            $errors[] = 'Le montant doit être compris entre 0 et 99 999 999,99.';
        }
        if ($online && ($link === '' || filter_var($link, FILTER_VALIDATE_URL) === false)) {
            $errors[] = 'Un lien de participation valide est obligatoire pour un événement en ligne.';
        }
        if ($sponsorId !== '' && (!ctype_digit($sponsorId) || !$this->sponsors->find((int) $sponsorId))) {
            $errors[] = 'Le sponsor sélectionné est introuvable.';
        } elseif ($sponsorId !== '' && $date !== '' && !$this->sponsors->isValidOn((int) $sponsorId, $date)) {
            $errors[] = 'Le partenariat du sponsor ne couvre pas la date de l’événement.';
        }

        return array(
            'date' => $date,
            'sujet' => $subject,
            'type' => $type,
            'secteur' => $sector,
            'payant' => $paid ? 1 : 0,
            'montant' => is_numeric($amount) ? number_format((float) $amount, 2, '.', '') : '0.00',
            'en_ligne' => $online ? 1 : 0,
            'lien' => $online ? $link : null,
            'idS' => $sponsorId === '' ? null : (int) $sponsorId,
        );
    }
}