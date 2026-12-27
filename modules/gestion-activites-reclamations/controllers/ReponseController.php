<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Reponse.php';

class ReponseController
{
    /** @return array<int, array<string, mixed>> */
    public function getPourReclamation(int $idReclamation): array
    {
        $requete = config::getConnexion()->prepare(
            'SELECT * FROM reponse WHERE id_reclamation = :id ORDER BY date_reponse ASC, id ASC'
        );
        $requete->execute(['id' => $idReclamation]);
        return $requete->fetchAll();
    }

    public function ajouter(Reponse $reponse): int
    {
        $sql = 'INSERT INTO reponse (id_reclamation, auteur, role_auteur, contenu)
                VALUES (:id_reclamation, :auteur, :role_auteur, :contenu)';
        $requete = config::getConnexion()->prepare($sql);
        $requete->execute([
            'id_reclamation' => $reponse->getIdReclamation(),
            'auteur' => $reponse->getAuteur(),
            'role_auteur' => $reponse->getRoleAuteur(),
            'contenu' => $reponse->getContenu(),
        ]);
        return (int) config::getConnexion()->lastInsertId();
    }

    public function marquerServiceLu(int $idReclamation): void
    {
        $requete = config::getConnexion()->prepare(
            "UPDATE reponse SET lu = 1 WHERE id_reclamation = :id AND role_auteur = 'service'"
        );
        $requete->execute(['id' => $idReclamation]);
    }

    /** Le service ne peut modifier que ses réponses encore non lues. */
    public function modifierNonLue(int $idReclamation, int $id, string $contenu): bool
    {
        $requete = config::getConnexion()->prepare(
            "UPDATE reponse SET contenu = :contenu WHERE id = :id AND id_reclamation = :id_reclamation
             AND role_auteur = 'service' AND lu = 0"
        );
        $requete->execute(['contenu' => $contenu, 'id' => $id, 'id_reclamation' => $idReclamation]);
        return $requete->rowCount() > 0;
    }

    public function supprimerNonLue(int $idReclamation, int $id): bool
    {
        $requete = config::getConnexion()->prepare(
            "DELETE FROM reponse WHERE id = :id AND id_reclamation = :id_reclamation
             AND role_auteur = 'service' AND lu = 0"
        );
        $requete->execute(['id' => $id, 'id_reclamation' => $idReclamation]);
        return $requete->rowCount() > 0;
    }
}

