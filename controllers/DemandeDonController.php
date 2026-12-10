<?php
class DemandeDonController
{
    private DemandeDon $model;

    public function __construct() { $this->model = new DemandeDon(); }

    public function options(): array
    {
        return ['types_sang' => DemandeDon::TYPES_SANG, 'quantite_max' => DemandeDon::QUANTITE_MAX];
    }

    /* ---------- FRONT OFFICE ---------- */

    /** Liste publique anonymisée : les détails personnels restent réservés à l'administration. */
    public function liste(string $typeSang = ''): array
    {
        // Ne pas filtrer publiquement par groupe sanguin : cela pourrait révéler
        // l'existence d'une demande en attente ou rejetée.
        return ['demandes' => $this->model->all()];
    }

    public function creer(array $b, ?array $fichier): array
    {
        $d = [
            'nom'       => trim((string)($b['nom'] ?? '')),
            'type_sang' => (string)($b['type_sang'] ?? ''),
            'quantite'  => (int)($b['quantite'] ?? 0),
        ];
        $erreurs = $this->model->valider($d);
        [$image, $erreurImage] = $erreurs ? [null, null] : $this->model->enregistrerImage($fichier);
        if ($erreurImage) $erreurs['image'] = $erreurImage;
        if ($erreurs) Api::fail('Formulaire invalide.', 422, $erreurs);

        $id = $this->model->create($d, $image);
        return ['message' => 'Merci ! Votre demande sera visible après validation.', 'id' => $id];
    }

    /* ---------- BACK OFFICE ---------- */

    public function adminListe(string $statut = ''): array
    {
        if (!in_array($statut, DemandeDon::STATUTS, true)) $statut = '';
        return ['demandes' => $this->model->all($statut ?: null)];
    }

    public function adminStatut(array $b): array
    {
        $this->model->setStatut((int)($b['id'] ?? 0), (string)($b['statut'] ?? ''));
        return ['message' => 'Statut de la demande mis à jour.'];
    }

    public function adminSupprimer(array $b): array
    {
        $this->model->delete((int)($b['id'] ?? 0));
        return ['message' => 'Demande supprimée.'];
    }
}
