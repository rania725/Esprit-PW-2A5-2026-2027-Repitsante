<?php
$prospect = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($values['est_prospect'])
    : (bool) ($sponsor['est_prospect'] ?? 1);
$value = function (string $key) use ($values, $sponsor) {
    return $values[$key] ?? ($sponsor[$key] ?? '');
};
?>
<h2><?= $sponsor ? 'Modifier le sponsor' : 'Ajouter un sponsor' ?></h2>
<?php if ($errors): ?><div class="error"><strong>Veuillez corriger les erreurs :</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <label for="nom">Nom *</label><input id="nom" name="nom" required maxlength="150" value="<?= e($value('nom')) ?>">
    <label for="description">Description *</label><textarea id="description" name="description" required maxlength="2000" rows="4"><?= e($value('description')) ?></textarea>
    <label for="categorie">Catégorie *</label><input id="categorie" name="categorie" required maxlength="100" value="<?= e($value('categorie')) ?>">
    <label for="type_partenariat">Type de partenariat *</label><input id="type_partenariat" name="type_partenariat" required maxlength="100" value="<?= e($value('type_partenariat')) ?>">
    <label for="date_debut">Date de début *</label><input id="date_debut" type="date" name="date_debut" required value="<?= e($value('date_debut')) ?>">
    <label for="date_fin">Date de fin *</label><input id="date_fin" type="date" name="date_fin" required value="<?= e($value('date_fin')) ?>">
    <label for="site_web">Site web *</label><input id="site_web" type="url" name="site_web" required maxlength="255" placeholder="https://exemple.com" value="<?= e($value('site_web')) ?>">
    <label><input type="checkbox" name="est_prospect" value="1" <?= $prospect ? 'checked' : '' ?>> Sponsor prospect — partenariat à confirmer</label>
    <label for="event_ids">Événements associés (maintenez Ctrl ou Cmd pour sélectionner plusieurs événements)</label>
    <select id="event_ids" name="event_ids[]" multiple size="5">
        <?php foreach ($events as $eventOption): ?>
            <option value="<?= (int) $eventOption['idE'] ?>" <?= in_array((int) $eventOption['idE'], $selectedEventIds, true) ? 'selected' : '' ?>><?= e($eventOption['date']) ?> — <?= e($eventOption['sujet']) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="logo">Logo (JPG, PNG ou WEBP, 5 Mo maximum)</label><input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($sponsor['logo'])): ?><p>Logo actuel : <img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"></p><?php endif; ?>
    <p><button type="submit">Enregistrer</button> <a href="?page=sponsors">Annuler</a></p>
</form>
