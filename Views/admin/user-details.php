<section class="panel admin-form" aria-labelledby="details-heading">
    <h2 class="panel-heading" id="details-heading"><?php $icon('user'); ?> Fiche utilisateur</h2>
    <dl class="profile-data">
        <div><dt>Nom et prénom</dt><dd><?= e($target->getFullName()) ?></dd></div>
        <div><dt>Nom d’utilisateur</dt><dd><?= e($target->getUsername()) ?></dd></div>
        <div><dt>Adresse e-mail</dt><dd><?= e($target->getEmail()) ?></dd></div>
        <div><dt>Téléphone</dt><dd><?= $target->getPhone() !== null ? e($target->getPhone()) : 'Non renseigné' ?></dd></div>
        <div><dt>Rôle</dt><dd><?= e(match ($target->getRole()) {
            'admin' => 'Administrateur',
            'medecin' => 'Médecin',
            default => 'Utilisateur',
        }) ?></dd></div>
        <div><dt>Statut</dt><dd><?= $target->isBlocked() ? 'Bloqué' : 'Actif' ?></dd></div>
        <div><dt>Inscription</dt><dd><?= e(date('d/m/Y à H:i', strtotime($target->getCreatedAt()))) ?></dd></div>
    </dl>
    <div class="button-row">
        <a class="button" href="<?= e(url('user-edit', ['id' => $target->getId()])) ?>">Modifier</a>
        <a class="button button-outline" href="<?= e(url('users')) ?>">Retour à la liste</a>
    </div>
</section>
