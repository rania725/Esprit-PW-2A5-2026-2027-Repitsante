<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/CreneauController.php';
require_once __DIR__ . '/RendezVousController.php';

/**
 * Controller/HomeController.php
 * Pages d'accueil qui rassemblent plusieurs tables :
 * accueil du patient (front) et tableau de bord de l'admin (back).
 */
class HomeController
{
    public function accueil(): void
    {
        AuthController::requireAuth();
        $role = (string) ($_SESSION['role'] ?? 'user');
        $rdvs = new RendezVousController();
        $isPatient = ($role === 'user');
        render('Home/accueil', [
            'title' => $isPatient ? 'Créneaux disponibles' : 'Aperçu des créneaux',
            'active' => 'accueil',
            'libres' => (new CreneauController())->listAvailable(),
            'prochains' => $isPatient ? array_filter(
                $rdvs->listByPatient(AuthController::userId()),
                fn($r) => $r['statut'] === 'actif' && $r['date'] . ' ' . $r['heure'] > date('Y-m-d H:i:s')
            ) : [],
        ], 'back');
    }

    public function dashboard(): void
    {
        AuthController::requireRole('admin');
        render('Home/dashboard', [
            'title' => 'Tableau de bord', 'active' => 'admin',
            'stats' => (new CreneauController())->stats(),
            'recents' => (new RendezVousController())->listRecent(5),
        ], 'back');
    }
}
