<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/CreneauController.php';
require_once __DIR__ . '/RendezVousController.php';

/**
 * Controller/CalendrierController.php
 * Calendrier mensuel (fonctionnalité avancée).
 *  - Admin  : tous les créneaux du mois (libres / réservés) avec lien vers la modification.
 *  - Patient: créneaux libres à venir (lien « Réserver ») + ses propres rendez-vous.
 */
class CalendrierController
{
    private const MOIS = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
        'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** Lit ?m=AAAA-MM (valide) ou renvoie le mois courant. */
    private function currentMonth(): array
    {
        $m = (string) ($_GET['m'] ?? '');
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $m, $x) && (int) $x[1] >= 2000 && (int) $x[1] <= 2100) {
            return [(int) $x[1], (int) $x[2]];
        }
        return [(int) date('Y'), (int) date('n')];
    }

    public function index(): void
    {
        AuthController::requireAuth();
        $role = (string) ($_SESSION['role'] ?? 'user');
        $isAdmin = $role === 'admin';
        $isMedecin = $role === 'medecin';
        [$year, $month] = $this->currentMonth();

        // Événements groupés par jour (AAAA-MM-JJ)
        $events = [];
        $now = date('Y-m-d H:i:s');
        foreach ((new CreneauController())->listByMonth($year, $month) as $c) {
            $label = substr($c['heure'], 0, 5) . ' ' . serviceLabel((int) $c['id_service']);
            if ($c['m_nom']) {
                $label .= ' · Dr ' . $c['m_nom'];
            }
            if ($isAdmin) {
                $busy = (int) $c['nb_rdv'] > 0 || !(int) $c['disponibilite'];
                $events[$c['date']][] = [
                    'label' => $label, 'class' => $busy ? 'busy' : 'free',
                    'url' => 'index.php?action=admin_creneau_edit&id=' . (int) $c['id_horaire'],
                ];
            } elseif ($isMedecin) {
                $busy = (int) $c['nb_rdv'] > 0 || !(int) $c['disponibilite'];
                $events[$c['date']][] = [
                    'label' => $label . ($busy ? ' (réservé)' : ' (libre)'),
                    'class' => $busy ? 'busy' : 'free',
                    'url' => 'index.php?action=calendrier&m=' . sprintf('%04d-%02d', $year, $month),
                ];
            } elseif ((int) $c['disponibilite'] && $c['date'] . ' ' . $c['heure'] > $now) {
                $events[$c['date']][] = [
                    'label' => $label, 'class' => 'free',
                    'url' => 'index.php?action=rdv_new&creneau=' . (int) $c['id_horaire'],
                ];
            }
        }
        if (!$isAdmin && !$isMedecin) {
            $debut = sprintf('%04d-%02d', $year, $month);
            foreach ((new RendezVousController())->listByPatient(AuthController::userId()) as $r) {
                if ($r['statut'] === 'actif' && strpos($r['date'], $debut) === 0) {
                    $events[$r['date']][] = [
                        'label' => 'Mon RDV ' . substr($r['heure'], 0, 5) . ' ' . serviceLabel((int) $r['id_service']),
                        'class' => 'mine', 'url' => 'index.php?action=rdv_edit&id=' . (int) $r['id_rendez_vous'],
                    ];
                }
            }
        }

        $prev = date('Y-m', strtotime(sprintf('%04d-%02d-01 -1 month', $year, $month)));
        $next = date('Y-m', strtotime(sprintf('%04d-%02d-01 +1 month', $year, $month)));
        render('Calendrier/index', [
            'title' => 'Calendrier', 'active' => 'calendrier', 'isAdmin' => $isAdmin,
            'year' => $year, 'month' => $month, 'moisLabel' => self::MOIS[$month] . ' ' . $year,
            'events' => $events, 'prev' => $prev, 'next' => $next,
        ], 'back');
    }
}
