<?php /** Views/Medecin/admin_form.php — Attend : $editing (bool), $id (int), $old (array), $errors (array) */
$action = $editing ? 'index.php?action=admin_medecin_edit&id=' . (int) $id : 'index.php?action=admin_medecin_new';
?>
<div class="card narrow">
    <?php showErrors($errors); ?>
    <form method="POST" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrfField() ?>

        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" value="<?= e($old['nom']) ?>" required minlength="2" maxlength="50" data-letters data-label="Le nom">

        <label for="prenom">Prénom</label>
        <input type="text" id="prenom" name="prenom" value="<?= e($old['prenom']) ?>" required minlength="2" maxlength="50" data-letters data-label="Le prénom">

        <label for="specialite">Spécialité</label>
        <input type="text" id="specialite" name="specialite" value="<?= e($old['specialite']) ?>" required minlength="3" maxlength="60" data-label="La spécialité">

        <label for="id_service">Service</label>
        <select id="id_service" name="id_service" required data-label="Le service">
            <option value="">-- Choisir --</option>
            <?php foreach (SERVICES as $sid => $label): ?>
                <option value="<?= $sid ?>" <?= (int) $old['id_service'] === $sid ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="telephone">Téléphone (facultatif, 8 chiffres)</label>
        <input type="text" id="telephone" name="telephone" value="<?= e($old['telephone']) ?>" data-phone data-label="Le téléphone">

        <label for="email">Email (facultatif)</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" data-label="L'email">

        <label class="check">
            <input type="checkbox" name="actif" value="1" <?= $old['actif'] === '1' ? 'checked' : '' ?>>
            Médecin actif (peut recevoir des créneaux)
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Enregistrer' : 'Ajouter' ?></button>
            <a class="btn btn-outline" href="index.php?action=admin_medecins">Retour</a>
        </div>
    </form>
</div>
