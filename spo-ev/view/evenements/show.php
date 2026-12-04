<h2><?= e($event['sujet']) ?></h2>
<p><strong>Date :</strong> <?= e($event['date']) ?></p>
<p><strong>Type / secteur :</strong> <?= e($event['type']) ?> / <?= e($event['secteur']) ?></p>
<p><strong>Participation :</strong> <?= $event['en_ligne'] ? 'En ligne' : 'Présentiel' ?></p>
<p><strong>Payant :</strong> <?= $event['payant'] ? 'Oui' : 'Non' ?> — <?= e(number_format((float) $event['montant'], 2, ',', ' ')) ?></p>
<?php if ($event['en_ligne'] && $event['lien']): ?><p><a href="<?= e($event['lien']) ?>" target="_blank" rel="noopener noreferrer">Lien de participation</a></p><?php endif; ?>
<?php if ($event['affiche']): ?><p><img src="<?= e($event['affiche']) ?>" alt="Affiche de <?= e($event['sujet']) ?>"></p><?php endif; ?>
<h3>Sponsor associé</h3>
<?php if ($event['sponsor_nom']): ?>
    <p><a href="?page=sponsor_show&amp;id=<?= (int) $event['idS'] ?>"><?= e($event['sponsor_nom']) ?></a></p>
    <form method="post" action="?page=event_unlink_sponsor&amp;id=<?= (int) $event['idE'] ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <button type="submit">Retirer l’association</button>
    </form>
<?php else: ?><p>Aucun sponsor associé.</p><?php endif; ?>
<p><a href="?page=event_edit&amp;id=<?= (int) $event['idE'] ?>">Modifier</a> | <a href="?page=events">Retour</a></p>