<?php
declare(strict_types=1);

require_once __DIR__ . '/FicheMedicaleController.php';
require_once __DIR__ . '/OrdonnanceController.php';

class DashboardController
{
    public function __construct(
        private FicheMedicaleController $records,
        private OrdonnanceController $ordonnances
    )
    {
    }

    public function show(): void
    {
        require_any_role(['admin', 'doctor']);
        if (($_SESSION['demo_role'] ?? null) === 'admin') {
            render('BackOffice/admin_dashboard', [], 'back');
            return;
        }

        require_role('doctor');
        render('BackOffice/dashboard', [
            'recordTotal' => $this->records->statistics()['total'],
            'prescriptionTotal' => $this->ordonnances->countAll(),
        ], 'back');
    }

    public function statistics(): void
    {
        require_role('doctor');
        render('BackOffice/statistics', [
            'recordStats' => $this->records->statistics(),
            'monthly' => $this->ordonnances->statisticsByMonth(),
            'prescriptionTotal' => $this->ordonnances->countAll(),
        ], 'back');
    }
}
