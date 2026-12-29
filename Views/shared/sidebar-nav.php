<?php
/**
 * Barre latérale unifiée à catégories déroulantes (référence visuelle : Espace Médecin).
 * - Chaque lien reste dans son espace connecté (aucun lien 403 vers un rôle interdit).
 * - Garde la catégorie de la page active OUVERTE + mémorise l'état dans sessionStorage.
 * - Lien actif mis en évidence en rose.
 */
$rsRole = isset($account) ? $account->getRole() : (string) ($_SESSION['role'] ?? 'user');
$rsCurrent = $rsCurrent ?? (string) ($_GET['action'] ?? ($section ?? 'home'));
$rsPrefix = $rsNavPrefix ?? '';

// Real SQL unread message & pending complaint counters (never fake)
$rsUnreadMessages = 0;
$rsNewComplaints = 0;
try {
    $rsUid = (int) ($_SESSION['user_id'] ?? 0);
    if ($rsUid > 0 && class_exists('Database')) {
        $rsPdo = Database::getConnection();
        $stMsg = $rsPdo->prepare(
            'SELECT COUNT(*) FROM messages m
             INNER JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = :uid
             WHERE m.sender_id <> :uid2 AND m.id > cp.last_read_message_id'
        );
        $stMsg->execute(['uid' => $rsUid, 'uid2' => $rsUid]);
        $rsUnreadMessages = (int) $stMsg->fetchColumn();
        if (in_array($rsRole, ['admin', 'responsable_service'], true)) {
            $rsNewComplaints = (int) $rsPdo->query("SELECT COUNT(*) FROM reclamation WHERE statut = 'nouvelle'")->fetchColumn();
        }
    }
} catch (Throwable) {
    $rsUnreadMessages = 0;
    $rsNewComplaints = 0;
}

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

