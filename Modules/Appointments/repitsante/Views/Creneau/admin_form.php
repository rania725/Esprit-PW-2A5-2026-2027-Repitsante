<?php /** Views/Creneau/admin_form.php — Attend : $editing (bool), $id (int), $old (array), $errors (array), $medecins (array) */
$action = $editing ? 'index.php?action=admin_creneau_edit&id=' . (int) $id : 'index.php?action=admin_creneau_new';
$heure = substr((string) $old['heure'], 0, 5);
?>
<div class="card narrow">
    <?php showErrors($errors); ?>
    <form method="POST" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrfField() ?>

        <label for="id_service">Service</label>
        <select id="id_service" name="id_service" required data-label="Le service">
            <option value="">-- Choisir --</option>
            <?php foreach (SERVICES as $sid => $label): ?>
                <option value="<?= $sid ?>" <?= (int) $old['id_service'] === $sid ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="id_medecin">Médecin (facultatif, doit être du même service)</label>
        <select id="id_medecin" name="id_medecin">
            <option value="0">-- Aucun --</option>
            <?php foreach ($medecins as $m): ?>
                <option value="<?= (int) $m['id_medecin'] ?>" <?= (int) $old['id_medecin'] === (int) $m['id_medecin'] ? 'selected' : '' ?>>
                    Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?> — <?= e(serviceLabel((int) $m['id_service'])) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="date">Date</label>
        <input type="date" id="date" name="date" value="<?= e($old['date']) ?>" required data-not-past data-no-sunday data-label="La date">

        <label for="heure">Heure (08:00 – 17:30, pas de 15 min)</label>
        <input type="time" id="heure" name="heure" value="<?= e($heure) ?>" step="900" required
               data-time-min="08:00" data-time-max="17:30" data-step-15 data-label="L'heure">

        <label for="recurrence">Récurrence</label>
        <select id="recurrence" name="recurrence">
            <?php foreach (['aucune', 'hebdomadaire', 'mensuelle'] as $r): ?>
                <option value="<?= $r ?>" <?= $old['recurrence'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
        </select>

        <label class="check">
            <input type="checkbox" name="disponibilite" value="1" <?= $old['disponibilite'] === '1' ? 'checked' : '' ?>>
            Créneau disponible à la réservation
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Enregistrer' : 'Ajouter' ?></button>
            <a class="btn btn-outline" href="index.php?action=admin_creneaux">Retour</a>
        </div>
    </form>
</div>
