<?php
declare(strict_types=1);

class MedicalController
{
    public function __construct(private MedicalRecord $records, private Prescription $prescriptions)
    {
    }

    public function index(): void
    {
        require_role('doctor');
        $filters = $this->recordFilters();
        render('back/records', [
            'records' => $this->records->all($filters),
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

        $record = $front ? $this->records->findForUser($userId) : $this->records->find($id);
        if (!$record || ($front && (int) $record['id_fiche'] !== $id)) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Fiche medicale introuvable.'], $front ? 'front' : 'back');
            return;
        }
        render($front ? 'front/record_detail' : 'back/record_detail', [
            'record' => $record,
            'prescriptions' => $this->records->prescriptionsForRecord((int) $record['id_fiche'], $userId),
        ], $front ? 'front' : 'back');
    }

    public function myRecord(): void
    {
        require_role('patient');
        $record = $this->records->findForUser((int) $_SESSION['demo_user_id']);
        render('front/my_record', ['record' => $record], 'front');
    }

    public function form(?int $id = null): void
    {
        require_role('doctor');
        $record = $id ? $this->records->find($id) : [
            'type_sanguin' => '', 'maladies' => '', 'description' => '',
            'date' => date('Y-m-d'), 'id_user' => '',
        ];
        if (!$record) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Fiche medicale introuvable.'], 'back');
            return;
        }

        $errors = $_SESSION['form_errors'] ?? [];
        $old = $_SESSION['form_old'] ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_old']);
        $record = array_merge($record, $old);
        render('back/record_form', [
            'record' => $record,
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
            $_SESSION['form_old'] = array_map(static fn($v) => $v === false ? '' : $v, $data);
            redirect($id ? 'record-edit' : 'record-create', $id ? ['id' => $id] : []);
        }

        if ($id) {
            $this->records->update($id, $data);
            flash('success', 'Fiche medicale mise a jour.');
            redirect('record-detail', ['id' => $id]);
        }
        $newId = $this->records->create($data);
        flash('success', 'Fiche medicale ajoutee.');
        redirect('record-detail', ['id' => $newId]);
    }

    public function delete(): never
    {
        require_role('doctor');
        verify_csrf();
        $id = filter_var($_POST['id_fiche'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->records->find($id)) {
            flash('error', 'La fiche medicale demandee est introuvable.');
            redirect('records');
        }
        $this->records->delete($id);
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
