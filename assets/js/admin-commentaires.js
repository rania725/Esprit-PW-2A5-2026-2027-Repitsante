/* Back Office : modération des commentaires (jointure commentaire + article) */
(() => {
  const liste = document.getElementById('liste');
  const filtres = document.getElementById('filtres');
  let statut = new URLSearchParams(location.search).get('statut') || '';

  const FILTRES = [['', 'Tous'], ['en_attente', 'En attente'], ['valide', 'Validés'], ['rejete', 'Rejetés']];
  const ACTIONS = { valide: 'Valider', rejete: 'Rejeter', en_attente: 'Remettre en attente' };

  function afficherFiltres() {
    const isEmbedded = location.pathname.endsWith('/index.php');
    const baseHref = isEmbedded ? 'index.php?action=admin-commentaires-view' : 'commentaires.html';
    const sep = isEmbedded ? '&' : '?';
    filtres.innerHTML = FILTRES.map(([val, lib]) =>
      `<a href="${baseHref}${val ? sep + 'statut=' + val : ''}" data-filtre="${val}" ${val === statut ? 'aria-current="page"' : ''}>${lib}</a>`).join('');
  }

  async function charger() {
    afficherFiltres();
    try {
      const { commentaires } = await appel('admin_commentaires', { params: statut ? { statut } : {} });
      if (!commentaires.length) { liste.innerHTML = '<p class="vide">Aucun commentaire dans cette vue.</p>'; return; }
      liste.innerHTML = commentaires.map(c => `
        <div class="commentaire">
          <p class="meta"><strong>${esc(c.auteur)}</strong> sur « ${esc(c.article_titre)} », le ${dateFr(c.date_creation)}
            <span class="badge ${c.statut === 'valide' ? 'badge-ok' : ''}">${esc(c.statut.replace('_', ' '))}</span></p>
          <p>${nl2br(c.contenu)}</p>
          <div class="actions">
            ${Object.entries(ACTIONS).filter(([val]) => val !== c.statut).map(([val, lib]) =>
              `<button type="button" class="bouton bouton-sec" data-id="${c.id}" data-statut="${val}">${lib}</button>`).join('')}
            <button type="button" class="bouton bouton-danger" data-supprimer="${c.id}">Supprimer</button>
          </div>
        </div>`).join('');
    } catch (e) { liste.innerHTML = `<p class="vide">${esc(e.message)}</p>`; }
  }

  filtres.addEventListener('click', ev => {
    const a = ev.target.closest('[data-filtre]');
    if (!a) return;
    ev.preventDefault();
    statut = a.dataset.filtre;
    history.replaceState(null, '', a.getAttribute('href'));
    charger();
  });

  liste.addEventListener('click', async ev => {
    const bs = ev.target.closest('[data-statut]');
    const bd = ev.target.closest('[data-supprimer]');
    try {
      if (bs) {
        const r = await appel('admin_commentaire_statut', { methode: 'POST', corps: { id: Number(bs.dataset.id), statut: bs.dataset.statut } });
        afficherMessage(r.message);
      } else if (bd && confirm('Supprimer définitivement ce commentaire ?')) {
        const r = await appel('admin_commentaire_supprimer', { methode: 'POST', corps: { id: Number(bd.dataset.supprimer) } });
        afficherMessage(r.message);
      } else return;
      await charger();
    } catch (e) { afficherMessage(e.message, 'err'); }
  });

  charger();
})();
