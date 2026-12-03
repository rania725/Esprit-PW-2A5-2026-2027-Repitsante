<?php
declare(strict_types=1);

final class SponsorController
{
    private Sponsor $sponsors;

    public function __construct(PDO $pdo)
    {
        $this->sponsors = new Sponsor($pdo);
    }

    public function index(bool $public = false): void
    {
        render($public ? 'sponsors/public' : 'sponsors/index', array(
            'sponsors' => $this->sponsors->allWithStatistics(),
        ), $public ? 'front' : 'admin');
    }

    public function show(): void
    {
        $sponsor = $this->requireSponsor();
        render('sponsors/show', array(
            'sponsor' => $sponsor,
            'events' => $this->sponsors->events((int) $sponsor['idS']),
        ), 'admin');
    }

    public function form(?int $id = null): void
    {
        $sponsor = $id === null ? null : $this->requireSponsor($id);
        $errors = array();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrfToken();
            $data = $this->validatedData($_POST, $errors);
            if (!$errors) {
                try {
                    $logo = uploadImage('logo', 'sponsors');
                    $data['logo'] = $logo ?: ($sponsor['logo'] ?? null);
                    $sponsorId = $this->sponsors->save($data, $id);
                    redirect('?page=sponsor_show&id=' . $sponsorId);
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }
        }

        render('sponsors/form', array(
            'sponsor' => $sponsor,
            'errors' => $errors,
            'values' => $_POST,
        ), 'admin');
    }

    public function delete(): void
    {
        verifyCsrfToken();
        $this->sponsors->delete($this->requiredId());
        redirect('?page=sponsors');
    }

    private function requireSponsor(?int $id = null): array
    {
        $sponsor = $this->sponsors->find($id ?? $this->requiredId());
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

    private function validatedData(array $input, array &$errors): array
    {
        $name = trim((string) ($input['nom'] ?? ''));
        $start = trim((string) ($input['date_debut'] ?? ''));
        $end = trim((string) ($input['date_fin'] ?? ''));
        $website = trim((string) ($input['site_web'] ?? ''));
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end);

        if ($name === '') {
            $errors[] = 'Le nom du sponsor est obligatoire.';
        }
        if (!$startDate || $startDate->format('Y-m-d') !== $start) {
            $errors[] = 'La date de début est invalide.';
        }
        if (!$endDate || $endDate->format('Y-m-d') !== $end) {
            $errors[] = 'La date de fin est invalide.';
        } elseif ($startDate && $endDate <= $startDate) {
            $errors[] = 'La date de fin doit être postérieure à la date de début.';
        }
        if ($id !== null && $startDate && $endDate && $endDate > $startDate
            && $this->sponsors->eventsOutsidePartnership($id, $start, $end) > 0) {
            $errors[] = 'Les dates du partenariat ne peuvent pas exclure des événements déjà associés.';
        }
        if (!filter_var($website, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $website)) {
            $errors[] = 'Saisissez une adresse web valide commençant par http:// ou https://.';
        }

        return array(
            'nom' => $name,
            'date_debut' => $start,
            'date_fin' => $end,
            'site_web' => $website,
        );
    }
}