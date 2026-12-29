<?php
$value = function (string $key, $fallback = '') use ($values, $event) {
    return $values[$key] ?? ($event[$key] ?? $fallback);
};
?>
<h2><?= $event ? 'Modifier l’événement' : 'Ajouter un événement' ?></h2>
<?php if ($errors): ?><div class="error"><strong>Veuillez corriger les erreurs :</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <label for="sujet">Nom de l’événement *</label><input id="sujet" name="sujet" required maxlength="200" value="<?= e($value('sujet')) ?>">
    <label for="description">Description *</label><textarea id="description" name="description" required maxlength="2000" rows="5"><?= e($value('description')) ?></textarea>
    <label for="date">Date *</label><input id="date" type="date" name="date" required value="<?= e($value('date')) ?>">
    <label for="heure">Heure *</label><input id="heure" type="time" name="heure" required value="<?= e($value('heure')) ?>">
    <label for="lieu">Lieu *</label><input id="lieu" name="lieu" required maxlength="200" value="<?= e($value('lieu')) ?>">
    <label for="type">Catégorie *</label><input id="type" name="type" required maxlength="100" value="<?= e($value('type')) ?>">
    <label for="secteur">Secteur *</label><input id="secteur" name="secteur" required maxlength="150" value="<?= e($value('secteur')) ?>">
    <label for="participants_max">Nombre maximum de participants *</label><input id="participants_max" type="number" name="participants_max" required min="1" max="100000" value="<?= e($value('participants_max', 100)) ?>">
    <label for="statut">Statut *</label>
    <select id="statut" name="statut" required>
        <option value="a_venir" <?= (string) $value('statut', 'a_venir') === 'a_venir' ? 'selected' : '' ?>>À venir</option>
        <option value="en_cours" <?= (string) $value('statut', 'a_venir') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
        <option value="termine" <?= (string) $value('statut', 'a_venir') === 'termine' ? 'selected' : '' ?>>Terminé</option>
    </select>
    <label for="payant">Événement payant</label>
    <select id="payant" name="payant"><option value="0" <?= (string) $value('payant', 0) === '0' ? 'selected' : '' ?>>Non</option><option value="1" <?= (string) $value('payant', 0) === '1' ? 'selected' : '' ?>>Oui</option></select>
    <label for="montant">Montant *</label><input id="montant" type="number" name="montant" required min="0" step="0.01" value="<?= e($value('montant', '0')) ?>">
    <label><input type="checkbox" name="en_ligne" value="1" <?= (string) $value('en_ligne', 0) === '1' ? 'checked' : '' ?>> Événement en ligne</label>
    <label for="lien">Lien de participation (obligatoire en ligne)</label><input id="lien" type="url" name="lien" maxlength="500" value="<?= e($value('lien')) ?>">
    <label for="sponsor_ids">Sponsors associés (maintenez Ctrl ou Cmd pour sélectionner plusieurs sponsors)</label>
    <select id="sponsor_ids" name="sponsor_ids[]" multiple size="5">
        <?php foreach ($sponsors as $sponsor): ?>
            <option value="<?= (int) $sponsor['idS'] ?>" <?= in_array((int) $sponsor['idS'], $selectedSponsorIds, true) ? 'selected' : '' ?>><?= e($sponsor['nom']) ?> (<?= e($sponsor['date_debut']) ?> – <?= e($sponsor['date_fin']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <label for="affiche">Affiche (JPG, PNG ou WEBP, 5 Mo maximum)</label><input id="affiche" type="file" name="affiche" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($event['affiche'])): ?><p>Image actuelle : <img src="<?= e(spResolveAsset((string) $event['affiche'])) ?>" alt="Affiche de l’événement"></p><?php endif; ?>
    <p><button type="submit">Enregistrer</button> <a href="?page=events">Annuler</a></p>
</form>