<h2><?= e($sponsor['nom']) ?></h2>
<?php if ($sponsor['logo']): ?><p><img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"></p><?php endif; ?>
<p><strong>Description :</strong> <?= e($sponsor['description']) ?></p>
<p><strong>Catégorie :</strong> <?= e($sponsor['categorie']) ?></p>
<p><strong>Type de partenariat :</strong> <?= e($sponsor['type_partenariat']) ?></p>
<p><strong>Statut :</strong> <?= $sponsor['est_prospect'] ? 'Prospect — partenariat à confirmer' : 'Partenaire' ?></p>
<p><strong>Partenariat :</strong> <?= e($sponsor['date_debut']) ?> – <?= e($sponsor['date_fin']) ?></p>
<p><strong>Site web :</strong> <a href="<?= e($sponsor['site_web']) ?>" target="_blank" rel="noopener noreferrer"><?= e($sponsor['site_web']) ?></a></p>
<h3>Événements sponsorisés (<?= count($events) ?>)</h3>
<?php if (!$events): ?><p>Aucun événement associé.</p><?php else: ?>
<ul><?php foreach ($events as $event): ?><li><?= e($event['date']) ?> — <a href="?page=event_show&amp;id=<?= (int) $event['idE'] ?>"><?= e($event['sujet']) ?></a></li><?php endforeach; ?></ul>
<?php endif; ?>
<p><a href="?page=sponsor_edit&amp;id=<?= (int) $sponsor['idS'] ?>">Modifier</a> | <a href="?page=sponsors">Retour</a></p>
