<?php
/** Views/RendezVous/front_form.php — Attend : $mode ('new'|'edit'), $creneau (CreneauModel), $old (array), $errors (array), $rdv (array|null) */
$action = $mode === 'edit'
    ? 'index.php?action=rdv_edit&id=' . (int) $rdv['id_rendez_vous']
    : 'index.php?action=rdv_new';
?>
<div class="card narrow">
    <h1><?= $mode === 'edit' ? 'Modifier mon rendez-vous' : 'Prendre rendez-vous' ?></h1>
    <p class="muted">
        <?= e(serviceLabel($creneau->getIdService())) ?> ·
        <?= e(dateFr($creneau->getDate())) ?> à <?= e($creneau->getHeure()) ?>
    </p>
    <?php showErrors($errors); ?>
    <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" data-validate novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id_horaire" value="<?= (int) $old['id_horaire'] ?>">

        <label for="motif">Motif du rendez-vous</label>
        <textarea id="motif" name="motif" rows="3" required minlength="5" maxlength="255"
                  data-label="Le motif"><?= e($old['motif']) ?></textarea>

        <label for="piece_jointe">Pièce jointe (ordonnance, résultat…) — PDF, JPG ou PNG, 2 Mo max</label>
        <input type="file" id="piece_jointe" name="piece_jointe" accept=".pdf,.jpg,.jpeg,.png"
               data-max-size="2097152" data-types="application/pdf,image/jpeg,image/png">
        <?php if ($mode === 'edit' && $rdv['piece_jointe']): ?>
            <p class="muted">Fichier actuel : <a href="<?= e(url('rdv_attachment', ['file' => $rdv['piece_jointe']])) ?>" target="_blank" rel="noopener">voir</a>
            (un nouveau fichier le remplacera)</p>
            <label class="check"><input type="checkbox" name="remove_file" value="1"> Supprimer la pièce jointe actuelle</label>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $mode === 'edit' ? 'Enregistrer' : 'Confirmer le rendez-vous' ?></button>
            <a class="btn btn-outline" href="index.php?action=<?= $mode === 'edit' ? 'mes_rdv' : 'accueil' ?>">Retour</a>
        </div>
    </form>
</div>
