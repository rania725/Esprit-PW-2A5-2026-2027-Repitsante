<?php /** Views/Creneau/admin_list.php — Attend : $liste (array avec nb_rdv), $service (int) */ ?>
<div class="card">
    <div class="page-head">
        <form method="GET" action="index.php" class="filters" style="margin:0">
            <input type="hidden" name="action" value="admin_creneaux">
            <div>
                <label for="service">Service</label>
                <select id="service" name="service">
                    <option value="0">Tous les services</option>
                    <?php foreach (SERVICES as $id => $label): ?>
                        <option value="<?= $id ?>" <?= $service === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-outline">Filtrer</button>
        </form>
        <a class="btn" href="index.php?action=admin_creneau_new">+ Ajouter un créneau</a>
    </div>

    <?php if (!$liste): ?>
        <div class="empty">Aucun créneau.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Service</th><th>Médecin</th><th>Date</th><th>Heure</th><th>Récurrence</th><th>Disponibilité</th><th>RDV actifs</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $c): ?>
            <tr>
                <td><?= (int) $c['id_horaire'] ?></td>
                <td><?= e(serviceLabel((int) $c['id_service'])) ?></td>
                <td><?= $c['m_nom'] ? e('Dr ' . $c['m_prenom'] . ' ' . $c['m_nom']) : '<span class="muted">—</span>' ?></td>
                <td><?= e(dateFr($c['date'])) ?></td>
                <td><?= e(substr($c['heure'], 0, 5)) ?></td>
                <td><?= e($c['recurrence']) ?></td>
                <td><span class="badge <?= $c['disponibilite'] ? 'b-ok' : 'b-warn' ?>"><?= $c['disponibilite'] ? 'Libre' : 'Indisponible' ?></span></td>
                <td><?= (int) $c['nb_rdv'] ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-outline btn-sm" href="index.php?action=admin_creneau_edit&amp;id=<?= (int) $c['id_horaire'] ?>">Modifier</a>
                        <form method="POST" action="index.php?action=admin_creneau_delete" data-confirm="Supprimer ce créneau ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id_horaire'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
