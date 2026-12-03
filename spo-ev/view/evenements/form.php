<?php
$value = function (string $key, $fallback = '') use ($values, $event) {
    return $values[$key] ?? ($event[$key] ?? $fallback);
};
?>
<h2><?= $event ? 'Modifier l’événement' : 'Ajouter un événement' ?></h2>
<?php if ($errors): ?><div class="error"><strong>Veuillez corriger les erreurs :</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <label for="sujet">Sujet *</label><input id="sujet" name="sujet" required maxlength="200" value="<?= e($value('sujet')) ?>">
    <label for="date">Date *</label><input id="date" type="date" name="date" required min="<?= e(date('Y-m-d')) ?>" value="<?= e($value('date')) ?>">
    <label for="type">Type *</label><input id="type" name="type" required maxlength="100" value="<?= e($value('type')) ?>">
    <label for="secteur">Secteur *</label><input id="secteur" name="secteur" required maxlength="150" value="<?= e($value('secteur')) ?>">
    <label for="payant">Événement payant</label>
    <select id="payant" name="payant"><option value="0" <?= (string) $value('payant', 0) === '0' ? 'selected' : '' ?>>Non</option><option value="1" <?= (string) $value('payant', 0) === '1' ? 'selected' : '' ?>>Oui</option></select>
    <label for="montant">Montant *</label><input id="montant" type="number" name="montant" required min="0" step="0.01" value="<?= e($value('montant', '0')) ?>">
    <label><input type="checkbox" name="en_ligne" value="1" <?= (string) $value('en_ligne', 0) === '1' ? 'checked' : '' ?>> Événement en ligne</label>
    <label for="lien">Lien de participation (obligatoire en ligne)</label><input id="lien" type="url" name="lien" maxlength="500" value="<?= e($value('lien')) ?>">
    <label for="idS">Sponsor (partenariat valide à la date de l’événement)</label>
    <select id="idS" name="idS"><option value="">Aucun sponsor</option>
        <?php foreach ($sponsors as $sponsor): ?>
            <option value="<?= (int) $sponsor['idS'] ?>" <?= (string) $value('idS', $event['idS'] ?? '') === (string) $sponsor['idS'] ? 'selected' : '' ?>><?= e($sponsor['nom']) ?> (<?= e($sponsor['date_debut']) ?> – <?= e($sponsor['date_fin']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <label for="affiche">Affiche (JPG, PNG ou WEBP, 5 Mo maximum)</label><input id="affiche" type="file" name="affiche" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($event['affiche'])): ?><p>Image actuelle : <img src="<?= e($event['affiche']) ?>" alt="Affiche de l’événement"></p><?php endif; ?>
    <p><button type="submit">Enregistrer</button> <a href="?page=events">Annuler</a></p>
</form>