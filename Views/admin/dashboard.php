<?php
$cards = [
    ['users', $kpis['users'], 'Utilisateurs', url('users')],
    ['user', $kpis['medecins'], 'Médecins', url('admin_medecins')],
    ['calendar', $kpis['rdv'], 'Rendez-vous', url('admin_rdv')],
    ['clock', $kpis['creneaux'], 'Créneaux', url('admin_creneaux')],
    ['route', $kpis['activites'], 'Activités', 'Modules/ActivitiesComplaints/views/BackOffice/activites-liste.php'],
    ['message', $kpis['reclamations'], 'Réclamations', 'Modules/ActivitiesComplaints/views/BackOffice/reclamations.php'],
    ['calendar', $kpis['evenements'], 'Événements', 'Modules/SponsorsEvents/index.php?page=events'],
    ['users', $kpis['sponsors'], 'Sponsors', 'Modules/SponsorsEvents/index.php?page=sponsors'],
    ['layers', $kpis['articles'], 'Articles', url('admin-articles-view')],
    ['message', $kpis['commentaires'], 'Commentaires', url('admin-commentaires-view')],
    ['plus', $kpis['dons'], 'Dons de sang', url('admin-dons-view')],
    ['check', $kpis['abonnements'], 'Abonnements', 'Modules/ActivitiesComplaints/views/BackOffice/subscription-form.php'],
];
$maxMonth = max(1, ...array_map(static fn (array $r): int => (int) $r['total'], $monthlyUsers ?: [['total' => 1]]));
$roleTotal = max(1, (int) $stats['total']);
$roleBars = [
    ['Utilisateurs', (int) $stats['users']],
    ['Administrateurs', (int) $stats['administrators']],
    ['Médecins', (int) $stats['medecins']],
    ['Resp. Service', (int) $kpis['services_users']],
];
?>
<section class="rs-admin-kpis" aria-label="Indicateurs globaux">
    <?php foreach ($cards as [$sym, $value, $label, $href]): ?>
        <article class="rs-kpi-card">
            <span class="rs-kpi-icon" aria-hidden="true"><?php $icon($sym); ?></span>
            <div class="rs-kpi-body">
                <strong><?= e((string) $value) ?></strong>
                <span><?= e($label) ?></span>
                <a href="<?= e($href) ?>">Consulter →</a>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="rs-service-strip" aria-label="Suivi des services">
    <span class="eyebrow">Suivi des services</span>
    <p>
        <strong><?= e((string) $kpis['rdv_actifs']) ?></strong> rendez-vous actifs ·
        <strong><?= e((string) $kpis['creneaux_libres']) ?></strong> créneaux libres ·
        <strong><?= e((string) $kpis['reclamations_new']) ?></strong> nouvelles réclamations ·
        <strong><?= e((string) $kpis['articles_pub']) ?></strong> articles publiés ·
        <strong><?= e((string) $kpis['commentaires_wait']) ?></strong> commentaires en attente ·
        <strong><?= e((string) $kpis['dons_wait']) ?></strong> dons en attente
    </p>
    <p>
        <strong><?= e((string) $stats['active']) ?></strong> comptes actifs ·
        <strong><?= e((string) $stats['blocked']) ?></strong> bloqués ·
        <strong><?= e((string) $stats['new_users']) ?></strong> inscriptions sur 30 jours
    </p>
</section>

<section class="rs-charts-grid" aria-label="Graphiques statistiques">
    <article class="rs-chart-card">
        <span class="eyebrow">Évolution mensuelle</span>
        <h2>Inscriptions par mois</h2>
        <?php if ($monthlyUsers !== []): ?>
            <div class="rs-bars">
                <?php foreach ($monthlyUsers as $row):
                    $h = max(14, (int) round(((int) $row['total'] / $maxMonth) * 100));
                ?>
                    <div class="rs-bar-col">
                        <span class="rs-bar-val"><?= e((string) $row['total']) ?></span>
                        <div class="rs-bar-pill" style="height: <?= $h ?>%;"></div>
                        <span class="rs-bar-lbl"><?= e((string) $row['mois']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Aucune donnée mensuelle disponible.</p>
        <?php endif; ?>
    </article>

    <article class="rs-chart-card">
        <span class="eyebrow">Plateforme Répit Santé</span>
        <h2>Répartition des comptes</h2>
        <div class="rs-progress-list">
            <?php foreach ($roleBars as [$roleName, $roleCount]):
                $pct = (int) round(($roleCount / $roleTotal) * 100);
            ?>
                <div class="rs-progress-row">
                    <span class="rs-progress-label"><?= e($roleName) ?></span>
                    <div class="rs-progress-track">
                        <div class="rs-progress-fill" style="width: <?= max(4, $pct) ?>%;"></div>
                    </div>
                    <strong><?= e((string) $roleCount) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</section>

<section class="rs-chart-card" aria-label="Accès rapide">
    <span class="eyebrow">Actions rapides</span>
    <h2>Gestion centralisée</h2>
    <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <a class="button" href="<?= e(url('users')) ?>">Gérer les utilisateurs</a>
        <a class="button button-outline" href="<?= e(url('blocked-users')) ?>">Comptes bloqués</a>
        <a class="button button-outline" href="<?= e(url('admin_planning')) ?>">Planning RDV</a>
        <a class="button button-outline" href="Modules/SponsorsEvents/index.php?page=admin_dashboard">Bilan Événements &amp; Sponsors</a>
        <a class="button button-outline" href="Modules/ActivitiesComplaints/views/BackOffice/reclamations.php">Traiter les réclamations</a>
        <a class="button button-outline" href="<?= e(url('admin-comptes-view')) ?>">Notifications e-mail</a>
    </div>
</section>
