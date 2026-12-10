<section class="form-card profile-card">
    <h1>Modifier mon profil</h1>
    <p>Les informations personnelles de votre compte.</p>
    <div class="profile-photo-editor">
        <?php if ($account->getProfilePhoto() !== null): ?>
            <img class="profile-photo" src="<?= e(url('profile-photo')) ?>" alt="Votre photo de profil" width="112" height="112">
        <?php else: ?>
            <div class="profile-photo-placeholder" aria-hidden="true"><?= e(strtoupper(substr($account->getUsername(), 0, 2))) ?></div>
        <?php endif; ?>
    </div>
    <form class="profile-edit-form" method="post" action="<?= e(url('profile-edit')) ?>" enctype="multipart/form-data" data-validate>
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <label for="first_name">Prénom</label>
        <input required id="first_name" name="first_name" type="text" autocomplete="given-name" maxlength="80" value="<?= e($values['first_name']) ?>"<?= isset($errors['first_name']) ? ' aria-invalid="true" aria-describedby="first-name-error"' : '' ?>>
        <?php if (isset($errors['first_name'])): ?><p class="field-error" id="first-name-error"><?= e($errors['first_name']) ?></p><?php endif; ?>
        <label for="last_name">Nom</label>
        <input required id="last_name" name="last_name" type="text" autocomplete="family-name" maxlength="80" value="<?= e($values['last_name']) ?>"<?= isset($errors['last_name']) ? ' aria-invalid="true" aria-describedby="last-name-error"' : '' ?>>
        <?php if (isset($errors['last_name'])): ?><p class="field-error" id="last-name-error"><?= e($errors['last_name']) ?></p><?php endif; ?>
        <label for="username">Nom d’utilisateur</label>
        <input required id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]{3,50}" value="<?= e($values['username']) ?>"<?= isset($errors['username']) ? ' aria-invalid="true" aria-describedby="username-error"' : '' ?>>
        <?php if (isset($errors['username'])): ?><p class="field-error" id="username-error"><?= e($errors['username']) ?></p><?php endif; ?>
        <label for="email">Adresse e-mail</label>
        <input required id="email" name="email" type="email" autocomplete="email" maxlength="150" value="<?= e($values['email']) ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        <?php if (isset($errors['email'])): ?><p class="field-error" id="email-error"><?= e($errors['email']) ?></p><?php endif; ?>
        <label for="profile_photo">Ajouter ou modifier ma photo</label>
        <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help<?= isset($errors['profile_photo']) ? ' photo-error' : '' ?>"<?= isset($errors['profile_photo']) ? ' aria-invalid="true"' : '' ?>>
        <p class="hint" id="photo-help">JPEG, PNG ou WebP · 2 Mo maximum.</p>
        <?php if (isset($errors['profile_photo'])): ?><p class="field-error" id="photo-error" role="alert"><?= e($errors['profile_photo']) ?></p><?php endif; ?>
        <?php if ($account->getProfilePhoto() !== null): ?>
            <label class="profile-remove-photo"><input type="checkbox" name="remove_profile_photo" value="1"<?= $removePhotoRequested ? ' checked' : '' ?>> Supprimer ma photo actuelle</label>
        <?php endif; ?>
        <label for="phone">Numéro de téléphone <span>(facultatif)</span></label>
        <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="<?= e($values['phone']) ?>" placeholder="+216 12 345 678"<?= isset($errors['phone']) ? ' aria-invalid="true" aria-describedby="phone-error"' : '' ?>>
        <?php if (isset($errors['phone'])): ?><p class="field-error" id="phone-error" role="alert"><?= e($errors['phone']) ?></p><?php endif; ?>
        <div class="button-row"><button class="button" type="submit">Enregistrer mon profil</button><a class="button button-outline" href="<?= e(url('dashboard')) ?>">Annuler</a></div>
    </form>
</section>
