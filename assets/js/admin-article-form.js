/* Back Office : créer ou modifier un article */
(async () => {
  const id = Number(new URLSearchParams(location.search).get('id')) || null;
  const form = document.getElementById('form-article');

  try {
    const { categories } = await appel('categories');
    form.elements.categorie.insertAdjacentHTML('beforeend',
      categories.map(c => `<option>${esc(c)}</option>`).join(''));

    if (id) {
      const { article } = await appel('admin_article', { params: { id } });
      document.getElementById('titre-page').textContent = 'Modifier l’article';
      ['titre', 'categorie', 'contenu', 'statut'].forEach(n => { form.elements[n].value = article[n]; });
    }
  } catch (e) {
    afficherMessage(e.message, 'err');
    form.hidden = true;
    return;
  }

  preparerFormulaire(form, async () => {
    const corps = { id };
    ['titre', 'categorie', 'contenu', 'statut'].forEach(n => { corps[n] = form.elements[n].value; });
    const r = await appel('admin_article_enregistrer', { methode: 'POST', corps });
    memoriserMessage(r.message);
    location.href = location.pathname.endsWith('/index.php') ? 'index.php?action=admin-articles-view' : 'index.html';
  });
})();
