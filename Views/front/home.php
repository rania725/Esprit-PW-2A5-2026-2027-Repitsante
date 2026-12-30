<section class="home-hero" id="home-top" aria-labelledby="home-title">
    <div class="home-slides" aria-hidden="true">
        <img class="home-slide is-active" data-home-slide src="<?= e(assetUrl('Views/assets/images/home/consultation-medicale.jpg')) ?>" alt="" width="1600" height="1000" fetchpriority="high">
        <img class="home-slide" data-home-slide src="<?= e(assetUrl('Views/assets/images/home/equipe-medicale.jpg')) ?>" alt="" width="1600" height="1000">
        <img class="home-slide" data-home-slide src="<?= e(assetUrl('Views/assets/images/home/accompagnement-patient.jpg')) ?>" alt="" width="1600" height="1067">
        <img class="home-slide" data-home-slide src="<?= e(assetUrl('Views/assets/images/home/interieur-hopital.jpg')) ?>" alt="" width="1600" height="1067">
    </div>
    <div class="home-hero-content">
        <div class="home-hero-copy">
            <p class="home-eyebrow">Répit Santé · Coordination des soins</p>
            <h1 id="home-title">Un parcours médical coordonné, moins de déplacements</h1>
            <p class="home-hero-description">Répit Santé aide à regrouper les analyses, les examens et les consultations quand un patient doit se déplacer jusqu’à Tunis.</p>
            <div class="button-row home-hero-actions">
                <?php if (isset($account)): ?>
                    <a class="button" href="<?= e(url(match ($account->getRole()) {
                        'admin' => 'admin',
                        'medecin' => 'medical',
                        'responsable_service' => 'service-space',
                        default => 'dashboard',
                    })) ?>">Accéder à mon espace</a>
                <?php else: ?>
                    <a class="button" href="<?= e(url('login')) ?>">Accéder à mon espace</a>
                    <a class="button button-outline" href="<?= e(url('register')) ?>">Créer un compte</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="home-slider-controls" data-home-slider-controls hidden>
        <button class="home-slider-arrow" type="button" data-home-prev aria-label="Photographie précédente">‹</button>
        <div class="home-slider-dots" role="group" aria-label="Choisir une photographie">
            <button type="button" data-home-dot="0" aria-label="Afficher la photographie 1" aria-pressed="true"></button>
            <button type="button" data-home-dot="1" aria-label="Afficher la photographie 2" aria-pressed="false"></button>
            <button type="button" data-home-dot="2" aria-label="Afficher la photographie 3" aria-pressed="false"></button>
            <button type="button" data-home-dot="3" aria-label="Afficher la photographie 4" aria-pressed="false"></button>
        </div>
        <button class="home-slider-arrow" type="button" data-home-next aria-label="Photographie suivante">›</button>
    </div>
</section>

<section class="home-section home-about home-reveal" id="about" aria-labelledby="about-title">
    <div class="home-about-photo">
        <img src="<?= e(assetUrl('Views/assets/images/home/consultation-section.jpg')) ?>" alt="Une médecin accompagne une patiente pendant une consultation" width="1200" height="1500" loading="lazy">
        <span>Un accompagnement humain à chaque étape</span>
    </div>
    <div class="home-section-copy">
        <p class="home-eyebrow">À propos de Répit Santé</p>
        <h2 id="about-title">Chaque étape de votre parcours compte.</h2>
        <p>Quand plusieurs rendez-vous sont nécessaires, leur organisation peut devenir une source de stress. Répit Santé aide les patients à mieux préparer leurs déplacements et à garder les informations utiles à portée de main.</p>
        <div class="home-about-card">
            <span class="home-about-icon" aria-hidden="true">+</span>
            <div>
                <h3>Les soins, mieux coordonnés</h3>
                <p>Une meilleure visibilité sur les rendez-vous, les examens et les prochaines étapes du parcours médical.</p>
            </div>
        </div>
    </div>
</section>

<section class="home-services home-reveal" id="services" aria-labelledby="services-title">
    <div class="home-section-heading">
        <p class="home-eyebrow">Répit Santé vous accompagne</p>
        <h2 id="services-title">Des services pensés autour du patient</h2>
        <p>Les informations utiles réunies pour avancer plus sereinement dans son parcours de soins.</p>
    </div>
    <div class="home-service-grid">
        <article class="home-service-card">
            <span class="home-service-icon" aria-hidden="true">01</span>
            <h3>Rendez-vous coordonnés</h3>
            <p>Retrouvez les étapes clés et organisez les consultations et examens nécessaires.</p>
        </article>
        <article class="home-service-card">
            <span class="home-service-icon" aria-hidden="true">02</span>
            <h3>Suivi du parcours</h3>
            <p>Gardez une vue d’ensemble sur l’avancement des démarches médicales.</p>
        </article>
        <article class="home-service-card">
            <span class="home-service-icon" aria-hidden="true">03</span>
            <h3>Échanges simplifiés</h3>
            <p>Retrouvez un espace dédié pour échanger et rester informé.</p>
        </article>
    </div>
