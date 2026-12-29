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
            <th><?= $sortLink('creneaux', 'Créneaux') ?></th><th>Actions</th>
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
                <td>
                    <div class="actions">
                        <a class="btn btn-outline btn-sm" href="index.php?action=admin_medecin_edit&amp;id=<?= (int) $m['id_medecin'] ?>">Modifier</a>
                        <form method="POST" action="index.php?action=admin_medecin_delete" data-confirm="Supprimer ce médecin ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id_medecin'] ?>">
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
