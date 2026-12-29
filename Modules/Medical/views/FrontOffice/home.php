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
            <a class="button button-primary hero-access-link" href="#demo-access">
                Accéder à mon espace
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 4v15m-6-6 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        <?php else: ?>
            <a class="button button-primary hero-access-link" href="#demo-access">
                Accéder à mon espace
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 4v15m-6-6 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        <?php endif; ?>
    </div>
</section>
<section class="content-section access-panel" id="demo-access">
    <div class="access-heading">
        <h2>Choisissez votre espace</h2>
    </div>
    <div class="demo-grid">
        <article class="card demo-card">
            <div class="access-icon" aria-hidden="true">
                <svg width="40" height="40" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="13" r="7" stroke="currentColor" stroke-width="3"/><path d="M10 41v-4a14 14 0 0 1 28 0v4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </div>
            <h3>Espace patient</h3>
            <p>Consulter uniquement mes informations médicales.</p>
        <?php if (demo_sessions_enabled()): ?>
            <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                <?= csrf_field() ?><input type="hidden" name="profile" value="patient">
                <label for="demo-user">Compte de démonstration</label>
                <select id="demo-user" name="user_id"><option value="9001">Patient 9001</option><option value="9002">Patient 9002</option></select>
                <button class="button button-primary" type="submit">Accéder</button>
            </form>
        <?php else: ?>
            <p class="small-muted access-unavailable">Accès de démonstration disponible uniquement sur localhost.</p>
        <?php endif; ?>
        </article>
        <article class="card demo-card">
            <div class="access-icon" aria-hidden="true">
                <svg width="40" height="40" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 8v10a8 8 0 0 0 16 0V8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="12" cy="9" r="3" stroke="currentColor" stroke-width="3"/><circle cx="34" cy="9" r="3" stroke="currentColor" stroke-width="3"/><path d="M23 26v4a8 8 0 0 0 16 0v-4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="39" cy="23" r="3" stroke="currentColor" stroke-width="3"/></svg>
            </div>
            <h3>Espace médecin</h3>
            <p>Gérer les fiches médicales et les ordonnances.</p>
        <?php if (demo_sessions_enabled()): ?>
            <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                <?= csrf_field() ?><input type="hidden" name="profile" value="doctor">
                <button class="button button-primary" type="submit">Accéder</button>
            </form>
        <?php else: ?>
            <p class="small-muted access-unavailable">Accès de démonstration désactivé.</p>
        <?php endif; ?>
        </article>
        <article class="card demo-card" id="back-office-access">
            <div class="access-icon" aria-hidden="true">
                <svg width="40" height="40" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m24 5 15 7v10c0 10-6 17-15 21C15 39 9 32 9 22V12l15-7Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="m18 24 4 4 8-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h3>Espace administrateur</h3>
            <p>Gérer la plateforme sans accès aux données médicales.</p>
        <?php if (demo_sessions_enabled()): ?>
            <form method="post" action="<?= e(url('demo-login')) ?>" class="demo-form">
                <?= csrf_field() ?><input type="hidden" name="profile" value="admin">
                <button class="button button-primary" type="submit">Accéder</button>
            </form>
        <?php else: ?>
            <p class="small-muted access-unavailable">Accès de démonstration désactivé.</p>
        <?php endif; ?>
        </article>
    </div>
    <p class="demo-note">Les comptes proposés sont des comptes de démonstration.</p>
    <div class="security-note"><strong>Confidentialité :</strong> l’espace patient ne donne accès qu’aux données associées au compte. Les espaces médecin et administrateur utilisent des profils fictifs.</div>
</section>
