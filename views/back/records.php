<?php $title = 'Fiches médicales'; $activePage = 'records'; ?>
<div class="page-heading"><div><span class="eyebrow">GESTION MÉDICALE</span><h1>Fiches médicales</h1><p><?= count($records) ?> fiche(s) trouvée(s)</p></div><a class="button button-primary" href="<?= e(url('record-create')) ?>">＋ Ajouter une fiche</a></div>
<form class="filter-bar card" method="get" action="index.php">
    <input type="hidden" name="page" value="records">
    <label class="sr-only" for="record-search">Rechercher une fiche</label><input id="record-search" name="search" value="<?= e($filters['search']) ?>" placeholder="Rechercher maladies, description...">
    <label class="sr-only" for="blood-filter">Groupe sanguin</label><select id="blood-filter" name="type_sanguin"><option value="">Tous les groupes</option><?php foreach (allowed_blood_types() as $blood): ?><option value="<?= e($blood) ?>" <?= $filters['type_sanguin'] === $blood ? 'selected' : '' ?>><?= e($blood) ?></option><?php endforeach; ?></select>
    <label class="sr-only" for="record-date">Date</label><input type="date" id="record-date" name="date" value="<?= e($filters['date']) ?>">
    <button class="button button-secondary" type="submit">Filtrer</button><a class="text-link" href="<?= e(url('records')) ?>">Effacer</a>
</form>
<div class="card table-card"><div class="table-wrap"><table><thead><tr><th>N°</th><th>Utilisateur fictif</th><th>Groupe sanguin</th><th>Maladies / antécédents</th><th>Date</th><th>Ordonnances</th><th>Actions</th></tr></thead><tbody>
<?php if (!$records): ?><tr><td class="empty-cell" colspan="7">Aucune fiche médicale ne correspond à ces critères.</td></tr><?php endif; ?>
<?php foreach ($records as $record): ?><tr><td>#<?= e($record['id_fiche']) ?></td><td><?= e($record['id_user']) ?></td><td><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></td><td><?= e($record['maladies']) ?></td><td><?= e($record['date']) ?></td><td><?= e($record['ordonnance_count']) ?></td><td class="table-actions">
    <a class="icon-action" title="Consulter" aria-label="Consulter" href="<?= e(url('record-detail', ['id' => $record['id_fiche']])) ?>">◉</a>
    <a class="icon-action" title="Modifier" aria-label="Modifier" href="<?= e(url('record-edit', ['id' => $record['id_fiche']])) ?>">✎</a>
    <form method="post" action="<?= e(url('record-delete')) ?>" data-confirm="Supprimer cette fiche et toutes ses ordonnances associées ?"><input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>"><?= csrf_field() ?><button class="icon-action danger-action" type="submit" title="Supprimer" aria-label="Supprimer">⌫</button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></div>
