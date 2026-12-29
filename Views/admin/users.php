<section class="metrics account-metrics" aria-label="Statistiques des comptes">
    <article class="metric panel">
        <span class="metric-icon"><?php $icon('users'); ?></span>
        <div><strong><?= e((string) $stats['total']) ?></strong><p>Total des comptes</p></div>
    </article>
    <article class="metric panel">
        <span class="metric-icon"><?php $icon('check'); ?></span>
        <div><strong><?= e((string) $stats['active']) ?></strong><p>Comptes actifs</p></div>
    </article>
    <article class="metric panel">
        <span class="metric-icon"><?php $icon('lock'); ?></span>
        <div><strong><?= e((string) $stats['blocked']) ?></strong><p>Comptes bloqués</p></div>
    </article>
</section>
<section class="panel users-panel" aria-labelledby="users-heading">
    <div class="section-toolbar">
        <h2 class="panel-heading" id="users-heading"><?php $icon('users'); ?> Liste des utilisateurs</h2>
        <a class="button" href="<?= e(url('user-create')) ?>"><?php $icon('plus'); ?> Ajouter un utilisateur</a>
    </div>
    <form class="user-filters" method="get" action="index.php">
        <input type="hidden" name="action" value="<?= $blockedOnly ? 'blocked-users' : 'users' ?>">
        <label for="role-filter">Rôle</label>
        <select id="role-filter" name="role">
            <option value="">Tous les rôles</option>
            <option value="user"<?= $roleFilter === 'user' ? ' selected' : '' ?>>Utilisateur</option>
            <option value="admin"<?= $roleFilter === 'admin' ? ' selected' : '' ?>>Administrateur</option>
            <option value="medecin"<?= $roleFilter === 'medecin' ? ' selected' : '' ?>>Médecin</option>
            <option value="responsable_service"<?= $roleFilter === 'responsable_service' ? ' selected' : '' ?>>Responsable de service</option>
        </select>
        <label for="status-filter">Statut</label>
        <select id="status-filter" name="status"<?= $blockedOnly ? ' disabled' : '' ?>>
            <option value="">Tous les statuts</option>
            <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Actif</option>
            <option value="blocked"<?= $statusFilter === 'blocked' ? ' selected' : '' ?>>Bloqué</option>
        </select>
        <?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= e($query) ?>"><?php endif; ?>
        <button class="button button-outline" type="submit">Filtrer</button>
        <a class="text-action" href="<?= e(url($blockedOnly ? 'blocked-users' : 'users')) ?>">Réinitialiser</a>
    </form>
    <?php if ($query !== ''): ?><p class="search-note">Résultats pour « <?= e($query) ?> »</p><?php endif; ?>
    <div class="table-scroll">
        <table class="dashboard-table user-table">
            <thead>
                <tr><th scope="col">Utilisateur</th><th scope="col">Adresse e-mail</th><th scope="col">Rôle</th><th scope="col">Statut</th><th scope="col">Date de création</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $member): ?>
                    <?php
                    $roleLabel = match ($member->getRole()) {
                        'admin' => 'Administrateur',
                        'medecin' => 'Médecin',
                        default => 'Utilisateur',
                    };
                    $roleColor = match ($member->getRole()) {
                        'admin' => 'pink',
                        'medecin' => 'amber',
                        default => 'teal',
                    };
                    ?>
                    <tr>
                        <th scope="row">
                            <span class="patient-id"><span class="patient-icon"><?php $icon('user'); ?></span><?= e($member->getFullName()) ?></span>
                        </th>
                        <td><?= e($member->getEmail()) ?></td>
                        <td><span class="pill <?= e($roleColor) ?>"><?= e($roleLabel) ?></span></td>
                        <td><span class="pill <?= $member->isBlocked() ? 'amber' : 'green' ?>"><?= $member->isBlocked() ? 'Bloqué' : 'Actif' ?></span></td>
                        <td><?= e(date('d/m/Y', strtotime($member->getCreatedAt()))) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="text-action" href="<?= e(url('user-details', ['id' => $member->getId()])) ?>">Consulter</a>
                                <a class="text-action" href="<?= e(url('user-edit', ['id' => $member->getId()])) ?>"><?php $icon('edit'); ?> Modifier</a>
                                <?php if ($member->getId() !== $account->getId()): ?>
                                    <form method="post" action="<?= e(url($member->isBlocked() ? 'user-unblock' : 'user-block', ['id' => $member->getId()])) ?>">
                                        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
                                        <button class="text-action<?= $member->isBlocked() ? '' : ' danger' ?>" type="submit"><?= $member->isBlocked() ? 'Débloquer' : 'Bloquer' ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($member->getId() !== $account->getId()): ?>
                                    <a class="text-action danger" href="<?= e(url('user-delete', ['id' => $member->getId()])) ?>"><?php $icon('trash'); ?> Supprimer</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($users === []): ?><tr><td colspan="6">Aucun utilisateur trouvé.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
