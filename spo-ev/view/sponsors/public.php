<section class="public-page">
<h2>Nos sponsors</h2>
<?php if (!$sponsors): ?><p>Aucun sponsor à afficher.</p><?php endif; ?>
<?php foreach ($sponsors as $sponsor): ?>
    <article class="card">
        <?php if ($sponsor['logo']): ?><img src="<?= e($sponsor['logo']) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"><?php endif; ?>
        <h3><?= e($sponsor['nom']) ?></h3>
        <p><a href="<?= e($sponsor['site_web']) ?>" target="_blank" rel="noopener noreferrer">Site web</a></p>
    </article>
<?php endforeach; ?>
</section>
