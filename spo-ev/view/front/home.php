<section class="hero-slider" aria-label="Présentation de Répit Santé" data-slider>
    <article class="hero-slide is-active" style="--hero-image:url('../images/care-team.jpg')">
        <div class="hero-content">
            <span class="eyebrow">UN PARCOURS MÉDICAL COORDONNÉ</span>
            <h1>La santé, <em>plus proche</em> de vous.</h1>
            <p>Un accompagnement humain qui simplifie votre parcours et rapproche patients, professionnels et établissements.</p>
            <div class="hero-actions"><a class="button button-pink" href="?page=public_events">Découvrir les événements <span>→</span></a><a class="button button-outline" href="#about">En savoir plus</a></div>
        </div>
    </article>
    <article class="hero-slide" style="--hero-image:url('../images/doctor-patient.jpg')">
        <div class="hero-content">
            <span class="eyebrow">À VOS CÔTÉS À CHAQUE ÉTAPE</span>
            <h2>Un lien de confiance, <em>à chaque rencontre.</em></h2>
            <p>Des équipes de soins mobilisées pour vous écouter, vous orienter et faciliter votre prise en charge.</p>
            <div class="hero-actions"><a class="button button-pink" href="#services">Nos services <span>→</span></a></div>
        </div>
    </article>
    <article class="hero-slide" style="--hero-image:url('../images/hospital-care.jpg')">
        <div class="hero-content">
            <span class="eyebrow">ENSEMBLE POUR MIEUX VOUS SOIGNER</span>
            <h2>Les bons soins, <em>au bon endroit.</em></h2>
            <p>Nous créons des passerelles entre les personnes, les professionnels et les structures de santé.</p>
            <div class="hero-actions"><a class="button button-pink" href="?page=public_sponsors">Nos partenaires <span>→</span></a></div>
        </div>
    </article>
    <div class="slider-controls">
        <button class="slider-arrow slider-prev" type="button" aria-label="Diapositive précédente">‹</button>
        <div class="slider-dots" aria-label="Choisir une diapositive">
            <button class="is-active" type="button" aria-label="Diapositive 1"></button>
            <button type="button" aria-label="Diapositive 2"></button>
            <button type="button" aria-label="Diapositive 3"></button>
        </div>
        <button class="slider-arrow slider-next" type="button" aria-label="Diapositive suivante">›</button>
    </div>
    <span class="sr-only" data-slider-status aria-live="polite">Diapositive 1 sur 3</span>
</section>

<section class="trust-strip" aria-label="Nos engagements">
    <div><span class="trust-icon">♡</span><span><strong>À l’écoute</strong><small>La personne au cœur du parcours</small></span></div>
    <div><span class="trust-icon">⌘</span><span><strong>Coordonnés</strong><small>Des professionnels qui collaborent</small></span></div>
    <div><span class="trust-icon">＋</span><span><strong>De proximité</strong><small>Des soins plus accessibles</small></span></div>
</section>

<section class="content-section about-section" id="about">
    <div class="section-photo"><img src="view/assets/images/care-team.jpg" alt="Professionnel de santé accompagnant une personne"></div>
    <div class="section-copy">
        <span class="eyebrow eyebrow-pink">À PROPOS</span>
        <h2>Un parcours de soins plus <em>simple et humain.</em></h2>
        <p>Répit Santé favorise la coordination entre les personnes accompagnées, les professionnels de santé et les établissements. Notre objectif : rendre chaque étape plus claire, plus fluide et plus proche de vos besoins.</p>
        <a class="text-link" href="?page=public_events">Découvrir nos événements <span>→</span></a>
    </div>
</section>

<section class="services-section" id="services">
    <div class="section-heading">
        <span class="eyebrow eyebrow-pink">NOS SERVICES</span>
        <h2>Un accompagnement qui fait le lien.</h2>
        <p>Des solutions pensées autour de la personne, et construites avec les acteurs de santé.</p>
    </div>
    <div class="service-grid">
        <article class="service-card"><span class="service-icon">♡</span><h3>Écouter et orienter</h3><p>Une présence attentive pour identifier les besoins et accompagner chaque personne vers les ressources adaptées.</p></article>
        <article class="service-card"><span class="service-icon">⌘</span><h3>Coordonner les soins</h3><p>Faciliter les échanges entre professionnels afin de rendre le parcours plus cohérent et plus lisible.</p></article>
        <article class="service-card"><span class="service-icon">＋</span><h3>Créer des rencontres</h3><p>Des événements et des partenariats qui rapprochent les équipes, les patients et les communautés.</p></article>
    </div>
</section>

<section class="journey-section" id="parcours">
    <div class="journey-copy"><span class="eyebrow">VOTRE PARCOURS</span><h2>À vos côtés, <em>pas à pas.</em></h2><p>Un parcours médical peut être complexe. Nous aidons à le rendre plus compréhensible en favorisant le dialogue et la continuité des soins.</p><a class="button button-white" href="?page=public_events">Voir les événements</a></div>
    <ol class="journey-steps">
        <li><span>01</span><div><h3>Vous écouter</h3><p>Comprendre votre situation et vos priorités.</p></div></li>
        <li><span>02</span><div><h3>Vous orienter</h3><p>Identifier les personnes et services adaptés.</p></div></li>
        <li><span>03</span><div><h3>Vous accompagner</h3><p>Rester à vos côtés tout au long du parcours.</p></div></li>
    </ol>
</section>

<section class="events-preview">
    <div class="section-heading section-heading-row"><div><span class="eyebrow eyebrow-pink">RENDEZ-VOUS</span><h2>Les prochains événements</h2></div><a class="text-link" href="?page=public_events">Tous les événements <span>→</span></a></div>
    <?php if (!$events): ?>
        <div class="empty-state"><span class="empty-state-icon">♡</span><p>De nouvelles rencontres seront bientôt annoncées.</p></div>
    <?php else: ?>
        <div class="event-preview-grid"><?php foreach ($events as $event): ?>
            <article class="event-preview-card">
                <?php if ($event['affiche']): ?><img src="<?= e($event['affiche']) ?>" alt="Affiche de <?= e($event['sujet']) ?>"><?php else: ?><div class="event-placeholder">RS</div><?php endif; ?>
                <div><span class="event-date"><?= e($event['date']) ?></span><h3><?= e($event['sujet']) ?></h3><p><?= e($event['type']) ?> · <?= $event['en_ligne'] ? 'En ligne' : 'En présentiel' ?></p><a class="text-link" href="?page=public_event_show&amp;id=<?= (int) $event['idE'] ?>">En savoir plus <span>→</span></a></div>
            </article>
        <?php endforeach; ?></div>
    <?php endif; ?>
</section>

<section class="contact-cta" id="contact-cta">
    <div><span class="eyebrow">RESTONS EN CONTACT</span><h2>Construisons ensemble un parcours de santé plus serein.</h2></div>
    <a class="button button-pink" href="mailto:contact@repitsante.example">Nous contacter <span>→</span></a>
</section>
<p class="photo-credit">Photographies via Unsplash :
    <a href="https://unsplash.com/photos/doctor-talking-to-patient-in-clinic-tl447mekwuQ" target="_blank" rel="noopener noreferrer">consultation</a>,
    <a href="https://unsplash.com/photos/doctor-talking-to-hospital-patient-DK--4VWK1tw" target="_blank" rel="noopener noreferrer">soins à l’hôpital</a> et
    <a href="https://unsplash.com/photos/a-hospital-room-with-a-bed-and-a-desk-_fdWqec7VRo" target="_blank" rel="noopener noreferrer">chambre d’hôpital</a>.
</p>
