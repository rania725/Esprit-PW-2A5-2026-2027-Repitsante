<?php $title = 'Consulter une fiche'; $activePage = 'records'; ?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('records')) ?>">← Fiches médicales</a><span class="eyebrow">FICHE N°<?= e($record['id_fiche']) ?></span><h1>Détails de la fiche médicale</h1></div><a class="button button-primary" href="<?= e(url('record-edit', ['id' => $record['id_fiche']])) ?>">Modifier</a></div>
<div class="detail-grid"><section class="card detail-card"><h2>Informations de la fiche</h2><dl class="detail-list">
    <div><dt>Utilisateur fictif</dt><dd><?= e($record['id_user']) ?></dd></div><div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></dd></div>
    <div><dt>Maladies / antécédents</dt><dd><?= nl2br(e($record['maladies'])) ?></dd></div><div><dt>Description</dt><dd><?= nl2br(e($record['description'])) ?></dd></div><div><dt>Date</dt><dd><?= e($record['date']) ?></dd></div>
</dl></section><section class="card detail-card"><h2>Ordonnances liées (<?= e($record['ordonnance_count']) ?>)</h2>
    <?php if (!$prescriptions): ?><p class="small-muted">Aucune ordonnance.</p><?php else: ?><ul class="simple-list"><?php foreach ($prescriptions as $item): if ((int) $item['id_fiche'] !== (int) $record['id_fiche']) continue; ?><li><div><strong>Ordonnance #<?= e($item['id_ordonnance']) ?></strong><span><?= e($item['date']) ?> · <?= e($item['medicaments']) ?></span></div><a href="<?= e(url('prescription-detail', ['id' => $item['id_ordonnance']])) ?>">Consulter →</a></li><?php endforeach; ?></ul><?php endif; ?>
    <a class="button button-secondary button-spaced" href="<?= e(url('prescription-create')) ?>">＋ Ajouter une ordonnance</a>
</section></div>
