<?php
/**
 * Barre latérale unifiée à catégories déroulantes (référence visuelle : Espace Médecin repit-integration).
 * Adapte automatiquement les menus selon les permissions réelles du rôle connecté.
 */
$rsRole = isset($account) ? $account->getRole() : (string) ($_SESSION['role'] ?? 'user');
$rsCurrent = (string) ($_GET['action'] ?? ($section ?? 'home'));

$rsSvg = static function (string $name): string {
    return match ($name) {
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'file' => '<path d="M7 3h8l4 4v14H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M15 3v5h5M8 13h8M8 17h8"/>',
        'rx' => '<path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/>',
        'chart' => '<path d="M4 20V11m5 9V5m5 15v-7m5 7V8M2 21h20"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/><circle cx="9" cy="7" r="4"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5h4"/>',
        'layers' => '<path d="m12 2 10 6-10 6L2 8l10-6Zm10 11-10 6-10-6m20 5-10 5-10-5"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.3l7.8-7.8 1-1.1a5.5 5.5 0 0 0 0-7.8Z"/>',
        'route' => '<circle cx="5" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M8 19c8 0 10-4 10-11"/>',
        'message' => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m10 2-1 3-2 1-3-1-2 4 2 2v2l-2 2 2 4 3-1 2 1 1 3h4l1-3 2-1 3 1 2-4-2-2v-2l2-2-2-4-3 1-2-1-1-3h-4Z"/>',
        'bot' => '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4M9 14h.01M15 14h.01M9 18h6"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
        default => '<circle cx="12" cy="12" r="8"/>',
    };
};

$rsPrefix = $rsNavPrefix ?? '';

