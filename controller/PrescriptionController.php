<?php
declare(strict_types=1);

class PrescriptionController
{
    public function __construct(private Prescription $prescriptions, private MedicalRecord $records)
    {
    }

    public function index(): void
    {
        require_role('doctor');
        $filters = $this->filters();
        render('back/prescriptions', [
            'prescriptions' => $this->prescriptions->all($filters),
            'filters' => $filters,
        ], 'back');
    }

    public function myPrescriptions(): void
    {
        require_role('patient');
        render('front/my_prescriptions', [
            'prescriptions' => $this->prescriptions->all([], (int) $_SESSION['demo_user_id']),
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
        $prescription = $this->prescriptions->find($id, $userId);
        if (!$prescription) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Ordonnance introuvable.'], $front ? 'front' : 'back');
            return;
        }
        render($front ? 'front/prescription_detail' : 'back/prescription_detail', [
            'prescription' => $prescription,
        ], $front ? 'front' : 'back');
    }

    public function form(?int $id = null): void
    {
        require_role('doctor');
        $prescription = $id ? $this->prescriptions->find($id) : [
            'medicaments' => '', 'date' => date('Y-m-d'), 'conseils' => '', 'id_fiche' => '',
        ];
        if (!$prescription) {
            http_response_code(404);
            render('shared/not_found', ['message' => 'Ordonnance introuvable.'], 'back');
            return;
        }
        $errors = $_SESSION['form_errors'] ?? [];
        $old = $_SESSION['form_old'] ?? [];
        unset($_SESSION['form_errors'], $_SESSION['form_old']);
        $prescription = array_merge($prescription, $old);
        render('back/prescription_form', [
            'prescription' => $prescription,
            'records' => $this->records->all(),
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
        if (!$data['id_fiche'] || !$this->records->exists($data['id_fiche'])) {
            $errors['id_fiche'] = 'Choisissez une fiche medicale existante.';
        }
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_old'] = array_map(static fn($v) => $v === false ? '' : $v, $data);
            redirect($id ? 'prescription-edit' : 'prescription-create', $id ? ['id' => $id] : []);
        }
        if ($id) {
            $this->prescriptions->update($id, $data);
            flash('success', 'Ordonnance mise a jour.');
            redirect('prescription-detail', ['id' => $id]);
        }
        $newId = $this->prescriptions->create($data);
        flash('success', 'Ordonnance ajoutee.');
        redirect('prescription-detail', ['id' => $newId]);
    }

    public function delete(): never
    {
        require_role('doctor');
        verify_csrf();
        $id = filter_var($_POST['id_ordonnance'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->prescriptions->find($id)) {
            flash('error', 'L ordonnance demandee est introuvable.');
            redirect('prescriptions');
        }
        $this->prescriptions->delete($id);
        flash('success', 'Ordonnance supprimee.');
        redirect('prescriptions');
    }

    public function download(int $id): never
    {
        require_role('patient');
        $prescription = $this->prescriptions->find($id, (int) $_SESSION['demo_user_id']);
        if (!$prescription) {
            http_response_code(404);
            exit('Ordonnance introuvable.');
        }
        PdfDownload::send($prescription);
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
