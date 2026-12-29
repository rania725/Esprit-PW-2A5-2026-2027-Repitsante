<section class="public-page">
<h2>Événements disponibles</h2>
<form method="get" action="index.php" class="event-filter">
    <input type="hidden" name="page" value="public_events">
    <div class="event-filter-field">
        <label for="recherche">Recherche</label>
        <input id="recherche" type="search" name="recherche" value="<?= e($selectedSearch) ?>" placeholder="Nom ou description">
    </div>
    <div class="event-filter-field">
        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category) ?>" <?= $selectedCategory === $category ? 'selected' : '' ?>><?= e($category) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="event-filter-field">
        <label for="date">Date précise</label>
        <input id="date" type="date" name="date" value="<?= e($selectedDate) ?>">
    </div>
    <button type="submit">Filtrer</button>
    <a class="event-filter-reset" href="?page=public_events">Réinitialiser</a>
</form>
<?php if (!$events): ?><p>Aucun événement à venir n’est disponible pour le moment.</p><?php endif; ?>
<div class="event-card-grid">
<?php foreach ($events as $event): ?>
    <article class="event-card">
        <?php if ($event['affiche']): ?><img src="<?= e(spResolveAsset((string) $event['affiche'])) ?>" alt="Affiche de <?= e($event['sujet']) ?>"><?php else: ?><div class="event-card-placeholder">SPORT</div><?php endif; ?>
        <div class="event-card-content">
            <span class="event-status"><?= e(str_replace(array('a_venir', 'en_cours', 'termine'), array('À venir', 'En cours', 'Terminé'), $event['statut'])) ?></span>
            <h3><?= e($event['sujet']) ?></h3>
            <p><?= e($event['description']) ?></p>
            <ul>
                <li><strong><?= e($event['date']) ?> · <?= e(substr((string) $event['heure'], 0, 5)) ?></strong></li>
                <li><?= e($event['lieu']) ?></li>
                <li><?= e($event['type']) ?> · <?= (int) $event['participants_max'] ?> places</li>
            </ul>
            <?php if ($event['sponsor_nom']): ?><p class="event-sponsor">Sponsor prospect : <?= e($event['sponsor_nom']) ?></p><?php endif; ?>
            <a class="button" href="?page=public_event_show&amp;id=<?= (int) $event['idE'] ?>">Voir les détails</a>
        </div>
    </article>
<?php endforeach; ?>
</div>
</section>