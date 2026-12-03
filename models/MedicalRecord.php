<?php
declare(strict_types=1);

class MedicalRecord
{
    public function __construct(private PDO $db)
    {
    }

    public function all(array $filters = []): array
    {
        $sql = 'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
                FROM FicheMedicale f
                LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
                WHERE 1 = 1';
        $parameters = [];

        if (!empty($filters['search'])) {
            $sql .= ' AND (f.maladies LIKE :search_maladies OR f.description LIKE :search_description OR CAST(f.id_user AS CHAR) LIKE :search_user)';
            $search = '%' . $filters['search'] . '%';
            $parameters['search_maladies'] = $search;
            $parameters['search_description'] = $search;
            $parameters['search_user'] = $search;
        }
        if (!empty($filters['type_sanguin'])) {
            $sql .= ' AND f.type_sanguin = :type_sanguin';
            $parameters['type_sanguin'] = $filters['type_sanguin'];
        }
        if (!empty($filters['date'])) {
            $sql .= ' AND f.`date` = :date';
            $parameters['date'] = $filters['date'];
        }

        $sql .= ' GROUP BY f.id_fiche ORDER BY f.`date` DESC, f.id_fiche DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
             FROM FicheMedicale f
             LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
             WHERE f.id_fiche = :id
             GROUP BY f.id_fiche'
        );
        $statement->execute(['id' => $id]);
        $record = $statement->fetch();
        return $record ?: null;
    }

    public function findForUser(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT f.*, COUNT(o.id_ordonnance) AS ordonnance_count
             FROM FicheMedicale f
             LEFT JOIN Ordonnance o ON o.id_fiche = f.id_fiche
             WHERE f.id_user = :user_id
             GROUP BY f.id_fiche
             ORDER BY f.id_fiche DESC LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $record = $statement->fetch();
        return $record ?: null;
    }

    public function prescriptionsForRecord(int $recordId, ?int $userId = null): array
    {
        $sql = 'SELECT o.*, f.id_fiche FROM Ordonnance o
                INNER JOIN FicheMedicale f ON f.id_fiche = o.id_fiche
                WHERE f.id_fiche = :record_id';
        $parameters = ['record_id' => $recordId];
        if ($userId !== null) {
            $sql .= ' AND f.id_user = :user_id';
            $parameters['user_id'] = $userId;
        }
        $sql .= ' ORDER BY o.`date` DESC, o.id_ordonnance DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO FicheMedicale (type_sanguin, maladies, description, `date`, id_user)
             VALUES (:type_sanguin, :maladies, :description, :date, :id_user)'
        );
        $statement->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id_fiche'] = $id;
        $statement = $this->db->prepare(
            'UPDATE FicheMedicale
             SET type_sanguin = :type_sanguin, maladies = :maladies,
                 description = :description, `date` = :date, id_user = :id_user
             WHERE id_fiche = :id_fiche'
        );
        $statement->execute($data);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM FicheMedicale WHERE id_fiche = :id');
        $statement->execute(['id' => $id]);
    }

    public function exists(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM FicheMedicale WHERE id_fiche = :id');
        $statement->execute(['id' => $id]);
        return (bool) $statement->fetchColumn();
    }

    public function statistics(): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM FicheMedicale')->fetchColumn();
        $bloodTypes = $this->db->query(
            'SELECT type_sanguin, COUNT(*) AS total FROM FicheMedicale
             GROUP BY type_sanguin ORDER BY type_sanguin'
        )->fetchAll();
        return ['total' => $total, 'blood_types' => $bloodTypes];
    }
}
