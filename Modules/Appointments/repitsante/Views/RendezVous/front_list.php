<?php /** Views/RendezVous/front_list.php — Attend : $liste (array, résultat de la jointure rendez_vous/creneau) */ ?>
<div class="card">
    <div class="page-head">
        <h1 style="margin:0;font-size:17px">Mes rendez-vous</h1>
        <a class="btn btn-sm" href="index.php?action=accueil">Prendre un rendez-vous</a>
    </div>
    <?php if (!$liste): ?>
        <div class="empty">Vous n'avez aucun rendez-vous pour le moment.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Service</th><th>Médecin</th><th>Date</th><th>Heure</th><th>Motif</th><th>Pièce jointe</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $r): ?>
            <tr>
                <td><?= e(serviceLabel((int) $r['id_service'])) ?></td>
                <td><?= $r['m_nom'] ? e('Dr ' . $r['m_prenom'] . ' ' . $r['m_nom']) : '—' ?></td>
                <td><?= e(dateFr($r['date'])) ?></td>
                <td><?= e(substr($r['heure'], 0, 5)) ?></td>
                <td><?= e($r['motif']) ?></td>
                <td><?php if ($r['piece_jointe']): ?><a href="<?= e(url('rdv_attachment', ['file' => $r['piece_jointe']])) ?>" target="_blank" rel="noopener">Voir</a><?php else: ?>—<?php endif; ?></td>
                <td><span class="badge <?= $r['statut'] === 'actif' ? 'b-ok' : 'b-ko' ?>"><?= $r['statut'] === 'actif' ? 'Confirmé' : 'Annulé' ?></span></td>
                <td>
                    <?php if ($r['statut'] === 'actif'): ?>
                    <div class="actions">
                        <a class="btn btn-outline btn-sm" href="index.php?action=rdv_edit&amp;id=<?= (int) $r['id_rendez_vous'] ?>">Modifier</a>
                        <form method="POST" action="index.php?action=rdv_cancel" data-confirm="Annuler ce rendez-vous ?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id_rendez_vous'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="muted" style="margin-top:12px">Un rendez-vous ne peut pas être annulé moins de 24 h avant l'heure prévue.</p>
    <?php endif; ?>
</div>
