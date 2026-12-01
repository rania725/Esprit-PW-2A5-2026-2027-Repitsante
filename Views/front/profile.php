<section class="form-card profile-card">
    <h1>Mon profil</h1>
    <p>Bienvenue, <?= e($account->getFullName()) ?>.</p>
    <?php if ($account->getProfilePhoto() !== null): ?>
        <div class="profile-photo-editor"><img class="profile-photo" src="<?= e(url('profile-photo')) ?>" alt="Votre photo de profil" width="112" height="112"></div>
    <?php endif; ?>
    <dl class="profile-data">
        <div><dt>Prénom</dt><dd><?= $account->getFirstName() !== '' ? e($account->getFirstName()) : 'Non renseigné' ?></dd></div>
        <div><dt>Nom</dt><dd><?= $account->getLastName() !== '' ? e($account->getLastName()) : 'Non renseigné' ?></dd></div>
        <div><dt>Nom d’utilisateur</dt><dd><?= e($account->getUsername()) ?></dd></div>
        <div><dt>Adresse e-mail</dt><dd><?= e($account->getEmail()) ?></dd></div>
        <div><dt>Téléphone</dt><dd><?= $account->getPhone() !== null ? e($account->getPhone()) : 'Non renseigné' ?></dd></div>
        <div><dt>Rôle</dt><dd><?= $account->getRole() === 'admin' ? 'Administrateur' : 'Utilisateur' ?></dd></div>
    </dl>
    <div class="button-row">
        <a class="button" href="<?= e(url('profile-edit')) ?>">Modifier mon profil</a>
        <a class="button button-outline" href="<?= e(url('password-change')) ?>">Modifier mon mot de passe</a>
        <?php if ($account->getRole() === 'admin'): ?><a class="button button-outline" href="<?= e(url('admin')) ?>">Ouvrir le Back Office</a><?php endif; ?>
    </div>
</section>
