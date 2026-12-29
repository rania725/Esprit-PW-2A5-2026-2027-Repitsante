/**
 * Assistant Répit Santé — Chatbot unifié moderne (RDV + dons + articles + événements + activités).
 * Texte inséré via textContent (protection XSS).
 */
(function () {
  'use strict';
  var box = document.getElementById('chat-box');
  var btn = document.getElementById('chat-btn');
  if (!box || !btn) return;
  box.removeAttribute('hidden'); // Assure que .open contrôle toujours l'affichage

  var log = document.getElementById('chat-log');
  var form = document.getElementById('chat-form');
  var input = document.getElementById('chat-input');
  var closeBtn = document.getElementById('chat-close');
  var clearBtn = document.getElementById('chat-clear');

  var apiBase = box.getAttribute('data-api-base') || '';

  function add(text, who, links) {
    var m = document.createElement('div');
    m.className = 'chat-m ' + who;
    m.textContent = text;
    (links || []).forEach(function (l) {
      if (typeof l.url !== 'string' || (l.url.indexOf('index.php?') !== 0 && l.url.indexOf('Modules/') !== 0)) return;
      var a = document.createElement('a');
      a.href = apiBase + l.url;
      a.textContent = l.label;
      m.appendChild(a);
    });
    log.appendChild(m);
    log.scrollTop = log.scrollHeight;
    return m;
  }

  function showWelcome() {
    if (!log.children.length) {
      add("Bonjour 👋 Je suis l’assistant Répit Santé. Posez-moi une question sur les rendez-vous, créneaux, médecins, dons de sang, articles ou événements !", 'bot');
    }
  }

  function toggleBox(forceState) {
    var shouldOpen = typeof forceState === 'boolean' ? forceState : !box.classList.contains('open');
    box.classList.toggle('open', shouldOpen);
    if (shouldOpen) {
      showWelcome();
      if (input) input.focus();
    }
  }

  function send(text) {
    text = (text || '').trim();
    if (!text) return;
    add(text, 'me');
    var loading = add('Réflexion en cours…', 'bot');

    var lower = text.toLowerCase();
    var useGlobalApi = /(don|sang|groupe|article|conseil|événement|evenement|sponsor|activité|activite|réclamation|reclamation|fiche|ordonnance)/.test(lower);

    if (useGlobalApi) {
      fetch(apiBase + 'api.php?action=csrf', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (c) {
          return fetch(apiBase + 'api.php?action=chatbot', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': c.token || '' },
            body: JSON.stringify({ message: text }),
          });
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          loading.remove();
          add(j.reply || j.message || "Je n’ai pas pu traiter cette demande.", 'bot');
        })
        .catch(function () {
          loading.remove();
          add("Désolé, une erreur réseau est survenue. Réessayez.", 'bot');
        });
      return;
    }

    var data = new FormData();
    data.append('message', text);
    data.append('csrf_token', box.getAttribute('data-csrf') || '');
    fetch(box.getAttribute('data-url') || 'index.php?action=chatbot', {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        loading.remove();
        add(j.reply || "Désolé, je n’ai pas compris votre demande.", 'bot', j.links);
      })
      .catch(function () {
        loading.remove();
        add("Désolé, une erreur est survenue. Réessayez.", 'bot');
      });
  }

  btn.addEventListener('click', function () { toggleBox(); });
  if (closeBtn) closeBtn.addEventListener('click', function () { toggleBox(false); });
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      log.innerHTML = '';
      showWelcome();
    });
  }
  if (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      send(input.value);
      input.value = '';
    });
  }
  document.querySelectorAll('#chat-sug button').forEach(function (b) {
    b.addEventListener('click', function () { send(b.textContent); });
  });
  document.querySelectorAll('[data-open-chatbot]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      ev.preventDefault();
      toggleBox(true);
    });
  });
})();
