/* Front Office : liste des articles publiés */
(async () => {
  const filtres = document.getElementById('filtres');
  const liste = document.getElementById('liste');
  const categorie = new URLSearchParams(location.search).get('categorie') || '';

  const isEmb = location.pathname.endsWith('/index.php');
  const lien = (cat, libelle) =>
    `<a href="${isEmb ? 'index.php?action=articles-view' : 'index.html'}${cat ? (isEmb ? '&' : '?') + 'categorie=' + encodeURIComponent(cat) : ''}" ${cat === categorie ? 'aria-current="page"' : ''}>${esc(libelle)}</a>`;

  try {
    const { categories } = await appel('categories');
    filtres.innerHTML = lien('', 'Toutes') + categories.map(c => lien(c, c)).join('');

    const { articles } = await appel('articles', { params: categorie ? { categorie } : {} });
    if (!articles.length) {
      liste.innerHTML = '<p class="vide">Aucun article publié dans cette catégorie pour le moment.</p>';
      return;
    }
    liste.innerHTML = articles.map(a => `
      <article class="resume">
        <h2><a href="${location.pathname.endsWith('/index.php') ? 'index.php?action=article-view&id=' : 'article.html?id='}${a.id}">${esc(a.titre)}</a></h2>
        <p class="meta">${esc(a.categorie)}, publié le ${dateFr(a.date_creation)},
          ${a.temps_lecture} min de lecture, ${pluriel(Number(a.nb_valides), 'commentaire')}</p>
        <p>${esc(a.extrait)}</p>
      </article>`).join('');
  } catch (e) {
    liste.innerHTML = `<p class="vide">${esc(e.message)}</p>`;
  }
})();
