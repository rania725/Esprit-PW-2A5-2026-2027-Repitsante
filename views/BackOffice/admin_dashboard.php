<?php $title = 'Tableau de bord Admin'; $activePage = 'dashboard'; ?>
<div class="page-heading">
    <div><span class="eyebrow">ADMINISTRATION TECHNIQUE</span><h1>Tableau de bord Admin</h1><p>Cette session de démonstration donne accès au Back Office sans exposer de données médicales.</p></div>
</div>
<section class="card admin-access-card">
    <div class="card-icon icon-purple"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 1.2 1-1.2 2.1-1.5-.4a8 8 0 0 1-1.5.9l-.3 1.6h-2.4l-.4-1.5a8 8 0 0 1-1.7 0l-.4 1.5H8.8l-.3-1.6a8 8 0 0 1-1.5-.9l-1.5.4-1.2-2.1 1.2-1a8 8 0 0 1-.1-1.8l-1.2-1 1.2-2.1 1.5.4a8 8 0 0 1 1.5-.9l.3-1.6h2.4l.4 1.5a8 8 0 0 1 1.7 0l.4-1.5h2.4l.3 1.6a8 8 0 0 1 1.5.9l1.5-.4 1.2 2.1-1.2 1a8 8 0 0 1 .1 1.8Z"/></svg></div>
    <div>
        <h2>Accès limité par rôle</h2>
        <p>Les fiches médicales, les ordonnances et leurs statistiques sont réservées au profil Médecin. Le rôle Admin ne permet ni leur consultation ni leur modification.</p>
    </div>
</section>
<div class="notice notice-warning">Aucune table User n’est créée dans <code>repitsante_medical</code>. À l’intégration, cette session devra être remplacée par le compte Admin du module User dans la base <code>repit_sante</code>.</div>
