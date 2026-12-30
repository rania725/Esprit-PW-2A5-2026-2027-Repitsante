<?php
$title = 'Détails de ma fiche médicale';
$timelineItems = [[
    'date' => (string) $record['date'],
    'title' => 'Fiche médicale',
    'description' => (string) $record['maladies'],
    'kind' => 'record',
    'id' => null,
]];
foreach ($prescriptions as $item) {
    if ((int) $item['id_fiche'] !== (int) $record['id_fiche']) {
        continue;
    }
    $timelineItems[] = [
        'date' => (string) $item['date'],
        'title' => 'Ordonnance',
        'description' => (string) $item['medicaments'],
        'kind' => 'prescription',
        'id' => (int) $item['id_ordonnance'],
    ];
}
usort($timelineItems, static fn(array $first, array $second): int => strcmp($first['date'], $second['date']));
?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('my-record')) ?>">← Ma fiche médicale</a><span class="eyebrow">FICHE MÉDICALE N°<?= e($record['id_fiche']) ?></span><h1>Détails de ma fiche médicale</h1></div><div class="hero-actions"><a class="button button-secondary" title="Télécharger la fiche médicale en PDF" href="<?= e(url('download-my-record', ['id' => $record['id_fiche']])) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M5 17v3h14v-3"/></svg>Télécharger la fiche médicale en PDF</a></div></div>
<div class="detail-grid">
    <section class="card detail-card"><h2>Informations médicales</h2>
        <dl class="detail-list">
            <div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></dd></div>
            <div><dt>Maladies / antécédents</dt><dd><?= nl2br(e($record['maladies'])) ?></dd></div>
            <div><dt>Description</dt><dd><?= nl2br(e($record['description'])) ?></dd></div>
            <div><dt>Date de la fiche</dt><dd><?= e($record['date']) ?></dd></div>
        </dl>
    </section>
    <section class="card detail-card"><h2>Chronologie médicale</h2>
        <?php if (!$prescriptions): ?><p class="small-muted">Aucune ordonnance n’est disponible.</p><?php endif; ?>
            <div class="medical-timeline" aria-label="Chronologie de la fiche et des ordonnances">
            <?php foreach ($timelineItems as $item): ?>
                <article class="timeline-entry">
                    <span class="timeline-marker" aria-hidden="true"><svg viewBox="0 0 24 24"><?php if ($item['kind'] === 'record'): ?><path d="M7 3h8l4 4v14H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M15 3v5h5M8 13h8M8 17h8"/><?php else: ?><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/><?php endif; ?></svg></span>
                    <div class="timeline-content"><div class="timeline-meta"><time datetime="<?= e($item['date']) ?>"><?= e($item['date']) ?></time><span class="timeline-badge"><?= $item['kind'] === 'record' ? 'Fiche médicale' : 'Ordonnance' ?></span></div><h3><?= e($item['title']) ?></h3><p><?= e($item['description']) ?></p>
                        <?php if ($item['id'] !== null): ?><a class="timeline-link" title="Consulter l’ordonnance" href="<?= e(url('my-prescription-detail', ['id' => $item['id']])) ?>">Détails de l’ordonnance <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
    </section>
</div>
