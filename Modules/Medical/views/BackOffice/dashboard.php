<?php $title = 'Tableau de bord'; $activePage = 'dashboard'; ?>
<div class="page-heading"><div><span class="eyebrow">VUE D’ENSEMBLE</span><h1>Tableau de bord</h1><p>Suivi des fiches médicales et des ordonnances.</p></div></div>
<div class="stats-grid">
    <article class="stat-card card"><div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.8a5.5 5.5 0 0 0-7.8 0L12 5.9l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z"/><path d="M3 12h5l2-4 3 8 2-4h6"/></svg></div><span>Fiches médicales</span><strong data-count-up><?= e($recordTotal) ?></strong><a href="<?= e(url('records')) ?>">Gérer les fiches →</a></article>
    <article class="stat-card card"><div class="stat-icon icon-purple"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/></svg></div><span>Ordonnances</span><strong data-count-up><?= e($prescriptionTotal) ?></strong><a href="<?= e(url('prescriptions')) ?>">Gérer les ordonnances →</a></article>
</div>
<section class="card callout-card"><div><span class="eyebrow">RAPPEL DE CONFIDENTIALITÉ</span><h2>Les accès sont séparés par rôle</h2><p>Les patients consultent leurs propres informations. Seul le médecin peut gérer les données.</p></div><a class="button button-outline" href="<?= e(url('medical-statistics')) ?>">Voir les statistiques</a></section>
<div class="notice notice-warning">Les fonctions Gemini sont réservées aux dossiers de démonstration.</div>
