<?php $title = $editing ? 'Modifier une ordonnance' : 'Ajouter une ordonnance'; $activePage = 'prescriptions'; ?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('prescriptions')) ?>">← Ordonnances</a><span class="eyebrow">GESTION MÉDICALE</span><h1><?= $editing ? 'Modifier l’ordonnance' : 'Ajouter une ordonnance' ?></h1></div></div>
<form class="card form-card form-validation" method="post" action="<?= e(url($editing ? 'prescription-update' : 'prescription-save', $editing ? ['id' => $prescription['id_ordonnance']] : [])) ?>" novalidate>
    <?= csrf_field() ?>
    <section class="medicine-search-panel" data-medicine-search data-endpoint="<?= e(url('medicine-search')) ?>" aria-labelledby="medicine-search-heading">
        <h2 id="medicine-search-heading">Référence médicament openFDA</h2>
        <p>Recherchez un nom commercial ou une substance active. Les résultats restent des informations de référence et ne remplissent pas l’ordonnance.</p>
        <div class="medicine-search-controls">
            <label for="medicine-search-query">Nom commercial ou substance active
                <input id="medicine-search-query" type="search" minlength="2" maxlength="80" autocomplete="off">
            </label>
            <button class="button button-secondary" type="button" data-medicine-search-submit><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>Rechercher</button>
        </div>
        <p class="medicine-search-status" data-medicine-search-status aria-live="polite">Aucune information n’est ajoutée automatiquement à l’ordonnance.</p>
        <div class="medicine-results" data-medicine-search-results></div>
        <p class="small-muted">Source : étiquetage des médicaments openFDA (États-Unis). Vérifiez toujours les informations officielles applicables localement; aucune prescription ni posologie n’est générée.</p>
    </section>
    <div class="form-grid">
        <?php $medicamentsError = $errors['medicaments'] ?? ''; ?>
        <div class="field field-wide<?= $medicamentsError !== '' ? ' field-invalid' : '' ?>"><label for="medicaments">Médicaments prescrits <span>*</span></label><textarea id="medicaments" name="medicaments" rows="4" required data-validation="medicaments" aria-describedby="medicaments-error"<?= $medicamentsError !== '' ? ' aria-invalid="true"' : '' ?>><?= e($prescription['medicaments']) ?></textarea><small id="medicaments-error" class="field-error<?= $medicamentsError !== '' ? ' has-error' : '' ?>" role="alert"><span class="field-error-icon" aria-hidden="true">!</span><span class="field-error-text"><?= e($medicamentsError) ?></span></small></div>
        <?php $dateError = $errors['date'] ?? ''; ?>
        <div class="field<?= $dateError !== '' ? ' field-invalid' : '' ?>"><label for="date">Date de prescription <span>*</span></label><input type="date" id="date" name="date" value="<?= e($prescription['date']) ?>" max="<?= e(date('Y-m-d')) ?>" required data-validation="prescription-date" aria-describedby="date-error"<?= $dateError !== '' ? ' aria-invalid="true"' : '' ?>><small id="date-error" class="field-error<?= $dateError !== '' ? ' has-error' : '' ?>" role="alert"><span class="field-error-icon" aria-hidden="true">!</span><span class="field-error-text"><?= e($dateError) ?></span></small></div>
        <?php $ficheError = $errors['id_fiche'] ?? ''; ?>
        <div class="field<?= $ficheError !== '' ? ' field-invalid' : '' ?>"><label for="id_fiche">Fiche médicale associée <span>*</span></label><select id="id_fiche" name="id_fiche" required data-validation="record" aria-describedby="id_fiche-error"<?= $ficheError !== '' ? ' aria-invalid="true"' : '' ?>><option value="">Choisir une fiche...</option><?php foreach ($records as $record): ?><option value="<?= e($record['id_fiche']) ?>" <?= (string) $prescription['id_fiche'] === (string) $record['id_fiche'] ? 'selected' : '' ?>>Fiche #<?= e($record['id_fiche']) ?> · Patient <?= e($record['id_user']) ?> · <?= e($record['type_sanguin']) ?></option><?php endforeach; ?></select><small id="id_fiche-error" class="field-error<?= $ficheError !== '' ? ' has-error' : '' ?>" role="alert"><span class="field-error-icon" aria-hidden="true">!</span><span class="field-error-text"><?= e($ficheError) ?></span></small><?php if (!$records): ?><span class="small-muted">Créez d’abord une fiche médicale.</span><?php endif; ?></div>
        <?php $conseilsError = $errors['conseils'] ?? ''; ?>
        <div class="field field-wide<?= $conseilsError !== '' ? ' field-invalid' : '' ?>"><label for="conseils">Conseils <span>*</span></label><textarea id="conseils" name="conseils" rows="4" required data-validation="required" aria-describedby="conseils-error"<?= $conseilsError !== '' ? ' aria-invalid="true"' : '' ?>><?= e($prescription['conseils']) ?></textarea><small id="conseils-error" class="field-error<?= $conseilsError !== '' ? ' has-error' : '' ?>" role="alert"><span class="field-error-icon" aria-hidden="true">!</span><span class="field-error-text"><?= e($conseilsError) ?></span></small></div>
    </div><div class="notice notice-warning">Données de démonstration uniquement. Aucune prescription réelle ne doit être saisie dans ce module.</div>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('prescriptions')) ?>">Annuler</a><button class="button button-primary" type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Créer l’ordonnance' ?></button></div>
</form>
