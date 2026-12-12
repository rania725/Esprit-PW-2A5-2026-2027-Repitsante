<?php /** views/back/dashboard.php — Attend : $stats (array), $recents (array) */ ?>
<div class="stats">
    <div class="stat"><div class="label">Créneaux</div><div class="value"><?= (int) $stats['total_creneaux'] ?></div></div>
    <div class="stat"><div class="label">Créneaux libres (à venir)</div><div class="value teal"><?= (int) $stats['libres'] ?></div></div>
    <div class="stat"><div class="label">Rendez-vous actifs</div><div class="value pink"><?= (int) $stats['rdv_actifs'] ?></div></div>
    <div class="stat"><div class="label">Rendez-vous annulés</div><div class="value"><?= (int) $stats['rdv_annules'] ?></div></div>
</div>

<div class="card">
    <div class="page-head">
        <h2 style="margin:0">Derniers rendez-vous</h2>
        <a class="btn btn-sm" href="index.php?action=admin_rdv">Tout voir</a>
    </div>
    <?php if (!$recents): ?>
        <div class="empty">Aucun rendez-vous.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Patient</th><th>Service</th><th>Date</th><th>Heure</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($recents as $r): ?>
            <tr>
                <td><?= e($r['username']) ?></td>
                <td><?= e(serviceLabel((int) $r['id_service'])) ?></td>
                <td><?= e(dateFr($r['date'])) ?></td>
                <td><?= e(substr($r['heure'], 0, 5)) ?></td>
                <td><span class="badge <?= $r['statut'] === 'actif' ? 'b-ok' : 'b-ko' ?>"><?= e($r['statut']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