if ($rsRole === 'medecin') {
    $rsGroups = [
        'Espace médical' => [
            ['medical', 'grid', 'Tableau de bord', $rsPrefix . 'index.php?action=medical'],
            ['records', 'file', 'Fiches médicales', $rsPrefix . 'index.php?action=records'],
            ['prescriptions', 'rx', 'Ordonnances', $rsPrefix . 'index.php?action=prescriptions'],
            ['medical-statistics', 'chart', 'Statistiques', $rsPrefix . 'index.php?action=medical-statistics'],
        ],
        'Mon planning' => [
            ['accueil', 'clock', 'Créneaux disponibles', $rsPrefix . 'index.php?action=accueil'],
            ['calendrier', 'calendar', 'Calendrier', $rsPrefix . 'index.php?action=calendrier'],
        ],
        'Vie de la plateforme' => [
            ['articles-view', 'layers', 'Articles', $rsPrefix . 'index.php?action=articles-view'],
            ['dons-view', 'heart', 'Dons de sang', $rsPrefix . 'index.php?action=dons-view'],
            ['public_events', 'calendar', 'Événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_events'],
            ['public_sponsors', 'users', 'Sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=public_sponsors'],
            ['activities', 'route', 'Activités', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/index.php'],
        ],
        'Assistance' => [
            ['reclamations', 'message', 'Mes réclamations', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/messages.php'],
            ['reclamation-new', 'plus', 'Nouvelle réclamation', $rsPrefix . 'Modules/ActivitiesComplaints/views/FrontOffice/reclamation-form.php'],
            ['messages', 'message', 'Messagerie', $rsPrefix . 'index.php?action=messages'],
            ['chatbot', 'bot', 'Chatbot', '#chat-btn'],
        ],
        'Mon compte' => [
            ['dashboard', 'user', 'Mon profil', $rsPrefix . 'index.php?action=dashboard'],
            ['password-change', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=password-change'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'record-create', 'record-edit', 'record-detail', 'medical-records' => 'records',
        'prescription-create', 'prescription-edit', 'prescription-detail' => 'prescriptions',
        'profile', 'profile-edit' => 'dashboard',
        'message-new', 'conversation' => 'messages',
        'public_event_show', 'home' => 'public_events',
        'appointments', 'calendar' => 'calendrier',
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
            ['admin_dashboard', 'chart', 'Bilan & Statistiques', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=admin_dashboard'],
            ['events', 'calendar', 'Gestion des événements', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=events'],
            ['sponsors', 'users', 'Gestion des sponsors', $rsPrefix . 'Modules/SponsorsEvents/index.php?page=sponsors'],
        ],
        'Articles et commentaires' => [
            ['admin-articles-view', 'layers', 'Articles', $rsPrefix . 'index.php?action=admin-articles-view'],
            ['admin-commentaires-view', 'message', 'Commentaires', $rsPrefix . 'index.php?action=admin-commentaires-view'],
        ],
        'Dons de sang' => [
            ['admin-dons-view', 'heart', 'Demandes de don', $rsPrefix . 'index.php?action=admin-dons-view'],
            ['dons-view', 'heart', 'Vue publique', $rsPrefix . 'index.php?action=dons-view'],
        ],
        'Messagerie et notifications' => [
            ['messages', 'message', 'Messagerie interne', $rsPrefix . 'index.php?action=messages'],
            ['admin-comptes-view', 'bell', 'Comptes & Notifications', $rsPrefix . 'index.php?action=admin-comptes-view'],
        ],
        'Mon compte' => [
            ['admin-profile', 'user', 'Profil administrateur', $rsPrefix . 'index.php?action=admin-profile'],
            ['admin-settings', 'settings', 'Paramètres', $rsPrefix . 'index.php?action=admin-settings'],
        ],
    ];
    $rsSelected = match ($rsCurrent) {
        'dashboard' => 'admin',
        'user-edit', 'user-details', 'user-delete' => 'users',
        'admin_medecin_new', 'admin_medecin_edit', 'medecins' => 'admin_medecins',
        'admin_creneau_new', 'admin_creneau_edit', 'appointments' => 'admin_creneaux',
        'admin_rdv_new', 'admin_rdv_edit', 'rendez-vous' => 'admin_rdv',
        'planning' => 'admin_planning',
        'calendar' => 'calendrier',
        'settings' => 'admin-settings',
        'message-new', 'conversation' => 'messages',
        'event_show', 'event_create', 'event_edit', 'public_events', 'public_event_show' => 'events',
        'sponsor_show', 'sponsor_create', 'sponsor_edit', 'public_sponsors' => 'sponsors',
        'admin-reclamation' => 'admin-reclamations',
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
            ['articles-view', 'layers', 'Articles', $rsPrefix . 'index.php?action=articles-view'],
            ['dons-view', 'heart', 'Dons de sang', $rsPrefix . 'index.php?action=dons-view'],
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
        'admin-reclamation' => 'admin-reclamations',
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
            ['articles-view', 'layers', 'Articles', $rsPrefix . 'index.php?action=articles-view'],
            ['dons-view', 'heart', 'Dons de sang', $rsPrefix . 'index.php?action=dons-view'],
            ['compte-don-view', 'heart', 'Mes demandes de don', $rsPrefix . 'index.php?action=compte-don-view'],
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
        'rdv_edit', 'appointments' => 'mes_rdv',
        'calendar' => 'calendrier',
        'message-new', 'conversation' => 'messages',
        default => $rsCurrent,
    };
}

$firstGroup = true;
$anyMatched = false;
foreach ($rsGroups as $items) {
    foreach ($items as [$k]) {
        if ($k === $rsSelected) { $anyMatched = true; break 2; }
    }
}
foreach ($rsGroups as $heading => $items):
    $isOpen = false;
    foreach ($items as [$key]) {
        if ($key === $rsSelected) { $isOpen = true; break; }
    }
    if (!$isOpen && !$anyMatched && $firstGroup) {
        $isOpen = true;
    }
    $groupSlug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($heading));
    $firstGroup = false;
?>
    <details class="doctor-group" data-group-id="<?= e($groupSlug) ?>"<?= $isOpen ? ' open' : '' ?>>
        <summary><?= e($heading) ?></summary>
        <div class="doctor-group-links">
            <?php foreach ($items as [$key, $iconName, $label, $href]):
                $isActive = ($key === $rsSelected);
                $isChatTrigger = ($href === '#chat-btn');
            ?>
                <a href="<?= e($href) ?>"<?= $isActive ? ' class="active" aria-current="page"' : '' ?><?= $isChatTrigger ? ' data-open-chatbot' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $rsSvg($iconName) ?></svg>
                    <span class="sidebar-navigation-label"><?= e($label) ?></span>
                    <?php if ($key === 'messages' && $rsUnreadMessages > 0): ?>
                        <span style="margin-left:auto;background:#f32972;color:#fff;font-size:11px;font-weight:800;padding:2px 7px;border-radius:999px;"><?= (int) $rsUnreadMessages ?></span>
                    <?php elseif ($key === 'admin-reclamations' && $rsNewComplaints > 0): ?>
                        <span style="margin-left:auto;background:#0097a2;color:#fff;font-size:11px;font-weight:800;padding:2px 7px;border-radius:999px;"><?= (int) $rsNewComplaints ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </details>
<?php endforeach; ?>
<script>
(function () {
    const KEY = 'rs_open_groups_' + <?= json_encode($rsRole) ?>;
    const nav = document.getElementById('rs-nav') || document.getElementById('workspace-nav');
    if (!nav) return;
    let saved = [];
    try { saved = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) {}
    const details = Array.from(nav.querySelectorAll('details.doctor-group'));
    if (Array.isArray(saved) && saved.length) {
        details.forEach((d) => {
            if (saved.includes(d.dataset.groupId)) d.open = true;
        });
    }
    // Guarantee the group containing the active link stays open
    const active = nav.querySelector('a.active');
    if (active) {
        const parent = active.closest('details.doctor-group');
        if (parent) parent.open = true;
    }
    const persist = () => {
        try {
            const openIds = details.filter(d => d.open).map(d => d.dataset.groupId);
            sessionStorage.setItem(KEY, JSON.stringify(openIds));
        } catch (e) {}
    };
    details.forEach(d => d.addEventListener('toggle', persist));
    // Chatbot trigger inside sidebar
    nav.querySelectorAll('[data-open-chatbot]').forEach(el => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            const btn = document.getElementById('chat-btn');
            if (btn) btn.click();
        });
    });
})();
</script>
