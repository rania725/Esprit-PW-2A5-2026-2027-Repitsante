<h2>Administration des sponsors</h2>
<p><a class="button" href="?page=sponsor_create">Ajouter un sponsor</a></p>
<?php if (!$sponsors): ?><p>Aucun sponsor enregistré.</p><?php else: ?>
<table>
    <thead><tr><th>Logo</th><th>Nom</th><th>Catégorie</th><th>Type de partenariat</th><th>Statut</th><th>Événements</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($sponsors as $sponsor): ?>
        <tr>
            <td><?php if ($sponsor['logo']): ?><img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"><?php endif; ?></td>
            <td><?= e($sponsor['nom']) ?></td>
            <td><?= e($sponsor['categorie']) ?></td>
            <td><?= e($sponsor['type_partenariat']) ?></td>
            <td><?= $sponsor['est_prospect'] ? 'Prospect à confirmer' : 'Partenaire' ?></td>
            <td><?= (int) $sponsor['nombre_evenements'] ?></td>
            <td><a href="?page=sponsor_show&amp;id=<?= (int) $sponsor['idS'] ?>">Détails</a> |
                <a href="?page=sponsor_edit&amp;id=<?= (int) $sponsor['idS'] ?>">Modifier</a>
                <form method="post" action="?page=sponsor_delete&amp;id=<?= (int) $sponsor['idS'] ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <button type="submit" onclick="return confirm('Supprimer ce sponsor ? Les événements seront conservés.')">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?></tbody>
</table>
<?php endif; ?>
