<?php /** Views/Medecin/admin_list.php — Attend : $liste, $q, $service, $tri, $ordre */
/** Lien d'en-tête triable : clique = tri croissant, reclique = décroissant. */
$sortLink = function (string $col, string $label) use ($q, $service, $tri, $ordre): string {
    $next = ($tri === $col && $ordre === 'asc') ? 'desc' : 'asc';
    $arrow = $tri === $col ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '';
    $url = 'index.php?' . http_build_query(['action' => 'admin_medecins', 'q' => $q, 'service' => $service, 'tri' => $col, 'ordre' => $next]);
    return '<a href="' . e($url) . '">' . e($label) . $arrow . '</a>';
};
?>
<div class="card">
    <div class="page-head">
        <form method="GET" action="index.php" class="filters" style="margin:0">
            <input type="hidden" name="action" value="admin_medecins">
            <input type="hidden" name="tri" value="<?= e($tri) ?>">
            <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
            <div>
                <label for="q">Recherche</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, prénom, spécialité">
            </div>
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
        <a class="btn" href="index.php?action=admin_medecin_new">+ Ajouter un médecin</a>
    </div>

    <?php if (!$liste): ?>
        <div class="empty">Aucun médecin.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>#</th><th><?= $sortLink('nom', 'Médecin') ?></th><th><?= $sortLink('specialite', 'Spécialité') ?></th>
            <th><?= $sortLink('service', 'Service') ?></th><th>Contact</th><th>Statut</th>
            <th><?= $sortLink('creneaux', 'Créneaux') ?></th><th class="th-actions">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($liste as $m): ?>
            <tr>
                <td><?= (int) $m['id_medecin'] ?></td>
                <td>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></td>
                <td><?= e($m['specialite']) ?></td>
                <td><?= e(serviceLabel((int) $m['id_service'])) ?></td>
                <td><?= e($m['telephone'] ?? '') ?><br><span class="muted"><?= e($m['email'] ?? '') ?></span></td>
                <td><span class="badge <?= $m['actif'] ? 'b-ok' : 'b-warn' ?>"><?= $m['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                <td><?= (int) $m['nb_creneaux'] ?></td>
                <td class="td-actions">
                    <div class="actions">
                        <a class="btn btn-edit-soft btn-sm" href="index.php?action=admin_medecin_edit&amp;id=<?= (int) $m['id_medecin'] ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg><span>Modifier</span></a>
                        <form method="POST" action="index.php?action=admin_medecin_delete" data-confirm="Supprimer ce médecin ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id_medecin'] ?>">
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
