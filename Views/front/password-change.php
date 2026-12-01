<section class="form-card">
    <h1>Modifier mon mot de passe</h1>
    <form class="form-grid" method="post" action="<?= e(url('password-change')) ?>" data-validate>
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <label for="current_password">Mot de passe actuel</label>
        <input required id="current_password" name="current_password" type="password" autocomplete="current-password" maxlength="72"<?= isset($errors['current_password']) ? ' aria-invalid="true" aria-describedby="current-password-error"' : '' ?>>
        <?php if (isset($errors['current_password'])): ?><p class="field-error" id="current-password-error"><?= e($errors['current_password']) ?></p><?php endif; ?>
        <label for="password">Nouveau mot de passe</label>
        <input required id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72"<?= isset($errors['password']) ? ' aria-invalid="true" aria-describedby="password-error"' : '' ?>>
        <?php if (isset($errors['password'])): ?><p class="field-error" id="password-error"><?= e($errors['password']) ?></p><?php endif; ?>
        <label for="password_confirm">Confirmer le nouveau mot de passe</label>
        <input required id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" data-match="password"<?= isset($errors['password_confirm']) ? ' aria-invalid="true" aria-describedby="confirm-error"' : '' ?>>
        <?php if (isset($errors['password_confirm'])): ?><p class="field-error" id="confirm-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
        <div class="button-row"><button class="button" type="submit">Enregistrer</button><a class="button button-outline" href="<?= e(url('dashboard')) ?>">Annuler</a></div>
    </form>
</section>
