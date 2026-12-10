<section class="form-card">
    <h1>Mot de passe oublié ?</h1>
    <p>Indique l’adresse e-mail du compte et choisis où recevoir le code. L’option SMS utilise uniquement le numéro enregistré sur ce compte.</p>
    <?php if (isset($errors['general'])): ?><p class="error" role="alert"><?= e($errors['general']) ?></p><?php endif; ?>
    <form class="form-grid" method="post" action="<?= e(url('password-forgot')) ?>" data-validate>
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <label for="email">Adresse e-mail</label>
        <input required id="email" name="email" type="email" autocomplete="email" maxlength="150" value="<?= e($email) ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        <?php if (isset($errors['email'])): ?><p class="field-error" id="email-error"><?= e($errors['email']) ?></p><?php endif; ?>
        <label for="channel">Mode de vérification</label>
        <select required id="channel" name="channel"<?= isset($errors['channel']) ? ' aria-invalid="true" aria-describedby="channel-error"' : '' ?>>
            <option value="email"<?= $channel === 'email' ? ' selected' : '' ?>>E-mail</option>
            <option value="sms"<?= $channel === 'sms' ? ' selected' : '' ?>>SMS (numéro enregistré)</option>
        </select>
        <?php if (isset($errors['channel'])): ?><p class="field-error" id="channel-error"><?= e($errors['channel']) ?></p><?php endif; ?>
        <button class="button" type="submit">Envoyer le code</button>
    </form>
    <p class="form-footer"><a href="<?= e(url('login')) ?>">Retour à la connexion</a></p>
</section>
