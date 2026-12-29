<div class="admin-page-heading">
    <div><span class="eyebrow eyebrow-pink">VUE D’ENSEMBLE</span><h1>Tableau de bord</h1><p>Bienvenue dans votre espace de gestion Répit Santé.</p></div>
    <div class="admin-actions">
        <a class="button button-pink" href="?page=event_create"><span>＋</span> Ajouter un événement</a>
        <a class="button button-outline" href="?page=sponsor_create"><span>＋</span> Ajouter un sponsor</a>
    </div>
</div>

<section class="dashboard-welcome">
    <div><span class="eyebrow">ESPACE ADMINISTRATEUR</span><h2>Les liens qui font avancer les soins.</h2><p>Retrouvez ici les rendez-vous et les partenaires de votre module.</p></div>
    <div class="welcome-mark" aria-hidden="true">RS</div>
</section>

<section class="stat-grid" aria-label="Statistiques du module">
    <article class="stat-card"><span class="stat-icon stat-pink">▦</span><span class="stat-label">Événements enregistrés</span><strong><?= (int) $eventCount ?></strong><a href="?page=events">Gérer les événements <span>→</span></a></article>
    <article class="stat-card"><span class="stat-icon stat-blue">◷</span><span class="stat-label">À venir</span><strong><?= (int) $upcomingCount ?></strong><a href="?page=events">Voir le calendrier <span>→</span></a></article>
    <article class="stat-card"><span class="stat-icon stat-teal">♡</span><span class="stat-label">Sponsors</span><strong><?= (int) $sponsorCount ?></strong><a href="?page=sponsors">Gérer les sponsors <span>→</span></a></article>
    <article class="stat-card"><span class="stat-icon stat-navy">⌘</span><span class="stat-label">Avec événement associé</span><strong><?= (int) $sponsoredCount ?></strong><a href="?page=sponsors">Voir les partenariats <span>→</span></a></article>
</section>

<section class="dashboard-panel">
    <div class="panel-heading"><div><h2>Événements récents</h2><p>Les dernières dates ajoutées au module.</p></div><a class="text-link" href="?page=events">Tout afficher <span>→</span></a></div>
    <?php if (!$latestEvents): ?>
        <div class="empty-state"><span class="empty-state-icon">▦</span><p>Aucun événement enregistré pour le moment.</p><a class="button button-pink" href="?page=event_create">Créer le premier événement</a></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Événement</th><th>Type</th><th>Mode</th><th></th></tr></thead><tbody>
        <?php foreach ($latestEvents as $event): ?><tr><td><span class="table-date"><?= e($event['date']) ?></span></td><td><strong><?= e($event['sujet']) ?></strong></td><td><?= e($event['type']) ?></td><td><span class="status-pill"><?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></span></td><td><a class="table-action" href="?page=event_show&amp;id=<?= (int) $event['idE'] ?>">Détails →</a></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
