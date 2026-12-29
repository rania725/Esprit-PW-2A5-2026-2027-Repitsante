/* Front Office : un article, ses commentaires, ajout / modification / suppression */
(() => {
  const id = new URLSearchParams(location.search).get('id');
  const zoneArticle = document.getElementById('article');
  const zoneComs = document.getElementById('commentaires');
  const sectionForm = document.getElementById('commenter');
  const form = document.getElementById('form-commentaire');

  function afficherCommentaires(d) {
    const cartes = d.commentaires.map(c => {
      const mien = d.mes.includes(Number(c.id));
      return `
      <div class="commentaire">
        <p class="meta"><strong>${esc(c.auteur)}</strong>, le ${dateFr(c.date_creation)}
          ${c.statut === 'en_attente' ? '<span class="badge">En attente de validation</span>' : ''}</p>
        <p>${nl2br(c.contenu)}</p>
        ${mien ? `<div class="actions">
          <a class="bouton bouton-sec" href="${location.pathname.endsWith('/index.php') ? 'index.php?action=commentaire-edit-view&id=' : 'commentaire-edit.html?id='}${c.id}">Modifier</a>
          <button type="button" class="bouton bouton-danger" data-supprimer="${c.id}">Supprimer</button>
        </div>` : ''}
      </div>`;
    }).join('');
    zoneComs.innerHTML = `<h2 id="titre-commentaires">Commentaires (${d.commentaires.length})</h2>` +
      (cartes || '<p class="vide">Aucun commentaire pour l’instant. Lancez la conversation ci-dessous.</p>');
  }

  async function charger() {
    try {
      const d = await appel('article', { params: { id } });
      const a = d.article;
      document.title = `${a.titre} | Santé et bien-être inclusif`;
      zoneArticle.innerHTML = `
        <h1>${esc(a.titre)}</h1>
        <p class="meta">${esc(a.categorie)}, ${dateFr(a.date_creation)}, ${d.temps} min de lecture</p>
        <div class="texte">${nl2br(a.contenu)}</div>`;
      afficherCommentaires(d);
      sectionForm.hidden = false;
    } catch (e) {
      zoneArticle.innerHTML = `<p class="vide">${esc(e.message)}</p>`;
    }
  }

  zoneComs.addEventListener('click', async ev => {
    const bouton = ev.target.closest('[data-supprimer]');
    if (!bouton || !confirm('Supprimer votre commentaire ?')) return;
    try {
      const r = await appel('commentaire_supprimer', { methode: 'POST', corps: { id: Number(bouton.dataset.supprimer) } });
      afficherMessage(r.message);
      await charger();
    } catch (e) { afficherMessage(e.message, 'err'); }
  });

  preparerFormulaire(form, async () => {
    const r = await appel('commentaire_creer', {
      methode: 'POST',
      corps: { article_id: Number(id), auteur: form.elements.auteur.value, contenu: form.elements.contenu.value },
    });
    form.reset();
    form.elements.contenu.dispatchEvent(new Event('input'));
    afficherMessage(r.message);
    await charger();
    zoneComs.scrollIntoView();
  });

  charger();
})();
