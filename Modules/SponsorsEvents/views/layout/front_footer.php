</main>
<footer class="front-footer" id="contact">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="?page=home"><img src="views/assets/img/repit-sante.png" alt="Répit Santé"></a>
            <p>Un parcours médical coordonné, moins de déplacements.</p>
        </div>
        <div>
            <h2>Explorer</h2>
            <a href="?page=public_events">Événements</a>
            <a href="?page=public_sponsors">Nos partenaires</a>
            <a href="?page=home#about">À propos</a>
        </div>
        <div>
            <h2>Contact</h2>
            <p>Une question sur un événement ou un partenariat&nbsp;?</p>
            <a class="footer-contact" href="mailto:contact@repitsante.example">Nous écrire</a>
        </div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> Répit Santé</span><span>Un accompagnement humain et coordonné</span></div>
</footer>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>
