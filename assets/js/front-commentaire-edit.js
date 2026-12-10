/* Front Office : modifier son propre commentaire */
(async () => {
  const id = Number(new URLSearchParams(location.search).get('id'));
  const form = document.getElementById('form-edit');
  let articleId = null;

  try {
    const { commentaire } = await appel('commentaire', { params: { id } });
    articleId = commentaire.article_id;
    form.elements.auteur.value = commentaire.auteur;
    form.elements.contenu.value = commentaire.contenu;
    form.elements.contenu.dispatchEvent(new Event('input'));
    document.getElementById('annuler').href = `article.html?id=${articleId}`;
  } catch (e) {
    afficherMessage(e.message, 'err');
    form.hidden = true;
    return;
  }

  preparerFormulaire(form, async () => {
    const r = await appel('commentaire_modifier', {
      methode: 'POST',
      corps: { id, auteur: form.elements.auteur.value, contenu: form.elements.contenu.value },
    });
    memoriserMessage(r.message);
    location.href = `article.html?id=${r.article_id}`;
  });
})();
