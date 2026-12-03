<?php $title = 'Ma fiche médicale'; ?>
<div class="page-heading"><div><span class="eyebrow">MON ESPACE</span><h1>Ma fiche médicale</h1><p>Informations privées liées à votre compte de démonstration.</p></div></div>
<?php if (!$record): ?>
    <div class="empty-state card"><div class="card-icon">♡</div><h2>Aucune fiche associée</h2><p>Aucune fiche médicale fictive n’est associée à ce compte pour le moment.</p></div>
<?php else: ?>
    <article class="record-summary card">
        <div class="summary-blood"><span>Groupe sanguin</span><strong><?= e($record['type_sanguin']) ?></strong></div>
        <div class="summary-main"><span class="eyebrow">FICHE N°<?= e($record['id_fiche']) ?></span><h2><?= e($record['maladies']) ?></h2><p>Dernière mise à jour : <?= e($record['date']) ?></p></div>
        <a class="button button-primary" href="<?= e(url('my-record-detail')) ?>">Consulter les détails</a>
    </article>
    <div class="privacy-strip">Consultation uniquement — les prescriptions ne peuvent pas être modifiées depuis l’espace patient.</div>
<?php endif; ?>
