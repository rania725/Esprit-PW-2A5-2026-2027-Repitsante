<?php $title = 'Détails de l’ordonnance'; ?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('my-prescriptions')) ?>">← Mes ordonnances</a><span class="eyebrow">ORDONNANCE N°<?= e($prescription['id_ordonnance']) ?></span><h1>Détails de l’ordonnance</h1></div><a class="button button-primary" title="Télécharger l’ordonnance en PDF" href="<?= e(url('download-prescription', ['id' => $prescription['id_ordonnance']])) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M5 17v3h14v-3"/></svg>Télécharger l’ordonnance en PDF</a></div>
<div class="detail-grid"><section class="card detail-card"><h2>Prescription</h2><dl class="detail-list">
    <div><dt>Date</dt><dd><?= e($prescription['date']) ?></dd></div>
    <div><dt>Médicaments prescrits</dt><dd><?= nl2br(e($prescription['medicaments'])) ?></dd></div>
    <div><dt>Conseils</dt><dd><?= nl2br(e($prescription['conseils'])) ?></dd></div>
</dl><p class="disclaimer">Ce document ne constitue pas un avis médical.</p></section>
<section class="card detail-card"><h2>Fiche médicale associée</h2><dl class="detail-list">
    <div><dt>Numéro de fiche</dt><dd>#<?= e($prescription['id_fiche']) ?></dd></div><div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($prescription['type_sanguin']) ?></span></dd></div>
    <div><dt>Antécédents</dt><dd><?= e($prescription['maladies']) ?></dd></div>
</dl><a class="text-link" href="<?= e(url('my-record-detail')) ?>">Voir ma fiche médicale →</a></section></div>
