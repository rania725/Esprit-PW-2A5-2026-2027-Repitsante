<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Reclamation.php';

class ReclamationController
{
    private const STATUTS = ['nouvelle', 'en_cours', 'resolue'];

    public function creer(Reclamation $reclamation): int
    {
        $sql = 'INSERT INTO reclamation (patient_id, nom_patient, email_patient, objet, contenu, fichier_vocal, statut)
                VALUES (:patient_id, :nom_patient, :email_patient, :objet, :contenu, :fichier_vocal, :statut)';
        $requete = config::getConnexion()->prepare($sql);
        $requete->execute([
            'patient_id' => $reclamation->getPatientId(),
            'nom_patient' => $reclamation->getNomPatient(),
            'email_patient' => $reclamation->getEmailPatient(),
            'objet' => $reclamation->getObjet(),
            'contenu' => $reclamation->getContenu(),
            'fichier_vocal' => $reclamation->getFichierVocal(),
            'statut' => $reclamation->getStatut(),
        ]);
        return (int) config::getConnexion()->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function getPourPatient(int $patientId): array
    {
        $sql = "SELECT r.*,
                       (SELECT COUNT(*) FROM reponse p WHERE p.id_reclamation = r.id) AS nombre_reponses,
                       (SELECT p.contenu FROM reponse p WHERE p.id_reclamation = r.id
                        ORDER BY p.date_reponse DESC, p.id DESC LIMIT 1) AS dernier_message,
                       (SELECT p.role_auteur FROM reponse p WHERE p.id_reclamation = r.id
                        ORDER BY p.date_reponse DESC, p.id DESC LIMIT 1) AS dernier_role,
                       (SELECT COUNT(*) FROM reponse p WHERE p.id_reclamation = r.id
                        AND p.role_auteur = 'service' AND p.lu = 0) AS nombre_non_lues,
                       (SELECT MAX(p.date_reponse) FROM reponse p WHERE p.id_reclamation = r.id) AS derniere_reponse
                FROM reclamation r
                WHERE r.patient_id = :patient_id
                ORDER BY COALESCE((SELECT MAX(p.date_reponse) FROM reponse p
                                   WHERE p.id_reclamation = r.id), r.date_creation) DESC, r.id DESC";
        $requete = config::getConnexion()->prepare($sql);
        $requete->execute(['patient_id' => $patientId]);
        return $requete->fetchAll();
    }

    public function getParId(int $id): ?array
    {
        $requete = config::getConnexion()->prepare('SELECT * FROM reclamation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $resultat = $requete->fetch();
        return $resultat ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public function getToutes(string $statut = ''): array
    {
        $sql = "SELECT r.*,
                       (SELECT COUNT(*) FROM reponse p WHERE p.id_reclamation = r.id) AS nombre_reponses,
                       (SELECT MAX(p.date_reponse) FROM reponse p WHERE p.id_reclamation = r.id) AS derniere_reponse
                FROM reclamation r";
        $params = [];
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' WHERE r.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= " ORDER BY CASE r.statut WHEN 'nouvelle' THEN 0 WHEN 'en_cours' THEN 1 ELSE 2 END,
                  COALESCE((SELECT MAX(p.date_reponse) FROM reponse p WHERE p.id_reclamation = r.id), r.date_creation) DESC";
        $requete = config::getConnexion()->prepare($sql);
        $requete->execute($params);
        return $requete->fetchAll();
    }

    public function changerStatut(int $id, string $statut): bool
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return false;
        }
        $requete = config::getConnexion()->prepare('UPDATE reclamation SET statut = :statut WHERE id = :id');
        return $requete->execute(['statut' => $statut, 'id' => $id]);
    }

    public function supprimer(int $id): bool
    {
        $requete = config::getConnexion()->prepare('DELETE FROM reclamation WHERE id = :id');
        return $requete->execute(['id' => $id]);
    }
}

