<h2>Administration des événements</h2>
<p><a class="button" href="?page=event_create">Ajouter un événement</a></p>
<?php if (!$events): ?>
    <p>Aucun événement enregistré.</p>
<?php else: ?>
<table>
    <thead><tr><th>Date</th><th>Événement</th><th>Catégorie</th><th>Lieu</th><th>Statut</th><th>Sponsor</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($events as $event): ?>
        <tr>
            <td><?= e($event['date']) ?></td>
            <td><?= e($event['sujet']) ?></td>
            <td><?= e($event['type']) ?></td>
            <td><?= e($event['lieu']) ?></td>
            <td><?= e(str_replace(array('a_venir', 'en_cours', 'termine'), array('À venir', 'En cours', 'Terminé'), $event['statut'])) ?></td>
            <td><?= e($event['sponsor_nom'] ?? 'Aucun') ?></td>
            <td>
                <a href="?page=event_show&amp;id=<?= (int) $event['idE'] ?>">Détails</a> |
                <a href="?page=event_edit&amp;id=<?= (int) $event['idE'] ?>">Modifier</a>
                <form method="post" action="?page=event_delete&amp;id=<?= (int) $event['idE'] ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <button type="submit" onclick="return confirm('Supprimer cet événement ?')">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>