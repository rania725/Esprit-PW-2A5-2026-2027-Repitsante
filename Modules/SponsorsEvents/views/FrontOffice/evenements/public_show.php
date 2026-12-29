<section class="public-page">
<article class="card">
    <h2><?= e($event['sujet']) ?></h2>
    <?php if ($event['affiche']): ?><p><img src="<?= e(spResolveAsset((string) $event['affiche'])) ?>" alt="Affiche de <?= e($event['sujet']) ?>"></p><?php endif; ?>
    <p><strong>Date :</strong> <?= e($event['date']) ?></p>
    <p><strong>Heure :</strong> <?= e(substr((string) $event['heure'], 0, 5)) ?></p>
    <p><strong>Lieu :</strong> <?= e($event['lieu']) ?></p>
    <p><strong>Catégorie :</strong> <?= e($event['type']) ?></p>
    <p><strong>Secteur :</strong> <?= e($event['secteur']) ?></p>
    <p><strong>Description :</strong> <?= e($event['description']) ?></p>
    <p><strong>Participants maximum :</strong> <?= (int) $event['participants_max'] ?></p>
    <p><strong>Statut :</strong> <?= e(str_replace(array('a_venir', 'en_cours', 'termine'), array('À venir', 'En cours', 'Terminé'), $event['statut'])) ?></p>
    <p><strong>Participation :</strong> <?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></p>
    <p><strong>Payant :</strong> <?= $event['payant'] ? 'Oui' : 'Non' ?><?= $event['payant'] ? ' — ' . e(number_format((float) $event['montant'], 2, ',', ' ')) : '' ?></p>
    <?php if ($event['en_ligne'] && $event['lien']): ?><p><a href="<?= e($event['lien']) ?>" target="_blank" rel="noopener noreferrer">Participer en ligne</a></p><?php endif; ?>
    <?php if ($sponsors): ?>
        <h3>Sponsors</h3>
        <?php foreach ($sponsors as $sponsor): ?>
            <?php if ($sponsor['logo']): ?><img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"><?php endif; ?>
            <p><?= e($sponsor['nom']) ?> — prospect, partenariat à confirmer</p>
        <?php endforeach; ?>
    <?php endif; ?>
</article>
<p><a href="?page=public_events">Retour aux événements</a></p>
</section>
