<section class="metrics" aria-label="Statistiques des utilisateurs">
    <?php foreach ($metrics as [$symbol, $count, $label]): ?>
        <article class="panel metric">
            <span class="metric-icon"><?php $icon($symbol); ?></span>
            <div><strong><?= e($count) ?></strong><p><?= e($label) ?></p></div>
        </article>
    <?php endforeach; ?>
</section>

<section class="panel dashboard-user-summary" aria-labelledby="user-summary-heading">
    <div class="section-toolbar">
        <h2 class="panel-heading" id="user-summary-heading"><?php $icon('users'); ?> Répartition des utilisateurs</h2>
        <a class="text-action" href="<?= e(url('statistics')) ?>">Voir toutes les statistiques</a>
    </div>
    <div class="role-summary">
        <p><span>Administrateurs</span><strong><?= e((string) $stats['administrators']) ?></strong></p>
        <p><span>Médecins</span><strong><?= e((string) $stats['medecins']) ?></strong></p>
        <p><span>Utilisateurs</span><strong><?= e((string) $stats['users']) ?></strong></p>
    </div>
</section>

<section class="panel dashboard-user-summary" aria-labelledby="admin-shortcuts-heading">
    <h2 class="panel-heading" id="admin-shortcuts-heading"><?php $icon('settings'); ?> Accès rapide</h2>
    <div class="button-row">
        <a class="button" href="<?= e(url('users')) ?>">Gérer les utilisateurs</a>
        <a class="button button-outline" href="<?= e(url('blocked-users')) ?>">Comptes bloqués</a>
        <a class="button button-outline" href="<?= e(url('medical')) ?>">Coordination médicale</a>
    </div>
</section>
