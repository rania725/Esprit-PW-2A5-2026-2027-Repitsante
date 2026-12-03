<?php $title = 'Tableau de bord Admin'; $activePage = 'dashboard'; ?>
<div class="page-heading">
    <div><span class="eyebrow">ADMINISTRATION TECHNIQUE</span><h1>Tableau de bord Admin</h1><p>Cette session de démonstration donne accès au Back Office sans exposer de données médicales.</p></div>
</div>
<section class="card admin-access-card">
    <div class="card-icon icon-purple">⚙</div>
    <div>
        <h2>Accès limité par rôle</h2>
        <p>Les fiches médicales, les ordonnances et leurs statistiques sont réservées au profil Médecin. Le rôle Admin ne permet ni leur consultation ni leur modification.</p>
    </div>
</section>
<div class="notice notice-warning">Aucune table User n’est créée dans <code>repitsante_medical</code>. À l’intégration, cette session devra être remplacée par le compte Admin du module User dans la base <code>repit_sante</code>.</div>
