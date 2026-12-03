<?php
declare(strict_types=1);

class DashboardController
{
    public function __construct(
        private ?MedicalRecord $records = null,
        private ?Prescription $prescriptions = null
    )
    {
    }

    public function show(): void
    {
        require_any_role(['admin', 'doctor']);
        if (($_SESSION['demo_role'] ?? null) === 'admin') {
            render('back/admin_dashboard', [], 'back');
            return;
        }

        require_role('doctor');
        if (!$this->records || !$this->prescriptions) {
            throw new LogicException('Les services médicaux sont requis pour le tableau de bord médecin.');
        }
        render('back/dashboard', [
            'recordTotal' => $this->records->statistics()['total'],
            'prescriptionTotal' => $this->prescriptions->countAll(),
        ], 'back');
    }

    public function statistics(): void
    {
        require_role('doctor');
        if (!$this->records || !$this->prescriptions) {
            throw new LogicException('Les services médicaux sont requis pour les statistiques.');
        }
        render('back/statistics', [
            'recordStats' => $this->records->statistics(),
            'monthly' => $this->prescriptions->statisticsByMonth(),
            'prescriptionTotal' => $this->prescriptions->countAll(),
        ], 'back');
    }
}
