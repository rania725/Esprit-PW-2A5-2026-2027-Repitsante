<section class="panel admin-form" aria-labelledby="form-heading">
    <h2 class="panel-heading" id="form-heading"><?php $icon($target ? 'edit' : 'plus'); ?> Informations du compte</h2>
    <form class="form-grid" method="post" action="<?= e($target ? url('user-edit', ['id' => $target->getId()]) : url('user-create')) ?>" data-validate>
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <?php require __DIR__ . '/../layouts/user-fields.php'; ?>
        <label for="role">Rôle</label>
        <?php if ($ownAccount): ?>
            <input type="text" id="role" value="Administrateur" readonly>
            <input type="hidden" name="role" value="admin">
        <?php else: ?>
            <select name="role" id="role" required<?= isset($errors['role']) ? ' aria-invalid="true" aria-describedby="role-error"' : '' ?>>
                <option value="user"<?= $values['role'] === 'user' ? ' selected' : '' ?>>Utilisateur</option>
                <option value="admin"<?= $values['role'] === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                <option value="medecin"<?= $values['role'] === 'medecin' ? ' selected' : '' ?>>Médecin</option>
                    <option value="responsable_service"<?= $values['role'] === 'responsable_service' ? ' selected' : '' ?>>Responsable de service</option>
            </select>
        <?php endif; ?>
        <?php if (isset($errors['role'])): ?><p class="field-error" id="role-error"><?= e($errors['role']) ?></p><?php endif; ?>
        <?php if (!$target || requestText($_POST, 'password') !== ''): ?>
            <label for="password_confirm">Confirmer le mot de passe</label>
            <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password"<?= $target ? '' : ' required' ?> minlength="8" maxlength="72" data-match="password"<?= isset($errors['password_confirm']) ? ' aria-invalid="true" aria-describedby="confirm-error"' : '' ?>>
            <?php if (isset($errors['password_confirm'])): ?><p class="field-error" id="confirm-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
        <?php endif; ?>
        <div class="button-row">
            <button class="button" type="submit"><?= $target ? 'Enregistrer les modifications' : 'Ajouter l’utilisateur' ?></button>
            <a class="button button-outline" href="<?= e(url('users')) ?>">Annuler</a>
        </div>
    </form>
</section>
