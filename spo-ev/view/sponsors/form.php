<?php
$value = function (string $key) use ($values, $sponsor) {
    return $values[$key] ?? ($sponsor[$key] ?? '');
};
?>
<h2><?= $sponsor ? 'Modifier le sponsor' : 'Ajouter un sponsor' ?></h2>
<?php if ($errors): ?><div class="error"><strong>Veuillez corriger les erreurs :</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <label for="nom">Nom *</label><input id="nom" name="nom" required maxlength="150" value="<?= e($value('nom')) ?>">
    <label for="date_debut">Date de début *</label><input id="date_debut" type="date" name="date_debut" required value="<?= e($value('date_debut')) ?>">
    <label for="date_fin">Date de fin *</label><input id="date_fin" type="date" name="date_fin" required value="<?= e($value('date_fin')) ?>">
    <label for="site_web">Site web *</label><input id="site_web" type="url" name="site_web" required maxlength="255" placeholder="https://exemple.com" value="<?= e($value('site_web')) ?>">
    <label for="logo">Logo (JPG, PNG ou WEBP, 5 Mo maximum)</label><input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($sponsor['logo'])): ?><p>Logo actuel : <img src="<?= e($sponsor['logo']) ?>" alt="Logo de <?= e($sponsor['nom']) ?>"></p><?php endif; ?>
    <p><button type="submit">Enregistrer</button> <a href="?page=sponsors">Annuler</a></p>
</form>
