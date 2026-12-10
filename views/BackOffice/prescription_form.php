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
            <button class="button button-secondary" type="button" data-medicine-search-submit>Rechercher</button>
        </div>
        <p class="medicine-search-status" data-medicine-search-status aria-live="polite">Aucune information n’est ajoutée automatiquement à l’ordonnance.</p>
        <div class="medicine-results" data-medicine-search-results></div>
        <p class="small-muted">Source : étiquetage des médicaments openFDA (États-Unis). Vérifiez toujours les informations officielles applicables localement; aucune prescription ni posologie n’est générée.</p>
    </section>
    <div class="form-grid">
        <div class="field field-wide"><label for="medicaments">Médicaments prescrits <span>*</span></label><textarea id="medicaments" name="medicaments" rows="4" required><?= e($prescription['medicaments']) ?></textarea><small class="field-error"><?= e($errors['medicaments'] ?? '') ?></small></div>
        <div class="field"><label for="date">Date de prescription <span>*</span></label><input type="date" id="date" name="date" value="<?= e($prescription['date']) ?>" max="<?= e(date('Y-m-d')) ?>" required><small class="field-error"><?= e($errors['date'] ?? '') ?></small></div>
        <div class="field"><label for="id_fiche">Fiche médicale associée <span>*</span></label><select id="id_fiche" name="id_fiche" required><option value="">Choisir une fiche...</option><?php foreach ($records as $record): ?><option value="<?= e($record['id_fiche']) ?>" <?= (string) $prescription['id_fiche'] === (string) $record['id_fiche'] ? 'selected' : '' ?>>Fiche #<?= e($record['id_fiche']) ?> · Patient <?= e($record['id_user']) ?> · <?= e($record['type_sanguin']) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['id_fiche'] ?? '') ?></small><?php if (!$records): ?><span class="small-muted">Créez d’abord une fiche médicale.</span><?php endif; ?></div>
        <div class="field field-wide"><label for="conseils">Conseils <span>*</span></label><textarea id="conseils" name="conseils" rows="4" required><?= e($prescription['conseils']) ?></textarea><small class="field-error"><?= e($errors['conseils'] ?? '') ?></small></div>
    </div><div class="notice notice-warning">Données de démonstration uniquement. Aucune prescription réelle ne doit être saisie dans ce module.</div>
    <div class="form-actions"><a class="button button-outline" href="<?= e(url('prescriptions')) ?>">Annuler</a><button class="button button-primary" type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Créer l’ordonnance' ?></button></div>
</form>
