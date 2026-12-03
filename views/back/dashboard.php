<?php $title = 'Tableau de bord'; $activePage = 'dashboard'; ?>
<div class="page-heading"><div><span class="eyebrow">VUE D’ENSEMBLE</span><h1>Tableau de bord</h1><p>Suivi des informations médicales fictives du module autonome.</p></div></div>
<div class="stats-grid">
    <article class="stat-card card"><div class="stat-icon">♡</div><span>Fiches médicales</span><strong><?= e($recordTotal) ?></strong><a href="<?= e(url('records')) ?>">Gérer les fiches →</a></article>
    <article class="stat-card card"><div class="stat-icon icon-purple">▧</div><span>Ordonnances</span><strong><?= e($prescriptionTotal) ?></strong><a href="<?= e(url('prescriptions')) ?>">Gérer les ordonnances →</a></article>
</div>
<section class="card callout-card"><div><span class="eyebrow">RAPPEL DE CONFIDENTIALITÉ</span><h2>Les accès sont séparés par rôle</h2><p>Les patients consultent leurs propres informations. Seul le profil professionnel de démonstration peut gérer les données.</p></div><a class="button button-outline" href="<?= e(url('statistics')) ?>">Voir les statistiques</a></section>
<div class="notice notice-warning">En environnement réel, le profil professionnel doit être validé par le système d’authentification et d’autorisations de l’application principale.</div>
