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
        $filter = in_array($typeSang, DemandeDon::TYPES_SANG, true) ? $typeSang : null;
        return ['demandes' => $this->model->all('validee', $filter)];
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

        $userId = class_exists('Api') ? Api::userId() : null;
        $id = $this->model->create($d, $image, $userId);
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
        $id = (int)($b['id'] ?? 0);
        $statut = (string)($b['statut'] ?? '');
        $don = $this->model->find($id);
        $this->model->setStatut($id, $statut);
        if ($don && !empty($don['user_id']) && class_exists('DonMailer')) {
            $st = Database::getConnection()->prepare('SELECT email FROM users WHERE id = :id LIMIT 1');
            $st->execute(['id' => (int) $don['user_id']]);
            $email = $st->fetchColumn();
            if (is_string($email) && $email !== '') {
                DonMailer::notifyDonationStatus($email, (string) $don['nom'], (string) $don['type_sang'], $statut);
            }
        }
        return ['message' => 'Statut de la demande mis à jour.'];
    }

    public function adminSupprimer(array $b): array
    {
        $this->model->delete((int)($b['id'] ?? 0));
        return ['message' => 'Demande supprimée.'];
    }
}
