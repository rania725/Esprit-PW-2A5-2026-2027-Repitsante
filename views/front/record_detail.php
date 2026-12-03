<?php $title = 'Détails de ma fiche médicale'; ?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('my-record')) ?>">← Ma fiche médicale</a><span class="eyebrow">FICHE MÉDICALE N°<?= e($record['id_fiche']) ?></span><h1>Détails de ma fiche médicale</h1></div></div>
<div class="detail-grid">
    <section class="card detail-card"><h2>Informations médicales</h2>
        <dl class="detail-list">
            <div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></dd></div>
            <div><dt>Maladies / antécédents</dt><dd><?= nl2br(e($record['maladies'])) ?></dd></div>
            <div><dt>Description</dt><dd><?= nl2br(e($record['description'])) ?></dd></div>
            <div><dt>Date de la fiche</dt><dd><?= e($record['date']) ?></dd></div>
        </dl>
    </section>
    <section class="card detail-card"><h2>Ordonnances associées</h2>
        <?php if (!$prescriptions): ?><p class="small-muted">Aucune ordonnance n’est disponible.</p><?php else: ?>
            <ul class="simple-list">
            <?php foreach ($prescriptions as $item): if ((int) $item['id_fiche'] !== (int) $record['id_fiche']) continue; ?>
                <li><div><strong>Ordonnance du <?= e($item['date']) ?></strong><span><?= e($item['medicaments']) ?></span></div><a href="<?= e(url('my-prescription-detail', ['id' => $item['id_ordonnance']])) ?>">Détails →</a></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
