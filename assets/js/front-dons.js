
/* Front Office : affichage de toutes les demandes de don */

(async () => {
  const filtres = document.getElementById('filtres');
  const liste = document.getElementById('liste');

  // Informations selon le statut de la demande
  const statutInfo = {
    en_attente: {
      label: 'En attente',
      classe: 'badge-attente',
      texte: 'Cette demande est en cours de traitement par l’administration.'
    },

    validee: {
      label: 'Validée',
      classe: 'badge-ok',
      texte: 'Cette demande a été validée par l’administration.'
    },

    rejetee: {
      label: 'Rejetée',
      classe: 'badge-rejetee',
      texte: 'Cette demande n’a pas été retenue.'
    }
  };

  try {

    // Afficher le titre des filtres
    filtres.innerHTML =
      '<span class="aide">Toutes les demandes</span>';

    // Récupérer les demandes depuis la base de données
    const { demandes } = await appel('dons');

    // Vérifier si des demandes existent
    if (!demandes || demandes.length === 0) {
      liste.innerHTML =
        '<p class="vide">Aucune demande de don pour le moment.</p>';
      return;
    }

    // Afficher chaque demande
    liste.innerHTML = demandes.map((d) => {

      // Récupérer les informations du statut
      const info = statutInfo[d.statut] || statutInfo.en_attente;

      // Formater la date
      const date = dateFr(d.date_creation);

      // Récupérer le nom
      const nom = esc(d.nom || 'Nom non renseigné');

      // Récupérer le groupe sanguin
      const typeSang = esc(d.type_sang || 'Non renseigné');

      // Récupérer la quantité
      const quantite = Number(d.quantite) || 0;

      // Préparer l'image si elle existe
      const image = d.statut === 'validee' && d.image
        ? `
          <img
            class="don-image"
            src="uploads/dons/${encodeURIComponent(d.image)}"
            alt="Image de la demande de don"
          >
        `
        : '';

      // Construire le contenu de chaque demande
      const contenu = `
        ${image}

        <div class="don-informations">

          <h2>
            <span class="sang">${typeSang}</span>
            Demande ${info.label.toLowerCase()}
          </h2>

          <p class="nom-demande">
            <strong>Nom :</strong> ${nom}
          </p>

          <p class="meta">
            ${pluriel(quantite, 'poche')} recherchée${quantite > 1 ? 's' : ''},
            demande du ${date}
          </p>

          <p>${info.texte}</p>

        </div>
      `;

      // Retourner la carte de la demande
      return `
        <article class="don don-statut">

          ${contenu}

          <span class="badge ${info.classe}">
            ${info.label}
          </span>

        </article>
      `;

    }).join('');

  } catch (e) {

    // Afficher les erreurs
    liste.innerHTML =
      `<p class="vide">${esc(e.message)}</p>`;

  }

})();