</section>

<section class="home-how home-reveal" id="parcours" aria-labelledby="how-title">
    <div class="home-section-heading">
        <p class="home-eyebrow">Un parcours plus clair</p>
        <h2 id="how-title">Comment ça marche ?</h2>
        <p>Quelques étapes simples pour retrouver les informations importantes et avancer sereinement.</p>
    </div>
    <ol class="home-steps">
        <li>
            <span>01</span>
            <h3>Créez votre espace</h3>
            <p>Inscrivez-vous pour retrouver votre espace Répit Santé.</p>
        </li>
        <li>
            <span>02</span>
            <h3>Préparez vos étapes</h3>
            <p>Rassemblez les informations utiles à vos consultations et examens.</p>
        </li>
        <li>
            <span>03</span>
            <h3>Restez en lien</h3>
            <p>Retrouvez vos échanges et les informations liées à votre parcours.</p>
        </li>
    </ol>
</section>

<section class="home-benefits home-reveal" id="avantages" aria-labelledby="benefits-title">
    <div class="home-section-heading">
        <p class="home-eyebrow">Les avantages</p>
        <h2 id="benefits-title">Moins de stress, plus de repères</h2>
    </div>
    <div class="home-benefit-grid">
        <article><span aria-hidden="true">01</span><h3>Moins de déplacements</h3><p>Une meilleure préparation aide à regrouper les étapes nécessaires à votre parcours.</p></article>
        <article><span aria-hidden="true">02</span><h3>Des informations accessibles</h3><p>Retrouvez plus facilement les éléments importants pour vos démarches de santé.</p></article>
        <article><span aria-hidden="true">03</span><h3>Un suivi plus serein</h3><p>Gardez une vue d’ensemble et avancez à votre rythme.</p></article>
    </div>
</section>

<section class="home-services home-reveal" id="services-integres" aria-labelledby="modules-title" style="padding-top:24px;">
    <div class="home-section-heading">
        <p class="home-eyebrow">Écosystème Répit Santé</p>
        <h2 id="modules-title">Tous nos services sur une seule plateforme</h2>
        <p>Accédez directement aux modules intégrés : rendez-vous, fiches médicales, réclamations, événements, articles et dons de sang.</p>
    </div>
    <div class="home-service-grid">
        <a class="home-service-card" href="<?= e(url('accueil')) ?>" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">01</span>
            <h3>Rendez-vous &amp; Créneaux</h3>
            <p>Consultez le calendrier, choisissez un médecin et réservez votre créneau en ligne.</p>
        </a>
        <a class="home-service-card" href="<?= e(url('my-record')) ?>" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">02</span>
            <h3>Fiches &amp; Ordonnances</h3>
            <p>Accès sécurisé à votre dossier médical, téléchargement PDF et suivi coordonné.</p>
        </a>
        <a class="home-service-card" href="Modules/ActivitiesComplaints/views/FrontOffice/messages.php" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">03</span>
            <h3>Réclamations &amp; Suivi</h3>
            <p>Suivi des demandes, notifications temps réel, dictée vocale et messages vocaux.</p>
        </a>
        <a class="home-service-card" href="Modules/SponsorsEvents/index.php?page=public_events" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">04</span>
            <h3>Événements &amp; Sponsors</h3>
            <p>Découvrez nos événements santé et les partenaires engagés à nos côtés.</p>
        </a>
        <a class="home-service-card" href="index.html" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">05</span>
            <h3>Articles &amp; Conseils</h3>
            <p>Ressources validées et espace de commentaires modéré pour s’informer sereinement.</p>
        </a>
        <a class="home-service-card" href="dons.html" style="text-decoration:none;color:inherit;">
            <span class="home-service-icon" aria-hidden="true">06</span>
            <h3>Dons de sang</h3>
            <p>Consultez les demandes validées et déposez ou suivez votre demande solidaire.</p>
        </a>
    </div>
</section>

<section class="home-contact home-reveal" id="contact" aria-labelledby="contact-title">
    <div>
        <p class="home-eyebrow">À vos côtés</p>
        <h2 id="contact-title">Prêt à mieux organiser votre parcours de soins ?</h2>
        <p>Connectez-vous à votre espace Répit Santé pour retrouver les informations qui vous accompagnent.</p>
    </div>
    <div class="button-row">
        <?php if (isset($account)): ?>
            <a class="button" href="<?= e(url(match ($account->getRole()) { 'admin' => 'admin', 'medecin' => 'medical', 'responsable_service' => 'service-space', default => 'dashboard' })) ?>">Accéder à mon espace</a>
        <?php else: ?>
            <a class="button" href="<?= e(url('register')) ?>">Créer un compte</a>
        <?php endif; ?>
    </div>
</section>
