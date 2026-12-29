<?php
/** Views/RendezVous/admin_form.php — Attend : $mode, $old, $errors, $rdv (array|null), $patients (array), $libres (array) */
$action = $mode === 'edit'
    ? 'index.php?action=admin_rdv_edit&id=' . (int) $rdv['id_rendez_vous']
    : 'index.php?action=admin_rdv_new';
?>
<div class="card narrow">
    <?php showErrors($errors); ?>
    <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" data-validate novalidate>
        <?= csrfField() ?>

        <?php if ($mode === 'new'): ?>
            <label for="id_patient">Patient</label>
            <select id="id_patient" name="id_patient" required data-label="Le patient">
                <option value="">-- Choisir --</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $old['id_patient'] === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['username']) ?> (<?= e($p['email']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="id_horaire">Créneau disponible</label>
            <select id="id_horaire" name="id_horaire" required data-label="Le créneau">
                <option value="">-- Choisir --</option>
                <?php foreach ($libres as $c): ?>
                    <option value="<?= (int) $c['id_horaire'] ?>" <?= (int) $old['id_horaire'] === (int) $c['id_horaire'] ? 'selected' : '' ?>>
                        <?= e(serviceLabel((int) $c['id_service'])) ?><?= $c['m_nom'] ? ' (Dr ' . e($c['m_nom']) . ')' : '' ?> — <?= e(dateFr($c['date'])) ?> à <?= e(substr($c['heure'], 0, 5)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <table>
                <tr><th>Patient</th><td><?= e($rdv['username']) ?> (<?= e($rdv['email']) ?>)</td></tr>
                <tr><th>Service</th><td><?= e(serviceLabel((int) $rdv['id_service'])) ?></td></tr>
                <tr><th>Date et heure</th><td><?= e(dateFr($rdv['date'])) ?> à <?= e(substr($rdv['heure'], 0, 5)) ?></td></tr>
            </table>
            <p class="muted">Pour changer de créneau, annulez ce rendez-vous puis créez-en un nouveau.</p>

            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="actif" <?= $old['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="annule" <?= $old['statut'] === 'annule' ? 'selected' : '' ?>>Annulé (libère le créneau)</option>
            </select>
        <?php endif; ?>

        <label for="motif">Motif</label>
        <textarea id="motif" name="motif" rows="3" required minlength="5" maxlength="255" data-label="Le motif"><?= e($old['motif']) ?></textarea>

        <label for="piece_jointe">Pièce jointe — PDF, JPG ou PNG, 2 Mo max</label>
        <input type="file" id="piece_jointe" name="piece_jointe" accept=".pdf,.jpg,.jpeg,.png"
               data-max-size="2097152" data-types="application/pdf,image/jpeg,image/png">
        <?php if ($mode === 'edit' && $rdv['piece_jointe']): ?>
            <p class="muted">Fichier actuel : <a href="<?= e(url('rdv_attachment', ['file' => $rdv['piece_jointe']])) ?>" target="_blank" rel="noopener">voir</a></p>
            <label class="check"><input type="checkbox" name="remove_file" value="1"> Supprimer la pièce jointe actuelle</label>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $mode === 'edit' ? 'Enregistrer' : 'Créer' ?></button>
            <a class="btn btn-outline" href="index.php?action=admin_rdv">Retour</a>
        </div>
    </form>
</div>
