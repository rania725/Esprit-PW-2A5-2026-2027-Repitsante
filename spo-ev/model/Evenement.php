<?php
declare(strict_types=1);

final class Evenement
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(bool $upcomingOnly = false): array
    {
        $sql = 'SELECT e.*, s.nom AS sponsor_nom, s.logo AS sponsor_logo
                FROM Evenement e LEFT JOIN Sponsor s ON s.idS = e.idS';
        if ($upcomingOnly) {
            $sql .= ' WHERE e.`date` >= CURDATE()';
        }
        $sql .= ' ORDER BY e.`date` ASC, e.idE DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT e.*, s.nom AS sponsor_nom, s.logo AS sponsor_logo,
                    s.date_debut AS sponsor_date_debut, s.date_fin AS sponsor_date_fin
             FROM Evenement e LEFT JOIN Sponsor s ON s.idS = e.idS
             WHERE e.idE = :id'
        );
        $statement->execute(array('id' => $id));
        $event = $statement->fetch();
        return $event ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien, idS)
                 VALUES (:date, :sujet, :type, :secteur, :payant, :montant, :affiche, :en_ligne, :lien, :idS)'
            );
            $statement->execute($data);
            return (int) $this->pdo->lastInsertId();
        }

        $data['id'] = $id;
        $statement = $this->pdo->prepare(
            'UPDATE Evenement SET `date` = :date, sujet = :sujet, `type` = :type,
             secteur = :secteur, payant = :payant, montant = :montant,
             affiche = :affiche, en_ligne = :en_ligne, lien = :lien, idS = :idS
             WHERE idE = :id'
        );
        $statement->execute($data);
        return $id;
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM Evenement WHERE idE = :id');
        $statement->execute(array('id' => $id));
    }

    public function unlinkSponsor(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE Evenement SET idS = NULL WHERE idE = :id');
        $statement->execute(array('id' => $id));
    }
}