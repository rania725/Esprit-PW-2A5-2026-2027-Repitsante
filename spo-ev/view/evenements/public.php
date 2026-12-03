<section class="public-page">
<h2>Événements disponibles</h2>
<?php if (!$events): ?><p>Aucun événement à venir n’est disponible pour le moment.</p><?php endif; ?>
<?php foreach ($events as $event): ?>
    <article class="card">
        <h3><?= e($event['sujet']) ?></h3>
        <p><?= e($event['date']) ?> · <?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></p>
        <?php if ($event['affiche']): ?><img src="<?= e($event['affiche']) ?>" alt="Affiche de <?= e($event['sujet']) ?>"><?php endif; ?>
        <?php if ($event['sponsor_nom']): ?><p>Sponsor : <?= e($event['sponsor_nom']) ?><?php if ($event['sponsor_logo']): ?> <img src="<?= e($event['sponsor_logo']) ?>" alt="Logo de <?= e($event['sponsor_nom']) ?>"><?php endif; ?></p><?php endif; ?>
        <p><a href="?page=public_event_show&amp;id=<?= (int) $event['idE'] ?>">Voir les détails</a></p>
    </article>
<?php endforeach; ?>
</section>