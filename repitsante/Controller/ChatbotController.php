<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/CreneauController.php';
require_once __DIR__ . '/MedecinController.php';
require_once __DIR__ . '/RendezVousController.php';

/**
 * Controller/ChatbotController.php
 * Assistant virtuel à règles (fonctionnalité avancée) : reconnaît des mots-clés dans la question
 * et répond avec des données réelles de la base (créneaux libres, médecins, rendez-vous du patient).
 * Aucun service externe : tout reste dans le projet.
 */
class ChatbotController
{
    /** Minuscules + suppression des accents pour comparer les mots-clés. */
    private function normalize(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        return strtr($s, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', '’' => "'",
        ]);
    }

    private function has(string $text, array $words): bool
    {
        foreach ($words as $w) {
            if (strpos($text, $w) !== false) {
                return true;
            }
        }
        return false;
    }

    /** Service cité dans la question (0 = aucun). */
    private function detectService(string $t): int
    {
        if ($this->has($t, ['analyse', 'laboratoire', 'prise de sang'])) return 1;
        if ($this->has($t, ['radio', 'scanner', 'irm', 'echo'])) return 2;
        if ($this->has($t, ['consultation'])) return 3;
        return 0;
    }

    /** @return array{reply: string, links: array} */
    public function answer(string $message): array
    {
        $t = $this->normalize(trim($message));
        $isPatient = ($_SESSION['role'] ?? '') === 'user';
        $links = [];
        $service = $this->detectService($t);

        if ($t === '') {
            return ['reply' => 'Posez-moi une question, par exemple : « quels créneaux sont libres ? »', 'links' => []];
        }

        if ($this->has($t, ['merci'])) {
            return ['reply' => 'Avec plaisir ! N\'hésitez pas si vous avez d\'autres questions.', 'links' => []];
        }

        // Mes rendez-vous (patient)
        if ($this->has($t, ['mes rendez', 'mes rdv', 'mon rendez', 'mon rdv'])) {
            if (!$isPatient) {
                return ['reply' => 'Cette information est réservée aux patients connectés.', 'links' => []];
            }
            $now = date('Y-m-d H:i:s');
            $mine = array_values(array_filter(
                (new RendezVousController())->listByPatient(AuthController::userId()),
                fn($r) => $r['statut'] === 'actif' && $r['date'] . ' ' . $r['heure'] > $now
            ));
            if (!$mine) {
                return ['reply' => 'Vous n\'avez aucun rendez-vous à venir.', 'links' => [['label' => 'Prendre rendez-vous', 'url' => 'index.php?action=accueil']]];
            }
            $lines = array_map(fn($r) => '• ' . serviceLabel((int) $r['id_service']) . ' le ' . dateFr($r['date']) . ' à ' . substr($r['heure'], 0, 5), array_slice($mine, 0, 5));
            return ['reply' => "Vos prochains rendez-vous :\n" . implode("\n", $lines), 'links' => [['label' => 'Gérer mes rendez-vous', 'url' => 'index.php?action=mes_rdv']]];
        }

        // Annulation
        if ($this->has($t, ['annul'])) {
            return ['reply' => "Pour annuler : ouvrez « Mes rendez-vous » puis cliquez sur Annuler.\nRègle : l'annulation est impossible moins de 24 h avant le rendez-vous. Le créneau est alors libéré.",
                'links' => $isPatient ? [['label' => 'Mes rendez-vous', 'url' => 'index.php?action=mes_rdv']] : []];
        }

        // Médecins
        if ($this->has($t, ['medecin', 'docteur', 'specialiste', 'specialite', ' dr '])) {
            $list = (new MedecinController())->listActive($service ?: null);
            if (!$list) {
                return ['reply' => 'Aucun médecin trouvé pour ce service.', 'links' => []];
            }
            $lines = array_map(fn($m) => '• Dr ' . $m['prenom'] . ' ' . $m['nom'] . ' — ' . $m['specialite'] . ' (' . serviceLabel((int) $m['id_service']) . ')', array_slice($list, 0, 6));
            return ['reply' => "Nos médecins :\n" . implode("\n", $lines), 'links' => []];
        }

        // Créneaux libres
        if ($this->has($t, ['creneau', 'disponib', 'libre', 'prochain'])) {
            $list = (new CreneauController())->listAvailable();
            if ($service) {
                $list = array_values(array_filter($list, fn($c) => (int) $c['id_service'] === $service));
            }
            if (!$list) {
                return ['reply' => 'Aucun créneau libre pour le moment.', 'links' => []];
            }
            $top = array_slice($list, 0, 5);
            $lines = array_map(fn($c) => '• ' . serviceLabel((int) $c['id_service']) . ' — ' . dateFr($c['date']) . ' à ' . substr($c['heure'], 0, 5)
                . ($c['m_nom'] ? ' (Dr ' . $c['m_nom'] . ')' : ''), $top);
            if ($isPatient) {
                foreach (array_slice($top, 0, 3) as $c) {
                    $links[] = ['label' => 'Réserver le ' . dateFr($c['date']) . ' ' . substr($c['heure'], 0, 5), 'url' => 'index.php?action=rdv_new&creneau=' . (int) $c['id_horaire']];
                }
            }
            return ['reply' => "Prochains créneaux libres :\n" . implode("\n", $lines), 'links' => $links];
        }

        // Réservation
        if ($this->has($t, ['reserv', 'prendre', 'rendez', 'rdv'])) {
            return ['reply' => "Pour réserver : 1) choisissez un créneau libre sur l'accueil ou le calendrier, 2) cliquez sur Réserver, 3) saisissez le motif (5 à 255 caractères) et ajoutez au besoin une pièce jointe, 4) validez.",
                'links' => $isPatient ? [['label' => 'Voir les créneaux', 'url' => 'index.php?action=accueil'], ['label' => 'Ouvrir le calendrier', 'url' => 'index.php?action=calendrier']] : []];
        }

        // Horaires
        if ($this->has($t, ['horaire', 'heure', 'ouvert', 'dimanche', 'quand'])) {
            return ['reply' => 'Les créneaux sont proposés du lundi au samedi, de 08:00 à 17:30, par pas de 15 minutes. Aucun créneau le dimanche.', 'links' => []];
        }

        // Pièce jointe
        if ($this->has($t, ['piece jointe', 'fichier', 'ordonnance', 'pdf', 'document'])) {
            return ['reply' => 'Vous pouvez joindre un fichier PDF, JPG ou PNG de 2 Mo maximum à votre rendez-vous (ordonnance, analyse...).', 'links' => []];
        }

        // Calendrier
        if ($this->has($t, ['calendrier', 'agenda', 'mois'])) {
            return ['reply' => 'Le calendrier affiche les créneaux libres du mois et vos rendez-vous.', 'links' => [['label' => 'Ouvrir le calendrier', 'url' => 'index.php?action=calendrier']]];
        }

        // Salutations / aide
        if ($this->has($t, ['bonjour', 'salut', 'hello', 'bonsoir', 'salam', 'aide', 'help'])) {
            return ['reply' => "Bonjour ! Je peux vous renseigner sur les créneaux libres, les médecins, la réservation, l'annulation, les horaires et vos rendez-vous.", 'links' => []];
        }

        return ['reply' => "Je n'ai pas compris. Essayez : « créneaux libres », « médecins », « comment réserver ? », « annuler un rendez-vous », « mes rendez-vous » ou « horaires ».", 'links' => []];
    }

    /** Point d'entrée AJAX : POST index.php?action=chatbot (message + csrf_token) → JSON. */
    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!AuthController::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['reply' => 'Veuillez vous connecter.', 'links' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!isPost()) {
            http_response_code(405);
            echo json_encode(['reply' => 'Méthode non autorisée.', 'links' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $message = mb_substr((string) ($_POST['message'] ?? ''), 0, 200);
        echo json_encode($this->answer($message), JSON_UNESCAPED_UNICODE);
    }
}
