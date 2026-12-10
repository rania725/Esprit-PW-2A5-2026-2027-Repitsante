/* Back Office : connexion */
document.getElementById('form-connexion').addEventListener('submit', async ev => {
  ev.preventDefault();
  const f = ev.target.elements;
  try {
    await appel('connexion', { methode: 'POST', corps: { identifiant: f.identifiant.value.trim(), mot_de_passe: f.mot_de_passe.value } });
    location.href = 'index.html';
  } catch (e) { afficherMessage(e.message, 'err'); }
});
