<section class="panel statistics-panel" aria-labelledby="statistics-heading">
    <h2 class="panel-heading" id="statistics-heading"><?php $icon('users'); ?> Statistiques actualisées depuis la base de données</h2>
    <p class="statistics-caption">Les inscriptions récentes correspondent aux 30 derniers jours.</p>
    <div class="metrics account-metrics">
        <article class="metric panel"><span class="metric-icon"><?php $icon('users'); ?></span><div><strong><?= e((string) $stats['total']) ?></strong><p>Utilisateurs au total</p></div></article>
        <article class="metric panel"><span class="metric-icon"><?php $icon('check'); ?></span><div><strong><?= e((string) $stats['active']) ?></strong><p>Utilisateurs actifs</p></div></article>
        <article class="metric panel"><span class="metric-icon"><?php $icon('lock'); ?></span><div><strong><?= e((string) $stats['blocked']) ?></strong><p>Utilisateurs bloqués</p></div></article>
        <article class="metric panel"><span class="metric-icon"><?php $icon('plus'); ?></span><div><strong><?= e((string) $stats['new_users']) ?></strong><p>Nouvelles inscriptions</p></div></article>
    </div>
    <h3 class="statistics-subheading">Répartition par rôle</h3>
    <div class="role-chart" role="list" aria-label="Nombre d’utilisateurs par rôle">
        <?php foreach ($distribution as [$label, $count, $color]): ?>
            <?php $percentage = round($count / $total * 100, 1); ?>
            <div class="role-chart-row" role="listitem">
                <div class="role-chart-label"><span><?= e($label) ?></span><strong><?= e((string) $count) ?> (<?= e((string) $percentage) ?> %)</strong></div>
                <div class="role-chart-track"><span class="<?= e($color) ?>" style="width: <?= e((string) $percentage) ?>%"></span></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
