<?php /** Views/Layouts/chatbot.php — bulle du chatbot (affichée pour tout utilisateur connecté). */
if (!AuthController::isAuthenticated()) { return; } ?>
<button type="button" id="chat-btn" aria-label="Ouvrir l'assistant">&#128172;</button>
<div id="chat-box" data-csrf="<?= e(AuthController::csrfToken()) ?>" data-url="index.php?action=chatbot" role="dialog" aria-label="Assistant Répit Santé">
    <div class="chat-head">Assistant Répit Santé</div>
    <div class="chat-log" id="chat-log"></div>
    <div class="chat-sug" id="chat-sug">
        <button type="button">Créneaux libres</button>
        <button type="button">Médecins</button>
        <button type="button">Comment réserver ?</button>
        <button type="button">Horaires</button>
    </div>
    <form class="chat-form" id="chat-form" autocomplete="off">
        <input type="text" id="chat-input" maxlength="200" placeholder="Votre question...">
        <button type="submit">Envoyer</button>
    </form>
</div>
<script src="assets/js/chatbot.js" defer></script>
