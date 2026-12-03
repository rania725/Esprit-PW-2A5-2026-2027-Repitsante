<?php $title = 'Accueil'; ?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">ESPACE SANTÉ</span>
        <h1>Votre santé, <span>en toute sérénité.</span></h1>
        <p>Consultez les informations de votre fiche médicale et vos ordonnances dans un espace privé.</p>
    </div>
    <div class="hero-actions">
        <?php if (($_SESSION['demo_role'] ?? '') === 'patient'): ?>
            <a class="button button-primary" href="<?= e(url('my-record')) ?>">Voir ma fiche médicale</a>
            <a class="button button-secondary" href="<?= e(url('my-prescriptions')) ?>">Mes ordonnances</a>
        <?php elseif (in_array($_SESSION['demo_role'] ?? '', ['admin', 'doctor'], true)): ?>
            <a class="button button-primary" href="<?= e(url('dashboard')) ?>">Accéder au Back Office</a>
        <?php else: ?>
            <a class="button button-primary" href="#demo-access">Accéder à la démonstration</a>
            <a class="button button-secondary" href="#back-office-access">Accéder au Back Office</a>
        <?php endif; ?>
    </div>
</section>
<section class="content-section" id="demo-access">
    <div class="section-heading">
    <div><span class="eyebrow">MODULE INDÉPENDANT</span><h2>Accès aux espaces de démonstration</h2></div>
    <p>Sessions fictives disponibles uniquement sur localhost. Les rôles ont des autorisations séparées.</p>
    </div>
    <div class="demo-grid">
        <article class="card demo-card">
            <div class="card-icon">♡</div><h3>Espace patient</h3>
            <p>Consultez uniquement les données médicales associées à l’identifiant fictif sélectionné.</p>
        <?php if (demo_sessions_enabled()): ?>
            <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                <?= csrf_field() ?><input type="hidden" name="profile" value="patient">
                <label for="demo-user">Profil fictif</label>
                <select id="demo-user" name="user_id"><option value="9001">Patient de démonstration 9001</option><option value="9002">Patient de démonstration 9002</option></select>
                <button class="button button-primary" type="submit">Accéder à mon espace</button>
            </form>
        <?php else: ?>
            <p class="small-muted">La session de démonstration est désactivée hors de l’environnement local.</p>
        <?php endif; ?>
        </article>
    <article class="card demo-card" id="back-office-access">
        <div class="card-icon icon-purple">▤</div><h3>Back Office</h3>
        <p>Choisissez un rôle de démonstration. L’Admin technique ne peut pas consulter les données médicales.</p>
        <?php if (demo_sessions_enabled()): ?>
            <div class="demo-role-actions">
                <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                    <?= csrf_field() ?><input type="hidden" name="profile" value="admin">
                    <button class="button button-secondary" type="submit">Accéder au Back Office — Admin</button>
                </form>
                <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                    <?= csrf_field() ?><input type="hidden" name="profile" value="doctor">
                    <button class="button button-primary" type="submit">Accéder au Back Office — Médecin</button>
                </form>
            </div>
            <p class="small-muted role-explanation"><strong>Admin :</strong> tableau de bord technique uniquement. <strong>Médecin :</strong> gestion des fiches, ordonnances et statistiques médicales fictives.</p>
        <?php else: ?>
            <p class="small-muted">Les sessions Back Office de démonstration sont désactivées hors de l’environnement local. En production, connectez-vous via le module User.</p>
        <?php endif; ?>
        </article>
    </div>
    <div class="security-note"><strong>Confidentialité :</strong> le rôle Admin n’accorde aucun accès médical. La session médecin est un profil fictif et devra être remplacée par une autorisation professionnelle réelle à l’intégration.</div>
</section>
