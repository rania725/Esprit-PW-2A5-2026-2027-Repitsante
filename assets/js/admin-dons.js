/* Back Office : modération des demandes de don */
(() => {
  const liste = document.getElementById('liste');
  const filtres = document.getElementById('filtres');
  let statut = new URLSearchParams(location.search).get('statut') || '';

  const FILTRES = [['', 'Toutes'], ['en_attente', 'En attente'], ['validee', 'Validées'], ['rejetee', 'Rejetées']];
  const ACTIONS = { validee: 'Valider', rejetee: 'Rejeter', en_attente: 'Remettre en attente' };

  function afficherFiltres() {
    const isEmbedded = location.pathname.endsWith('/index.php');
    const baseHref = isEmbedded ? 'index.php?action=admin-dons-view' : 'dons.html';
    const sep = isEmbedded ? '&' : '?';
    filtres.innerHTML = FILTRES.map(([val, lib]) =>
      `<a href="${baseHref}${val ? sep + 'statut=' + val : ''}" data-filtre="${val}" ${val === statut ? 'aria-current="page"' : ''}>${lib}</a>`).join('');
  }

  async function charger() {
    afficherFiltres();
    try {
      const { demandes } = await appel('admin_dons', { params: statut ? { statut } : {} });
      if (!demandes.length) { liste.innerHTML = '<p class="vide">Aucune demande dans cette vue.</p>'; return; }
      liste.innerHTML = demandes.map(d => `
        <div class="don">
          ${d.image ? `<img class="don-image" src="${location.pathname.endsWith('/index.php') ? 'uploads/dons/' : '../uploads/dons/'}${encodeURIComponent(d.image)}" alt="Image jointe à la demande de ${esc(d.nom)}">` : ''}
          <div>
            <p class="meta"><span class="sang">${esc(d.type_sang)}</span><strong>${esc(d.nom)}</strong>, ${pluriel(Number(d.quantite), 'poche')}, le ${dateFr(d.date_creation)}
              <span class="badge ${d.statut === 'validee' ? 'badge-ok' : ''}">${esc(d.statut.replace('_', ' '))}</span></p>
            <div class="actions">
              ${Object.entries(ACTIONS).filter(([val]) => val !== d.statut).map(([val, lib]) =>
                `<button type="button" class="bouton bouton-sec" data-id="${d.id}" data-statut="${val}">${lib}</button>`).join('')}
              <button type="button" class="bouton bouton-danger" data-supprimer="${d.id}">Supprimer</button>
            </div>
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
        const r = await appel('admin_don_statut', { methode: 'POST', corps: { id: Number(bs.dataset.id), statut: bs.dataset.statut } });
        afficherMessage(r.message);
      } else if (bd && confirm('Supprimer définitivement cette demande et son image ?')) {
        const r = await appel('admin_don_supprimer', { methode: 'POST', corps: { id: Number(bd.dataset.supprimer) } });
        afficherMessage(r.message);
      } else return;
      await charger();
    } catch (e) { afficherMessage(e.message, 'err'); }
  });

  charger();
})();
