<?php /** Views/Home/accueil.php — Attend : $libres (array), $prochains (array) */ ?>
<section class="hero">
    <h1>Vos soins, mieux organisés.</h1>
    <p>Choisissez un créneau disponible dans les hôpitaux de Tunis et réduisez vos déplacements.</p>
</section>

<?php if ($prochains): ?>
<div class="card">
    <h2>Mes prochains rendez-vous</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Service</th><th>Date</th><th>Heure</th></tr></thead>
        <tbody>
        <?php foreach ($prochains as $r): ?>
            <tr>
                <td><?= e(serviceLabel((int) $r['id_service'])) ?></td>
                <td><?= e(dateFr($r['date'])) ?></td>
                <td><?= e(substr($r['heure'], 0, 5)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>

<div class="card">
    <h2>Créneaux disponibles</h2>
    <?php if (!$libres): ?>
        <div class="empty">Aucun créneau disponible pour le moment.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Service</th><th>Médecin</th><th>Date</th><th>Heure</th><th>Récurrence</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($libres as $c): ?>
            <tr>
                <td><?= e(serviceLabel((int) $c['id_service'])) ?></td>
                <td><?= $c['m_nom'] ? e('Dr ' . $c['m_prenom'] . ' ' . $c['m_nom']) : '<span class="muted">—</span>' ?></td>
                <td><?= e(dateFr($c['date'])) ?></td>
                <td><?= e(substr($c['heure'], 0, 5)) ?></td>
                <td><span class="badge b-info"><?= e($c['recurrence']) ?></span></td>
                <td><a class="btn btn-sm" href="index.php?action=rdv_new&amp;creneau=<?= (int) $c['id_horaire'] ?>">Réserver</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
