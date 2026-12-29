/* Back Office : liste et suppression des articles */
(() => {
  const liste = document.getElementById('liste');

  async function charger() {
    try {
      const data = await appel('admin_articles');
      if (!Array.isArray(data.articles)) throw new Error('Réponse invalide de l’API articles.');
      const { articles } = data;
      const total = articles.length;
      const publies = articles.filter(a => a.statut === 'publie').length;
      const attente = articles.reduce((somme, article) => somme + Number(article.nb_attente || 0), 0);
      document.getElementById('stat-articles').textContent = total;
      document.getElementById('stat-publies').textContent = publies;
      document.getElementById('stat-attente').textContent = attente;
      if (!articles.length) { liste.innerHTML = '<p class="vide">Aucun article. Créez le premier.</p>'; return; }
      liste.innerHTML = `<div class="tableau-defil"><table>
        <caption class="visuel-cache">Liste des articles</caption>
        <thead><tr><th scope="col">Titre</th><th scope="col">Catégorie</th><th scope="col">Statut</th>
          <th scope="col">Commentaires</th><th scope="col">Actions</th></tr></thead>
        <tbody>${articles.map(a => `
          <tr>
            <td>${esc(a.titre)}</td>
            <td>${esc(a.categorie)}</td>
            <td><span class="badge ${a.statut === 'publie' ? 'badge-ok' : ''}">${a.statut === 'publie' ? 'Publié' : 'Brouillon'}</span></td>
            <td>${a.nb_total}${Number(a.nb_attente) ? ` (${a.nb_attente} en attente)` : ''}</td>
            <td class="actions">
              <a class="bouton bouton-sec" href="article-form.html?id=${a.id}">Modifier</a>
              <button type="button" class="bouton bouton-danger" data-supprimer="${a.id}" data-nb="${a.nb_total}">Supprimer</button>
            </td>
          </tr>`).join('')}</tbody></table></div>`;
    } catch (e) { liste.innerHTML = `<p class="vide">${esc(e.message)}</p>`; }
  }

  liste.addEventListener('click', async ev => {
    const b = ev.target.closest('[data-supprimer]');
    if (!b || !confirm(`Supprimer cet article et ses ${b.dataset.nb} commentaire(s) ?`)) return;
    try {
      const r = await appel('admin_article_supprimer', { methode: 'POST', corps: { id: Number(b.dataset.supprimer) } });
      afficherMessage(r.message);
      await charger();
    } catch (e) { afficherMessage(e.message, 'err'); }
  });

  charger();
})();
