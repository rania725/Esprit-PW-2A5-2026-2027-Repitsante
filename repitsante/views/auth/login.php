<?php /** views/auth/login.php — Attend : $errors */ ?>
<div class="card narrow">
    <h1>Connexion</h1>
    <p class="muted">Accédez à votre parcours de soins.</p>
    <?php showErrors($errors); ?>
    <form method="POST" action="index.php?action=login" data-validate novalidate>
        <?= csrfField() ?>
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" data-label="L'email" required autocomplete="email">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" data-label="Le mot de passe" required autocomplete="current-password">
        <div class="form-actions"><button type="submit" class="btn">Se connecter</button></div>
    </form>
</div>
