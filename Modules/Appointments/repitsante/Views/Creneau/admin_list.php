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
        <thead><tr><th>#</th><th>Service</th><th>Médecin</th><th>Date</th><th>Heure</th><th>Récurrence</th><th>Disponibilité</th><th>RDV actifs</th><th class="th-actions">Actions</th></tr></thead>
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
                <td class="td-actions">
                    <div class="actions">
                        <a class="btn btn-edit-soft btn-sm" href="index.php?action=admin_creneau_edit&amp;id=<?= (int) $c['id_horaire'] ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg><span>Modifier</span></a>
                        <form method="POST" action="index.php?action=admin_creneau_delete" data-confirm="Supprimer ce créneau ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id_horaire'] ?>">
                            <button type="submit" class="btn btn-danger-soft btn-sm"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg><span>Supprimer</span></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
