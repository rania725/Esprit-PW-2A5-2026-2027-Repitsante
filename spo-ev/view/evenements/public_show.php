<section class="public-page">
<article class="card">
    <h2><?= e($event['sujet']) ?></h2>
    <?php if ($event['affiche']): ?><p><img src="<?= e($event['affiche']) ?>" alt="Affiche de <?= e($event['sujet']) ?>"></p><?php endif; ?>
    <p><strong>Date :</strong> <?= e($event['date']) ?></p>
    <p><strong>Type :</strong> <?= e($event['type']) ?></p>
    <p><strong>Secteur :</strong> <?= e($event['secteur']) ?></p>
    <p><strong>Participation :</strong> <?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></p>
    <p><strong>Payant :</strong> <?= $event['payant'] ? 'Oui' : 'Non' ?><?= $event['payant'] ? ' — ' . e(number_format((float) $event['montant'], 2, ',', ' ')) : '' ?></p>
    <?php if ($event['en_ligne'] && $event['lien']): ?><p><a href="<?= e($event['lien']) ?>" target="_blank" rel="noopener noreferrer">Participer en ligne</a></p><?php endif; ?>
    <?php if ($event['sponsor_nom']): ?>
        <h3>Sponsor</h3>
        <?php if ($event['sponsor_logo']): ?><img src="<?= e($event['sponsor_logo']) ?>" alt="Logo de <?= e($event['sponsor_nom']) ?>"><?php endif; ?>
        <p><?= e($event['sponsor_nom']) ?></p>
    <?php endif; ?>
</article>
<p><a href="?page=public_events">Retour aux événements</a></p>
</section>
