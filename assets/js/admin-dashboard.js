/* Indicateurs du tableau de bord : lecture des listes existantes, sans modifier les données. */
(async () => {
  const set = (key, value) => { const el = document.querySelector(`[data-stat=\"${key}\"]`); if (el) el.textContent = value; };
  try {
    const [a, d, c] = await Promise.all([appel('admin_articles'), appel('admin_dons'), appel('admin_commentaires', { params: { statut: 'en_attente' } })]);
    set('articles', a.articles.length);
    set('dons', d.demandes.length);
    set('commentaires', c.commentaires.length);
  } catch (_) { /* La page de connexion ou le message API gère l'accès refusé. */ }
})();
