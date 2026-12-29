<h2><?= e($event['sujet']) ?></h2>
<?php if ($event['affiche']): ?><p><img src="<?= e(spResolveAsset((string) $event['affiche'])) ?>" alt="Affiche de <?= e($event['sujet']) ?>"></p><?php endif; ?>
<p><strong>Description :</strong> <?= e($event['description']) ?></p>
<p><strong>Date :</strong> <?= e($event['date']) ?></p>
<p><strong>Heure :</strong> <?= e(substr((string) $event['heure'], 0, 5)) ?></p>
<p><strong>Lieu :</strong> <?= e($event['lieu']) ?></p>
<p><strong>Catégorie / secteur :</strong> <?= e($event['type']) ?> / <?= e($event['secteur']) ?></p>
<p><strong>Participants maximum :</strong> <?= (int) $event['participants_max'] ?></p>
<p><strong>Statut :</strong> <?= e(str_replace(array('a_venir', 'en_cours', 'termine'), array('À venir', 'En cours', 'Terminé'), $event['statut'])) ?></p>
<p><strong>Participation :</strong> <?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></p>
<p><strong>Payant :</strong> <?= $event['payant'] ? 'Oui' : 'Non' ?> — <?= e(number_format((float) $event['montant'], 2, ',', ' ')) ?></p>
<?php if ($event['en_ligne'] && $event['lien']): ?><p><a href="<?= e($event['lien']) ?>" target="_blank" rel="noopener noreferrer">Lien de participation</a></p><?php endif; ?>
<h3>Sponsors associés</h3>
<?php if ($sponsors): ?>
    <ul><?php foreach ($sponsors as $sponsor): ?>
        <li><a href="?page=sponsor_show&amp;id=<?= (int) $sponsor['idS'] ?>"><?= e($sponsor['nom']) ?></a></li>
    <?php endforeach; ?></ul>
    <form method="post" action="?page=event_unlink_sponsor&amp;id=<?= (int) $event['idE'] ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <button type="submit">Retirer toutes les associations</button>
    </form>
<?php else: ?><p>Aucun sponsor associé.</p><?php endif; ?>
<p><a href="?page=event_edit&amp;id=<?= (int) $event['idE'] ?>">Modifier</a> | <a href="?page=events">Retour</a></p>