if ($rsRole === 'medecin') {
    $rsGroups = [
        'Espace médical' => [
            ['medical', 'grid', 'Tableau de bord', $rsPrefix . 'index.php?action=medical'],
            ['records', 'file', 'Fiches médicales', $rsPrefix . 'index.php?action=records'],
            ['prescriptions', 'rx', 'Ordonnances', $rsPrefix . 'index.php?action=prescriptions'],
            ['medical-statistics', 'chart', 'Statistiques', $rsPrefix . 'index.php?action=medical-statistics'],
        ],
        'Mon planning' => [
            ['admin_rdv', 'calendar', 'Rendez-vous', $rsPrefix . 'index.php?action=calendrier'],
            ['accueil', 'clock', 'Créneaux', $rsPrefix . 'index.php?action=accueil'],
            ['calendrier', 'calendar', 'Calendrier', $rsPrefix . 'index.php?action=calendrier'],
        ],
        'Vie de la plateforme' => [
            ['articles', 'layers', 'Articles', $rsPrefix . 'index.html'],
            ['commentaires', 'message', 'Commentaires', $rsPrefix . 'index.html#articles'],
            ['public_events', 'calendar', 'Événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_events'],
            ['public_sponsors', 'users', 'Sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_sponsors'],
            ['dons', 'heart', 'Dons de sang', $rsPrefix . 'dons.html'],
            ['activities', 'route', 'Activités', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/index.php'],
        ],
        'Assistance' => [
            ['reclamations', 'message', 'Réclamations', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/messages.php'],
            ['messages', 'message', 'Messagerie', $rsPrefix . 'index.php?action=messages'],
            ['chatbot', 'bot', 'Chatbot', '#chat-btn'],
        ],
        'Mon compte' => [
            ['dashboard', 'user', 'Mon profil', $rsPrefix . 'index.php?action=dashboard'],
            ['password-change', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=password-change'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'record-create', 'record-edit', 'record-detail' => 'records',
        'prescription-create', 'prescription-edit', 'prescription-detail' => 'prescriptions',
        'profile-edit' => 'dashboard',
        'message-new', 'conversation' => 'messages',
        'medical-records' => 'records',
        default => $rsCurrent,
    };
} elseif ($rsRole === 'admin') {
    $rsGroups = [
        'Administration' => [
            ['admin', 'grid', 'Tableau de bord', $rsPrefix . 'index.php?action=admin'],
            ['users', 'users', 'Gestion des utilisateurs', $rsPrefix . 'index.php?action=users'],
            ['user-create', 'plus', 'Ajouter un utilisateur', $rsPrefix . 'index.php?action=user-create'],
            ['blocked-users', 'lock', 'Utilisateurs bloqués', $rsPrefix . 'index.php?action=blocked-users'],
            ['statistics', 'chart', 'Statistiques utilisateurs', $rsPrefix . 'index.php?action=statistics'],
        ],
        'Gestion des rendez-vous' => [
            ['admin_planning', 'grid', 'Suivi du planning', $rsPrefix . 'index.php?action=admin_planning'],
            ['admin_medecins', 'user', 'Médecins', $rsPrefix . 'index.php?action=admin_medecins'],
            ['admin_creneaux', 'clock', 'Créneaux', $rsPrefix . 'index.php?action=admin_creneaux'],
            ['admin_rdv', 'calendar', 'Rendez-vous', $rsPrefix . 'index.php?action=admin_rdv'],
            ['calendrier', 'calendar', 'Calendrier', $rsPrefix . 'index.php?action=calendrier'],
        ],
        'Activités et réclamations' => [
            ['admin-activities', 'route', 'Activités', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/activites-liste.php'],
            ['admin-subscriptions', 'users', 'Abonnements', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/subscription-form.php'],
            ['admin-reclamations', 'message', 'Réclamations', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/reclamations.php'],
        ],
        'Événements et sponsors' => [
            ['admin_events_dash', 'chart', 'Tableau de bord', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=admin_dashboard'],
            ['events', 'calendar', 'Gestion des événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=events'],
            ['sponsors', 'users', 'Gestion des sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=sponsors'],
        ],
        'Articles et commentaires' => [
            ['admin-articles', 'layers', 'Articles', $rsPrefix . 'admin/index.html'],
            ['admin-comments', 'message', 'Commentaires', $rsPrefix . 'admin/commentaires.html'],
        ],
        'Dons de sang' => [
            ['admin-dons', 'heart', 'Demandes de don', $rsPrefix . 'admin/dons.html'],
            ['dons-public', 'heart', 'Vue publique', $rsPrefix . 'dons.html'],
        ],
        'Messagerie et notifications' => [
            ['messages', 'message', 'Messagerie interne', $rsPrefix . 'index.php?action=messages'],
            ['admin-comptes-notif', 'bell', 'Comptes & Notifications', $rsPrefix . 'admin/comptes.html'],
        ],
        'Mon compte' => [
            ['admin-profile', 'user', 'Profil administrateur', $rsPrefix . 'index.php?action=admin-profile'],
            ['admin-settings', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=admin-settings'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'dashboard' => 'admin',
        'user-edit', 'user-details', 'user-delete' => 'users',
        'admin_medecin_new', 'admin_medecin_edit' => 'admin_medecins',
        'admin_creneau_new', 'admin_creneau_edit', 'appointments' => 'admin_creneaux',
        'admin_rdv_new', 'admin_rdv_edit', 'rendez-vous' => 'admin_rdv',
        'planning' => 'admin_planning',
        'calendar' => 'calendrier',
        'settings' => 'admin-settings',
        'message-new', 'conversation' => 'messages',
        default => $rsCurrent,
    };
} elseif ($rsRole === 'responsable_service') {
    $rsGroups = [
        'Activités et réclamations' => [
            ['admin-reclamations', 'message', 'Réclamations', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/reclamations.php'],
            ['admin-activities', 'route', 'Activités', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/activites-liste.php'],
            ['admin-subscriptions', 'users', 'Abonnements', $rsPrefix . 'Modules/ActivitiesComplaints/views/BackOffice/subscription-form.php'],
        ],
        'Vie de la plateforme' => [
            ['public_events', 'calendar', 'Événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_events'],
            ['public_sponsors', 'users', 'Sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_sponsors'],
            ['articles', 'layers', 'Articles', $rsPrefix . 'index.html'],
            ['dons', 'heart', 'Dons de sang', $rsPrefix . 'dons.html'],
        ],
        'Assistance' => [
            ['messages', 'message', 'Messagerie', $rsPrefix . 'index.php?action=messages'],
            ['chatbot', 'bot', 'Chatbot', '#chat-btn'],
        ],
        'Mon compte' => [
            ['dashboard', 'user', 'Mon profil', $rsPrefix . 'index.php?action=dashboard'],
            ['password-change', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=password-change'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'profile', 'profile-edit' => 'dashboard',
        'message-new', 'conversation' => 'messages',
        default => $rsCurrent,
    };
} else {
    $rsGroups = [
        'Mon espace' => [
            ['dashboard', 'grid', 'Mon profil', $rsPrefix . 'index.php?action=dashboard'],
        ],
        'Mon espace médical' => [
            ['my-record', 'file', 'Ma fiche médicale', $rsPrefix . 'index.php?action=my-record'],
            ['my-prescriptions', 'rx', 'Mes ordonnances', $rsPrefix . 'index.php?action=my-prescriptions'],
        ],
        'Mes rendez-vous' => [
            ['rdv_new', 'plus', 'Prendre un RDV', $rsPrefix . 'index.php?action=rdv_new'],
            ['accueil', 'clock', 'Créneaux libres', $rsPrefix . 'index.php?action=accueil'],
            ['mes_rdv', 'calendar', 'Mes rendez-vous', $rsPrefix . 'index.php?action=mes_rdv'],
            ['calendrier', 'calendar', 'Calendrier', $rsPrefix . 'index.php?action=calendrier'],
        ],
        'Vie de la plateforme' => [
            ['activities', 'route', 'Activités', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/index.php'],
            ['public_events', 'calendar', 'Événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_events'],
            ['public_sponsors', 'users', 'Sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_sponsors'],
            ['articles', 'layers', 'Articles', $rsPrefix . 'index.html'],
            ['dons', 'heart', 'Dons de sang', $rsPrefix . 'dons.html'],
            ['compte-don', 'heart', 'Mes demandes de don', $rsPrefix . 'compte.html'],
        ],
        'Assistance' => [
            ['reclamations', 'message', 'Mes réclamations', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/messages.php'],
            ['reclamation-new', 'plus', 'Nouvelle réclamation', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/reclamation-form.php'],
            ['messages', 'message', 'Messagerie', $rsPrefix . 'index.php?action=messages'],
            ['chatbot', 'bot', 'Chatbot', '#chat-btn'],
        ],
        'Mon compte' => [
            ['profile-edit', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=profile-edit'],
            ['password-change', 'lock', 'Mot de passe', $rsPrefix . 'index.php?action=password-change'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'profile' => 'dashboard',
        'my-record-detail' => 'my-record',
        'my-prescription-detail' => 'my-prescriptions',
        'rdv_edit' => 'mes_rdv',
        'message-new', 'conversation' => 'messages',
        default => $rsCurrent,
    };
}

$firstGroup = true;
foreach ($rsGroups as $heading => $items):
    $isOpen = false;
    foreach ($items as [$key]) {
        if ($key === $rsSelected) {
            $isOpen = true;
            break;
        }
    }
    if (!$isOpen && $firstGroup && !in_array($rsSelected, array_column(array_merge(...array_values($rsGroups)), 0), true)) {
        $isOpen = true;
    }
    $firstGroup = false;
?>
    <details class="doctor-group" name="rs-sidebar-menu"<?= $isOpen ? ' open' : '' ?>>
        <summary><?= e($heading) ?></summary>
        <div class="doctor-group-links">
            <?php foreach ($items as [$key, $iconName, $label, $href]):
                $isActive = ($key === $rsSelected);
                $isChatTrigger = ($href === '#chat-btn');
            ?>
                <a href="<?= e($href) ?>"<?= $isActive ? ' class="active" aria-current="page"' : '' ?><?= $isChatTrigger ? ' data-open-chatbot' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $rsSvg($iconName) ?></svg>
                    <span class="sidebar-navigation-label"><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </details>
<?php endforeach; ?>
