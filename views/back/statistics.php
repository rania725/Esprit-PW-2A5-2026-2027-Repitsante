<?php $title = 'Statistiques'; $activePage = 'statistics'; ?>
<div class="page-heading"><div><span class="eyebrow">DONNÉES DE LA BASE</span><h1>Statistiques</h1><p>Chiffres calculés en direct à partir des enregistrements MySQL.</p></div></div>
<div class="stats-grid">
    <article class="stat-card card"><div class="stat-icon">♡</div><span>Total des fiches médicales</span><strong><?= e($recordStats['total']) ?></strong></article>
    <article class="stat-card card"><div class="stat-icon icon-purple">▧</div><span>Total des ordonnances</span><strong><?= e($prescriptionTotal) ?></strong></article>
</div>
<div class="chart-grid">
    <section class="card chart-card"><div class="card-heading"><div><span class="eyebrow">SUR LES 12 DERNIERS MOIS</span><h2>Ordonnances par mois</h2></div></div>
        <?php $maxMonth = max(array_map(static fn($row) => (int) $row['total'], $monthly ?: [['total' => 1]])); ?>
        <?php if (!$monthly): ?><p class="small-muted">Aucune donnée d’ordonnance.</p><?php else: ?><div class="bar-chart"><?php foreach ($monthly as $month): ?><div class="bar-column"><span class="bar-value"><?= e($month['total']) ?></span><div class="bar-track"><div class="bar-fill" style="height: <?= max(5, (int) round(((int) $month['total'] / $maxMonth) * 100)) ?>%"></div></div><span class="bar-label"><?= e($month['mois']) ?></span></div><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="card chart-card"><div class="card-heading"><div><span class="eyebrow">FICHES MÉDICALES</span><h2>Groupes sanguins</h2></div></div>
        <?php $maxBlood = max(array_map(static fn($row) => (int) $row['total'], $recordStats['blood_types'] ?: [['total' => 1]])); ?>
        <?php if (!$recordStats['blood_types']): ?><p class="small-muted">Aucune donnée de fiche médicale.</p><?php else: ?><div class="horizontal-chart"><?php foreach ($recordStats['blood_types'] as $blood): ?><div class="horizontal-row"><span class="blood-pill"><?= e($blood['type_sanguin']) ?></span><div class="horizontal-track"><div class="horizontal-fill" style="width: <?= max(3, (int) round(((int) $blood['total'] / $maxBlood) * 100)) ?>%"></div></div><strong><?= e($blood['total']) ?></strong></div><?php endforeach; ?></div><?php endif; ?>
    </section>
</div>
