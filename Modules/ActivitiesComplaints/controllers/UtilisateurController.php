<?php
declare(strict_types=1);

/**
 * Adaptateur du UtilisateurController de Sarra sur la table unique `users` de Répit Santé.
 * Aucune table `utilisateur` séparée n'est créée ni utilisée.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Utilisateur.php';

class UtilisateurController
{
    private function normalizeRow(array $row): array
    {
        $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        if ($fullName === '') {
            $fullName = (string) ($row['username'] ?? '');
        }
        return [
            'id' => (int) $row['id'],
            'nom' => $fullName,
            'email' => (string) $row['email'],
            'mot_de_passe' => (string) ($row['password'] ?? ''),
            'role' => rsMapRoleToSarra((string) $row['role']),
            'role_global' => (string) $row['role'],
            'statut_compte' => ((int) ($row['is_blocked'] ?? 0) === 1) ? 'suspendu' : 'actif',
            'email_verifie_le' => $row['email_verified_at'] ?? $row['created_at'] ?? null,
            'date_creation' => $row['created_at'] ?? null,
        ];
    }

    public function getParId(int $id): ?array
    {
        $st = config::getConnexion()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ? $this->normalizeRow($row) : null;
    }

    public function getParEmail(string $email): ?array
    {
        $st = config::getConnexion()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $st->execute(['email' => trim(strtolower($email))]);
        $row = $st->fetch();
        return $row ? $this->normalizeRow($row) : null;
    }

    public function getTous(): array
    {
        $rows = config::getConnexion()->query('SELECT * FROM users ORDER BY created_at DESC, id DESC')->fetchAll();
        return array_map(fn(array $r) => $this->normalizeRow($r), $rows);
    }

    public function compteEmailVerifieExiste(): bool
    {
        return (int) config::getConnexion()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    }

    public function administrateurExiste(): bool
    {
        return (int) config::getConnexion()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
    }
}
