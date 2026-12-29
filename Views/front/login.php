<link rel="stylesheet" href="<?= e(assetUrl('Views/assets/css/auth-modern.css')) ?>">
<section class="rs-auth-shell" aria-labelledby="login-title">
    <div class="rs-auth-visual">
        <div>
            <span style="display:inline-block;padding:5px 12px;border-radius:999px;background:#fff;color:#f32972;font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;margin-bottom:14px;">Répit Santé · Espace Sécurisé</span>
            <h2>Votre santé coordonnée, au même endroit.</h2>
            <p>Connectez-vous pour retrouver vos rendez-vous, fiches médicales, ordonnances, activités, dons de sang et messages avec votre équipe.</p>
        </div>
        <div class="rs-auth-stage" aria-hidden="true">
            <img src="<?= e(assetUrl('Views/assets/img/logo-repit-sante.png')) ?>" alt="" style="width:170px;height:auto;filter:drop-shadow(0 16px 28px rgba(8,38,83,.14));">
            <span class="rs-auth-badge b1">🩺</span>
            <span class="rs-auth-badge b2">❤️</span>
            <span class="rs-auth-badge b3">💊</span>
            <span class="rs-auth-badge b4">🏥</span>
        </div>
        <div class="rs-auth-pills">
            <span>👩‍⚕️ Équipe médicale</span>
            <span>🔒 Données protégées</span>
            <span>📅 Suivi simplifié</span>
        </div>
    </div>
    <div class="rs-auth-form-panel">
        <h1 id="login-title">Heureux de vous revoir 👋</h1>
        <p class="rs-auth-sub">Saisissez vos identifiants pour accéder à votre espace personnel.</p>

        <?php if (!empty($errors['general'])): ?>
            <p class="field-error" role="alert" style="padding:10px 14px;border-radius:10px;background:#fff0f4;border:1px solid #f3bfd0;color:#b42350;font-weight:700;margin-bottom:16px;"><?= e($errors['general']) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login')) ?>" novalidate>
            <?php require __DIR__ . '/../layouts/csrf.php'; ?>
            <div class="field" style="margin-bottom:16px;">
                <label for="login-email" style="display:block;font-weight:700;color:#082653;margin-bottom:6px;">Adresse e-mail</label>
                <div class="rs-input-wrap">
                    <span class="rs-field-icon" aria-hidden="true">📧</span>
                    <input id="login-email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" placeholder="exemple@repitsante.tn" required <?= !empty($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                </div>
                <?php if (!empty($errors['email'])): ?><p class="field-error" role="alert" style="color:#b42350;font-weight:600;margin:6px 0 0;"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field" style="margin-bottom:14px;">
                <label for="login-password" style="display:block;font-weight:700;color:#082653;margin-bottom:6px;">Mot de passe</label>
                <div class="rs-input-wrap">
                    <span class="rs-field-icon" aria-hidden="true">🔒</span>
                    <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Votre mot de passe" required <?= !empty($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                    <button type="button" class="rs-pw-toggle" aria-label="Afficher ou masquer le mot de passe" onclick="const i=document.getElementById('login-password');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'👁️':'🙈';">👁️</button>
                </div>
                <?php if (!empty($errors['password'])): ?><p class="field-error" role="alert" style="color:#b42350;font-weight:600;margin:6px 0 0;"><?= e($errors['password']) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="rs-auth-submit">Se connecter →</button>
            <div class="rs-auth-links">
                <a href="<?= e(url('password-forgot')) ?>">🔑 Mot de passe oublié ?</a>
                <a href="<?= e(url('register')) ?>">Créer un compte ✨</a>
            </div>
        </form>
    </div>
</section>
