<section class="panel admin-form" aria-labelledby="admin-profile-heading">
    <h2 class="panel-heading" id="admin-profile-heading"><?php $icon('user'); ?> Mon compte administrateur</h2>
    <dl class="profile-data">
        <div><dt>Nom complet</dt><dd><?= e($account->getFullName()) ?></dd></div>
        <div><dt>Nom d’utilisateur</dt><dd><?= e($account->getUsername()) ?></dd></div>
        <div><dt>Adresse e-mail</dt><dd><?= e($account->getEmail()) ?></dd></div>
        <div><dt>Téléphone</dt><dd><?= $account->getPhone() !== null ? e($account->getPhone()) : 'Non renseigné' ?></dd></div>
        <div><dt>Rôle</dt><dd>Administrateur</dd></div>
        <div><dt>Compte créé le</dt><dd><?= e(date('d/m/Y', strtotime($account->getCreatedAt()))) ?></dd></div>
    </dl>
    <div class="button-row">
        <a class="button" href="<?= e(url('profile-edit')) ?>">Modifier mes coordonnées</a>
        <a class="button button-outline" href="<?= e(url('password-change')) ?>">Modifier mon mot de passe</a>
    </div>
</section>
