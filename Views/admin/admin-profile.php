<?php
$initial = mb_strtoupper(mb_substr($account->getFullName(), 0, 1));
$createdFr = date('d/m/Y', strtotime($account->getCreatedAt()));
?>
<section aria-labelledby="admin-profile-heading" style="background:#fff;border:1px solid #f0dce5;border-radius:24px;overflow:hidden;box-shadow:0 12px 32px rgba(8,38,83,.07);max-width:960px;">
    <div style="background:linear-gradient(115deg,#082653 0%,#f32972 62%,#00aeb6 100%);padding:34px 32px 62px;color:#fff;">
        <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.18);padding:5px 14px;border-radius:999px;font-size:.82rem;font-weight:700;">🛡️ Administrateur</span>
        <h2 id="admin-profile-heading" style="margin:12px 0 4px;font-size:clamp(1.45rem,2.4vw,2rem);color:#fff;"><?= e($account->getFullName()) ?></h2>
        <p style="margin:0;opacity:.92;font-size:.96rem;">Bienvenue dans votre espace d’administration sécurisé Répit Santé.</p>
    </div>

    <div style="padding:0 32px 32px;margin-top:-42px;position:relative;">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:24px;">
            <?php if ($account->getProfilePhoto() !== null): ?>
                <img src="<?= e(url('profile-photo')) ?>" alt="Photo de profil" width="96" height="96" style="width:96px;height:96px;border-radius:50%;object-fit:cover;border:5px solid #fff;box-shadow:0 10px 24px rgba(8,38,83,.15);background:#fff;">
            <?php else: ?>
                <div aria-hidden="true" style="width:96px;height:96px;border-radius:50%;border:5px solid #fff;background:linear-gradient(135deg,#e1fbfc,#fff0f7);color:#082653;font-size:2.3rem;font-weight:800;display:grid;place-items:center;box-shadow:0 10px 24px rgba(8,38,83,.15);"><?= e($initial) ?></div>
            <?php endif; ?>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                <a class="button" href="<?= e(url('profile-edit')) ?>" style="display:inline-flex;align-items:center;gap:6px;background:linear-gradient(120deg,#f32972,#c5215c);color:#fff;padding:10px 18px;border-radius:11px;font-weight:700;text-decoration:none;">✏️ Modifier mon profil</a>
                <a class="button button-outline" href="<?= e(url('password-change')) ?>" style="display:inline-flex;align-items:center;gap:6px;background:#fff;color:#082653;border:1.5px solid #cbd5e1;padding:10px 18px;border-radius:11px;font-weight:700;text-decoration:none;">🔑 Modifier mon mot de passe</a>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(235px,1fr));gap:14px;">
            <article style="background:#fff9fc;border:1px solid #f2dce6;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#f32972;margin-bottom:5px;">👤 Nom complet</span>
                <strong style="color:#082653;font-size:1rem;"><?= e($account->getFullName()) ?></strong>
            </article>
            <article style="background:#f3fcfc;border:1px solid #d1f2f3;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#007d81;margin-bottom:5px;">🪪 Nom d’utilisateur</span>
                <strong style="color:#082653;font-size:1rem;"><?= e($account->getUsername()) ?></strong>
            </article>
            <article style="background:#f3fcfc;border:1px solid #d1f2f3;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#007d81;margin-bottom:5px;">📧 Adresse e-mail</span>
                <strong style="color:#082653;font-size:1rem;overflow-wrap:anywhere;"><?= e($account->getEmail()) ?></strong>
            </article>
            <article style="background:#fff9fc;border:1px solid #f2dce6;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#f32972;margin-bottom:5px;">📱 Téléphone</span>
                <strong style="color:#082653;font-size:1rem;"><?= $account->getPhone() !== null && $account->getPhone() !== '' ? e($account->getPhone()) : 'Non renseigné' ?></strong>
            </article>
            <article style="background:#fff9fc;border:1px solid #f2dce6;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#f32972;margin-bottom:5px;">🛡️ Rôle &amp; Sécurité</span>
                <strong style="color:#082653;font-size:1rem;">Administrateur · 🔐 Compte actif</strong>
            </article>
            <article style="background:#f3fcfc;border:1px solid #d1f2f3;border-radius:16px;padding:16px 18px;">
                <span style="display:block;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:#007d81;margin-bottom:5px;">📅 Compte créé le</span>
                <strong style="color:#082653;font-size:1rem;"><?= e($createdFr) ?></strong>
            </article>
        </div>
    </div>
</section>
