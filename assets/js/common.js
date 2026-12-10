/* Outils communs : appels API, messages, validation de formulaires, accessibilité */
const API = document.body.dataset.api || 'api.php';
let jeton = null;

/* ---------- Utilitaires ---------- */
const ECHAPPE = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
function esc(t) { return String(t ?? '').replace(/[&<>"']/g, c => ECHAPPE[c]); }
function nl2br(t) { return esc(t).replace(/\n/g, '<br>'); }
function dateFr(d) { const [a, m, j] = String(d).slice(0, 10).split('-'); return `${j}/${m}/${a}`; }
function pluriel(n, mot) { return `${n} ${mot}${n > 1 ? 's' : ''}`; }

/* ---------- Appels à l'API ---------- */
async function appel(action, { methode = 'GET', params = {}, corps = null, formData = null } = {}) {
  const url = new URL(API, location.href);
  url.searchParams.set('action', action);
  Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));

  const options = { method: methode, headers: {}, credentials: 'same-origin' };
  if (methode === 'POST') {
    if (!jeton) {
      const u = new URL(API, location.href);
      u.searchParams.set('action', 'csrf');
      jeton = (await (await fetch(u, { credentials: 'same-origin' })).json()).token;
    }
    options.headers['X-CSRF-Token'] = jeton;
    if (formData) {
      options.body = formData; // multipart (envoi d'image) : le navigateur fixe le Content-Type
    } else {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(corps || {});
    }
  }
  const reponse = await fetch(url, options);
  const data = await reponse.json().catch(() => ({ message: 'Réponse invalide du serveur.' }));
  if (!reponse.ok) {
    const err = new Error(data.message || 'Une erreur est survenue.');
    err.erreurs = data.erreurs || {};
    throw err;
  }
  return data;
}

/* ---------- Messages ---------- */
function afficherMessage(msg, type = 'ok') {
  const z = document.getElementById('message');
  if (!z) return;
  z.className = `message message-${type}`;
  z.textContent = msg;
  z.hidden = false;
}
function memoriserMessage(msg, type = 'ok') {
  try { sessionStorage.setItem('flash', JSON.stringify({ msg, type })); } catch { /* indisponible */ }
}
function restaurerMessage() {
  try {
    const f = JSON.parse(sessionStorage.getItem('flash') || 'null');
    sessionStorage.removeItem('flash');
    if (f) afficherMessage(f.msg, f.type);
  } catch { /* rien à afficher */ }
}

/* ---------- Validation des formulaires (JS) ---------- */
function verifierChamp(champ) {
  const v = champ.value.trim();
  const nom = champ.dataset.nom || 'Ce champ';
  const min = champ.dataset.min ? parseInt(champ.dataset.min, 10) : 0;
  const max = champ.dataset.max ? parseInt(champ.dataset.max, 10) : Infinity;
  let msg = '';
  if (champ.required && v === '') msg = `${nom} est obligatoire.`;
  else if (v.length < min) msg = `${nom} doit contenir au moins ${min} caractères.`;
  else if (v.length > max) msg = `${nom} ne doit pas dépasser ${max} caractères.`;
  const zone = document.getElementById('err-' + champ.name);
  if (zone) zone.textContent = msg;
  champ.setAttribute('aria-invalid', msg ? 'true' : 'false');
  return msg === '';
}

/* Erreurs renvoyées par la validation PHP (même règles côté serveur). */
function afficherErreursServeur(form, erreurs) {
  Object.entries(erreurs).forEach(([nom, msg]) => {
    const zone = document.getElementById('err-' + nom);
    if (zone) zone.textContent = msg;
    form.elements[nom]?.setAttribute('aria-invalid', 'true');
  });
}

/* Branche la validation JS puis appelle onValide() si tout est correct. */
function preparerFormulaire(form, onValide, verifsSup = null) {
  const champs = [...form.querySelectorAll('input[type=text], textarea, select')];
  champs.forEach(c => {
    c.addEventListener('blur', () => verifierChamp(c));
    if (c.tagName === 'TEXTAREA' && c.dataset.max) {
      const compteur = document.getElementById('compteur-' + c.name);
      c.addEventListener('input', () => {
        if (compteur) compteur.textContent = `${c.value.length} / ${c.dataset.max} caractères`;
      });
    }
  });
  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    const invalides = champs.filter(c => !verifierChamp(c));
    const supOk = verifsSup ? verifsSup() : true;
    if (invalides.length) { invalides[0].focus(); return; }
    if (!supOk) return;
    try {
      await onValide();
    } catch (err) {
      if (err.erreurs && Object.keys(err.erreurs).length) afficherErreursServeur(form, err.erreurs);
      else afficherMessage(err.message, 'err');
    }
  });
}

/* ---------- Accessibilité : texte, contraste, lecture vocale ---------- */
document.addEventListener('DOMContentLoaded', () => {
  restaurerMessage();
  const menuToggle = document.querySelector('.menu-toggle');
  menuToggle?.addEventListener('click', () => {
    const menu = document.querySelector('.main-nav');
    const ouvert = menu?.classList.toggle('open') || false;
    menuToggle.setAttribute('aria-expanded', String(ouvert));
  });
  const racine = document.documentElement;
  const lire = (k, d) => { try { return localStorage.getItem(k) ?? d; } catch { return d; } };
  const ecrire = (k, v) => { try { localStorage.setItem(k, v); } catch { /* indisponible */ } };

  let taille = parseInt(lire('taille', '100'), 10);
  const appliquerTaille = () => { racine.style.fontSize = taille + '%'; ecrire('taille', taille); };
  appliquerTaille();
  document.getElementById('police-plus')?.addEventListener('click', () => { taille = Math.min(160, taille + 10); appliquerTaille(); });
  document.getElementById('police-moins')?.addEventListener('click', () => { taille = Math.max(80, taille - 10); appliquerTaille(); });

  const boutonContraste = document.getElementById('contraste');
  const appliquerContraste = actif => {
    racine.classList.toggle('contraste', actif);
    boutonContraste?.setAttribute('aria-pressed', String(actif));
    ecrire('contraste', actif ? '1' : '0');
  };
  appliquerContraste(lire('contraste', '0') === '1');
  boutonContraste?.addEventListener('click', () => appliquerContraste(!racine.classList.contains('contraste')));

  const boutonLecture = document.getElementById('lecture');
  if (boutonLecture) {
    if (!('speechSynthesis' in window)) boutonLecture.hidden = true;
    boutonLecture.addEventListener('click', () => {
      if (speechSynthesis.speaking) { speechSynthesis.cancel(); boutonLecture.setAttribute('aria-pressed', 'false'); return; }
      const voix = new SpeechSynthesisUtterance(document.querySelector('[data-lisible]').innerText);
      voix.lang = 'fr-FR';
      voix.onend = () => boutonLecture.setAttribute('aria-pressed', 'false');
      boutonLecture.setAttribute('aria-pressed', 'true');
      speechSynthesis.speak(voix);
    });
  }
});

/* ---------- Espace administration : accès réservé ---------- */
const nav = document.querySelector('.espace-back:not(.page-connexion) .admin-sidebar nav');
if (nav) {
  appel('admin_session').catch(() => location.replace('connexion.html'));
  nav.insertAdjacentHTML('beforeend', '<a href="connexion.html" id="deconnexion">↪ <span>Se déconnecter</span></a>');
  document.getElementById('deconnexion').addEventListener('click', async ev => {
    ev.preventDefault();
    await appel('deconnexion', { methode: 'POST' });
    location.href = 'connexion.html';
  });
}
