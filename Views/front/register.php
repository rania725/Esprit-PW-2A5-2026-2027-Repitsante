<link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/auth-modern.css')) ?>">
<section class="form-card" style="max-width:680px;margin:24px auto 48px;background:#fff;border:1px solid #f0dce5;border-radius:24px;padding:clamp(24px,3.5vw,40px);box-shadow:0 16px 40px rgba(8,38,83,.08);">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#fff0f7;color:#f32972;font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;margin-bottom:8px;">Répit Santé · Nouveau compte</span>
    <h1>Créer un compte ✨</h1>
    <form class="form-grid" method="post" action="<?= e(url('register')) ?>" data-validate>
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <?php require __DIR__ . '/../layouts/user-fields.php'; ?>
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input required id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" data-match="password"<?= isset($errors['password_confirm']) ? ' aria-invalid="true" aria-describedby="confirm-error"' : '' ?>>
        <?php if (isset($errors['password_confirm'])): ?><p class="field-error" id="confirm-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
        <button class="button" type="submit">S’inscrire</button>
    </form>
    <p class="form-footer">Déjà un compte ? <a href="<?= e(url('login')) ?>">Connecte-toi</a>.</p>
</section>
