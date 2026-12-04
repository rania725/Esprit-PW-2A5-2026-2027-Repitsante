<?php
declare(strict_types=1);

final class Sponsor
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function allWithStatistics(): array
    {
        return $this->pdo->query(
            'SELECT s.*, COUNT(e.idE) AS nombre_evenements
             FROM Sponsor s LEFT JOIN Evenement e ON e.idS = s.idS
             GROUP BY s.idS
             ORDER BY s.nom ASC'
        )->fetchAll();
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM Sponsor ORDER BY nom ASC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM Sponsor WHERE idS = :id');
        $statement->execute(array('id' => $id));
        $sponsor = $statement->fetch();
        return $sponsor ?: null;
    }

    public function events(int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT idE, `date`, sujet, `type`, secteur FROM Evenement
             WHERE idS = :id ORDER BY `date` DESC'
        );
        $statement->execute(array('id' => $id));
        return $statement->fetchAll();
    }

    public function isValidOn(int $id, string $date): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM Sponsor
             WHERE idS = :id AND date_debut <= :event_start AND date_fin >= :event_end'
        );
        $statement->execute(array('id' => $id, 'event_start' => $date, 'event_end' => $date));
        return (int) $statement->fetchColumn() === 1;
    }

    public function eventsOutsidePartnership(int $id, string $start, string $end): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM Evenement
             WHERE idS = :id AND (`date` < :start_date OR `date` > :end_date)'
        );
        $statement->execute(array('id' => $id, 'start_date' => $start, 'end_date' => $end));
        return (int) $statement->fetchColumn();
    }

    public function save(array $data, ?int $id = null): int
    {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo)
                 VALUES (:nom, :date_debut, :date_fin, :site_web, :logo)'
            );
            $statement->execute($data);
            return (int) $this->pdo->lastInsertId();
        }

        $data['id'] = $id;
        $statement = $this->pdo->prepare(
            'UPDATE Sponsor SET nom = :nom, date_debut = :date_debut, date_fin = :date_fin,
             site_web = :site_web, logo = :logo WHERE idS = :id'
        );
        $statement->execute($data);
        return $id;
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM Sponsor WHERE idS = :id');
        $statement->execute(array('id' => $id));
    }
}