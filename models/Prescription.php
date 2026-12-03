<?php
declare(strict_types=1);

class Prescription
{
    public function __construct(private PDO $db)
    {
    }

    public function all(array $filters = [], ?int $userId = null): array
    {
        $sql = 'SELECT o.*, f.type_sanguin, f.maladies, f.id_user
                FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE 1 = 1';
        $parameters = [];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (o.medicaments LIKE :search_medicaments OR o.conseils LIKE :search_conseils)';
            $search = '%' . $filters['search'] . '%';
            $parameters['search_medicaments'] = $search;
            $parameters['search_conseils'] = $search;
        }
        if (!empty($filters['date'])) {
            $sql .= ' AND o.`date` = :date';
            $parameters['date'] = $filters['date'];
        }
        $sql .= ' ORDER BY o.`date` DESC, o.id_ordonnance DESC';

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function find(int $id, ?int $userId = null): ?array
    {
        $sql = 'SELECT o.*, f.type_sanguin, f.maladies, f.description AS fiche_description,
                       f.`date` AS fiche_date, f.id_user
                FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE o.id_ordonnance = :id';
        $parameters = ['id' => $id];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        $prescription = $statement->fetch();
        return $prescription ?: null;
    }

    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO Ordonnance (medicaments, `date`, conseils, id_fiche)
             VALUES (:medicaments, :date, :conseils, :id_fiche)'
        );
        $statement->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id_ordonnance'] = $id;
        $statement = $this->db->prepare(
            'UPDATE Ordonnance
             SET medicaments = :medicaments, `date` = :date, conseils = :conseils, id_fiche = :id_fiche
             WHERE id_ordonnance = :id_ordonnance'
        );
        $statement->execute($data);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM Ordonnance WHERE id_ordonnance = :id');
        $statement->execute(['id' => $id]);
    }

    public function statisticsByMonth(): array
    {
        return $this->db->query(
            "SELECT DATE_FORMAT(`date`, '%Y-%m') AS mois, COUNT(*) AS total
             FROM Ordonnance
             WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
             GROUP BY DATE_FORMAT(`date`, '%Y-%m')
             ORDER BY mois"
        )->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM Ordonnance')->fetchColumn();
    }
}
