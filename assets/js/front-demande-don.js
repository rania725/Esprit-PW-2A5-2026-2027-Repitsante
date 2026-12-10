
/* Front Office : formulaire de demande de don */

(async () => {

  const form = document.getElementById('form-don');
  const apercu = document.getElementById('apercu');

  const TAILLE_MAX = 2 * 1024 * 1024;
  const FORMATS = ['image/jpeg', 'image/png', 'image/webp'];

  let quantiteMax = 10;

  // Charger les options depuis la base de données
  try {

    const o = await appel('don_options');

    quantiteMax = o.quantite_max;

    form.elements.type_sang.insertAdjacentHTML(
      'beforeend',
      o.types_sang.map(t => `<option>${esc(t)}</option>`).join('')
    );

  } catch (e) {

    afficherMessage(e.message, 'err');
    form.hidden = true;
    return;

  }

  // CONTROLE DE SAISIE DU NOM
  function verifierNom() {

    const nom = form.elements.nom;
    const valeur = nom.value.trim();

    let msg = '';

    if (valeur === '') {

      msg = 'Le nom est obligatoire.';

    } else if (valeur.length < 2) {

      msg = 'Le nom doit contenir au moins 2 caractères.';

    } else if (valeur.length > 80) {

      msg = 'Le nom ne doit pas dépasser 80 caractères.';

    } else if (!/^[\p{L}\s'-]+$/u.test(valeur)) {

      msg = 'Le nom doit contenir uniquement des lettres, espaces, apostrophes ou tirets.';

    }

    document.getElementById('err-nom').textContent = msg;

    nom.setAttribute('aria-invalid', msg ? 'true' : 'false');

    return msg === '';

  }

  // Vérifier le nom pendant la saisie
  form.elements.nom.addEventListener('input', verifierNom);

  // Vérifier le nom quand on quitte le champ
  form.elements.nom.addEventListener('blur', verifierNom);


  // CONTROLE DE SAISIE DE LA QUANTITE ET DE L'IMAGE
  function verifierSup() {

    let ok = true;

    // Vérification de la quantité
    const q = form.elements.quantite;
    const n = Number(q.value);

    let msg = '';

    if (q.value.trim() === '') {

      msg = 'La quantité est obligatoire.';

    } else if (
      !Number.isInteger(n) ||
      n < 1 ||
      n > quantiteMax
    ) {

      msg = `La quantité doit être un nombre entier entre 1 et ${quantiteMax}.`;

    }

    document.getElementById('err-quantite').textContent = msg;

    q.setAttribute('aria-invalid', msg ? 'true' : 'false');

    if (msg) {
      ok = false;
    }


    // Vérification de l'image
    const f = form.elements.image.files[0];

    let msgImg = '';

    if (f && !FORMATS.includes(f.type)) {

      msgImg = 'Format accepté : JPG, PNG ou WebP.';

    } else if (f && f.size > TAILLE_MAX) {

      msgImg = 'L’image ne doit pas dépasser 2 Mo.';

    }

    document.getElementById('err-image').textContent = msgImg;

    form.elements.image.setAttribute(
      'aria-invalid',
      msgImg ? 'true' : 'false'
    );

    if (msgImg) {
      ok = false;
    }

    return ok;

  }


  // Vérifier la quantité quand on quitte le champ
  form.elements.quantite.addEventListener('blur', verifierSup);


  // Aperçu et vérification de l'image
  form.elements.image.addEventListener('change', () => {

    const f = form.elements.image.files[0];

    if (apercu.src) {
      URL.revokeObjectURL(apercu.src);
    }

    if (f && FORMATS.includes(f.type)) {

      apercu.src = URL.createObjectURL(f);
      apercu.hidden = false;

    } else {

      apercu.removeAttribute('src');
      apercu.hidden = true;

    }

    verifierSup();

  });


  // ENVOI DU FORMULAIRE
  preparerFormulaire(form, async () => {

    // Vérifier encore le nom avant l'envoi
    if (!verifierNom()) {
      form.elements.nom.focus();
      return;
    }

    const fd = new FormData();

    // Ajouter les informations du formulaire
    ['nom', 'type_sang', 'quantite'].forEach(n => {

      fd.append(n, form.elements[n].value.trim());

    });

    // Ajouter l'image si elle existe
    const f = form.elements.image.files[0];

    if (f) {
      fd.append('image', f);
    }

    // Envoyer les données à l'API
    const r = await appel('don_creer', {
      methode: 'POST',
      formData: fd
    });

    memoriserMessage(r.message);

    // Redirection vers les dons
    location.href = 'dons.html';

  }, verifierSup);

})();
