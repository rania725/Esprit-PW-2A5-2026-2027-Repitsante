<?php /** Views/RendezVous/admin_list.php — Attend : $liste (jointure rendez_vous/creneau/users), $filters (array) */ ?>
<div class="card">
    <div class="page-head">
        <form method="GET" action="index.php" class="filters" style="margin:0;flex:1">
            <input type="hidden" name="action" value="admin_rdv">
            <div>
                <label for="q">Recherche (patient, email, motif)</label>
                <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>">
            </div>
            <div>
                <label for="service">Service</label>
                <select id="service" name="service">
                    <option value="0">Tous</option>
                    <?php foreach (SERVICES as $id => $label): ?>
                        <option value="<?= $id ?>" <?= (int) $filters['service'] === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous</option>
                    <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="annule" <?= $filters['statut'] === 'annule' ? 'selected' : '' ?>>Annulé</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline">Filtrer</button>
        </form>
        <a class="btn" href="index.php?action=admin_rdv_new">+ Ajouter un rendez-vous</a>
    </div>

    <?php if (!$liste): ?>
        <div class="empty">Aucun rendez-vous trouvé.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Patient</th><th>Service</th><th>Médecin</th><th>Date</th><th>Heure</th><th>Motif</th><th>PJ</th><th>Statut</th><th class="th-actions">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $r): ?>
            <tr>
                <td><?= (int) $r['id_rendez_vous'] ?></td>
                <td><?= e($r['username']) ?><div class="muted"><?= e($r['email']) ?></div></td>
                <td><?= e(serviceLabel((int) $r['id_service'])) ?></td>
                <td><?= $r['m_nom'] ? e('Dr ' . $r['m_prenom'] . ' ' . $r['m_nom']) : '—' ?></td>
                <td><?= e(dateFr($r['date'])) ?></td>
                <td><?= e(substr($r['heure'], 0, 5)) ?></td>
                <td><?= e($r['motif']) ?></td>
                <td><?php if ($r['piece_jointe']): ?><a href="<?= e(url('rdv_attachment', ['file' => $r['piece_jointe']])) ?>" target="_blank" rel="noopener">Voir</a><?php else: ?>—<?php endif; ?></td>
                <td><span class="badge <?= $r['statut'] === 'actif' ? 'b-ok' : 'b-ko' ?>"><?= e($r['statut']) ?></span></td>
                <td class="td-actions">
                    <div class="actions">
                        <a class="btn btn-edit-soft btn-sm" href="index.php?action=admin_rdv_edit&amp;id=<?= (int) $r['id_rendez_vous'] ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg><span>Modifier</span></a>
                        <form method="POST" action="index.php?action=admin_rdv_delete" data-confirm="Supprimer définitivement ce rendez-vous ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id_rendez_vous'] ?>">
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
