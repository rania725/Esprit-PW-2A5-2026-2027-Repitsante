<?php $title = 'Ordonnances'; $activePage = 'prescriptions'; ?>
<div class="page-heading"><div><span class="eyebrow">GESTION MÉDICALE</span><h1>Ordonnances</h1><p><?= count($prescriptions) ?> ordonnance(s) trouvée(s)</p></div><a class="button button-primary" href="<?= e(url('prescription-create')) ?>">＋ Ajouter une ordonnance</a></div>
<form class="filter-bar card" method="get" action="index.php"><input type="hidden" name="page" value="prescriptions">
    <label class="sr-only" for="prescription-search">Rechercher une ordonnance</label><input id="prescription-search" name="search" value="<?= e($filters['search']) ?>" placeholder="Rechercher médicaments ou conseils...">
    <label class="sr-only" for="prescription-date">Date</label><input type="date" id="prescription-date" name="date" value="<?= e($filters['date']) ?>">
    <button class="button button-secondary" type="submit">Filtrer</button><a class="text-link" href="<?= e(url('prescriptions')) ?>">Effacer</a>
</form>
<div class="card table-card"><div class="table-wrap"><table><thead><tr><th>N°</th><th>Date</th><th>Médicaments</th><th>Fiche médicale</th><th>Patient fictif</th><th>Actions</th></tr></thead><tbody>
<?php if (!$prescriptions): ?><tr><td class="empty-cell" colspan="6">Aucune ordonnance ne correspond à ces critères.</td></tr><?php endif; ?>
<?php foreach ($prescriptions as $prescription): ?><tr><td>#<?= e($prescription['id_ordonnance']) ?></td><td><?= e($prescription['date']) ?></td><td><?= e($prescription['medicaments']) ?></td><td><a class="text-link" href="<?= e(url('record-detail', ['id' => $prescription['id_fiche']])) ?>">#<?= e($prescription['id_fiche']) ?> · <?= e($prescription['type_sanguin']) ?></a></td><td><?= e($prescription['id_user']) ?></td><td class="table-actions">
    <a class="icon-action" title="Consulter" aria-label="Consulter" href="<?= e(url('prescription-detail', ['id' => $prescription['id_ordonnance']])) ?>">◉</a>
    <a class="icon-action" title="Modifier" aria-label="Modifier" href="<?= e(url('prescription-edit', ['id' => $prescription['id_ordonnance']])) ?>">✎</a>
    <a class="icon-action" title="Imprimer" aria-label="Imprimer" href="<?= e(url('prescription-detail', ['id' => $prescription['id_ordonnance'], 'print' => 1])) ?>#imprimer">▣</a>
    <form method="post" action="<?= e(url('prescription-delete')) ?>" data-confirm="Supprimer cette ordonnance ?"><input type="hidden" name="id_ordonnance" value="<?= e($prescription['id_ordonnance']) ?>"><?= csrf_field() ?><button class="icon-action danger-action" type="submit" title="Supprimer" aria-label="Supprimer">⌫</button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></div>
