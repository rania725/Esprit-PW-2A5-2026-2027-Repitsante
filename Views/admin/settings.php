<section class="panel admin-form" aria-labelledby="settings-heading">
    <h2 class="panel-heading" id="settings-heading"><?php $icon('settings'); ?> Sécurité et configuration</h2>
    <p>Les paramètres ci-dessous décrivent la configuration active de l’application. Les secrets API et SMTP sont fournis uniquement par variables d’environnement et ne sont jamais affichés ici.</p>
    <dl class="profile-data">
        <div><dt>Protection CSRF</dt><dd>Activée sur les formulaires de modification</dd></div>
        <div><dt>Stockage des mots de passe</dt><dd>Hachage sécurisé PHP</dd></div>
        <div><dt>Session</dt><dd>Cookie HTTPOnly, SameSite=Lax et expiration après 30 minutes d’inactivité</dd></div>
        <div><dt>Envoi e-mail OTP</dt><dd><?= getenv('REPIT_MAIL_FROM') ? 'Expéditeur configuré' : 'À configurer dans XAMPP' ?></dd></div>
        <div><dt>Envoi SMS OTP</dt><dd><?= getenv('TWILIO_ACCOUNT_SID') && getenv('TWILIO_AUTH_TOKEN') ? 'Identifiants Twilio présents' : 'Non configuré' ?></dd></div>
    </dl>
    <div class="button-row"><a class="button" href="<?= e(url('admin-profile')) ?>">Profil administrateur</a><a class="button button-outline" href="<?= e(url('admin')) ?>">Retour au tableau de bord</a></div>
</section>
