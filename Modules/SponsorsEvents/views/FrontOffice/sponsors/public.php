<section class="public-page">
<h2>Nos sponsors</h2>
<?php if (!$sponsors): ?><p>Aucun sponsor à afficher.</p><?php endif; ?>
<div class="event-card-grid sponsor-card-grid">
<?php foreach ($sponsors as $sponsor): ?>
    <article class="event-card sponsor-card">
        <?php if ($sponsor['logo']): ?><img class="sponsor-logo" src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"><?php else: ?><div class="event-card-placeholder">PARTENAIRE</div><?php endif; ?>
        <div class="event-card-content sponsor-card-content">
            <h3><?= e($sponsor['nom']) ?></h3>
            <p><strong><?= e($sponsor['categorie']) ?></strong> · <?= e($sponsor['type_partenariat']) ?></p>
            <p><?= e($sponsor['description']) ?></p>
            <?php if ($sponsor['est_prospect']): ?><p class="prospect-note">Prospect — partenariat à confirmer</p><?php endif; ?>
            <p><a href="<?= e($sponsor['site_web']) ?>" target="_blank" rel="noopener noreferrer">Site officiel</a></p>
        </div>
    </article>
<?php endforeach; ?>
</div>
</section>
