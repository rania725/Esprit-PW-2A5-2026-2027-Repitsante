/**
 * assets/js/chatbot.js
 * Interface du chatbot : envoie la question à index.php?action=chatbot (AJAX) et affiche la réponse.
 * Le texte est inséré avec textContent (pas de HTML) pour éviter toute faille XSS.
 */
(function () {
  'use strict';
  var box = document.getElementById('chat-box');
  var btn = document.getElementById('chat-btn');
  if (!box || !btn) return;
  var log = document.getElementById('chat-log');
  var form = document.getElementById('chat-form');
  var input = document.getElementById('chat-input');

  function add(text, who, links) {
    var m = document.createElement('div');
    m.className = 'chat-m ' + who;
    m.textContent = text;
    (links || []).forEach(function (l) {
      if (typeof l.url !== 'string' || l.url.indexOf('index.php?') !== 0) return;   // liens internes uniquement
      var a = document.createElement('a');
      a.href = l.url;
      a.textContent = l.label;
      m.appendChild(a);
    });
    log.appendChild(m);
    log.scrollTop = log.scrollHeight;
  }

  function send(text) {
    text = text.trim();
    if (!text) return;
    add(text, 'me');
    var data = new FormData();
    data.append('message', text);
    data.append('csrf_token', box.getAttribute('data-csrf'));
    fetch(box.getAttribute('data-url'), { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { add(j.reply, 'bot', j.links); })
      .catch(function () { add("Désolé, une erreur est survenue. Réessayez.", 'bot'); });
  }

  btn.addEventListener('click', function () {
    box.classList.toggle('open');
    if (box.classList.contains('open') && !log.children.length) {
      add("Bonjour ! Je suis l'assistant Répit Santé. Comment puis-je vous aider ?", 'bot');
    }
    if (box.classList.contains('open')) input.focus();
  });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    send(input.value);
    input.value = '';
  });
  document.querySelectorAll('#chat-sug button').forEach(function (b) {
    b.addEventListener('click', function () { send(b.textContent); });
  });
})();
