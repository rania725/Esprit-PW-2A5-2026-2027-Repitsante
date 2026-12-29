<?php
declare(strict_types=1);

final class UserModel
{
    private int $id;
    private string $username;
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $role;
    private string $createdAt;
    private ?string $phone;
    private ?string $profilePhoto;
    private bool $blocked;

    public static function fromArray(array $row): self
    {
        $user = new self();
        $user->id = (int) $row['id'];
        $user->username = $row['username'];
        $user->firstName = (string) ($row['first_name'] ?? '');
        $user->lastName = (string) ($row['last_name'] ?? '');
        $user->email = $row['email'];
        $user->role = $row['role'];
        $user->createdAt = $row['created_at'];
        $user->phone = isset($row['phone']) && $row['phone'] !== '' ? $row['phone'] : null;
        $user->profilePhoto = isset($row['profile_photo']) && $row['profile_photo'] !== ''
            ? $row['profile_photo']
            : null;
        $user->blocked = (bool) ($row['is_blocked'] ?? false);
        return $user;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getFullName(): string
    {
        $name = trim($this->firstName . ' ' . $this->lastName);
        return $name !== '' ? $name : $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrateur',
            'medecin' => 'Médecin',
            'responsable_service' => 'Responsable de service',
            default => 'Utilisateur',
        };
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getProfilePhoto(): ?string
    {
        return $this->profilePhoto;
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public static function statistics(): array
    {
        $statement = Database::getConnection()->query(
            "SELECT COUNT(*) AS total,
                COALESCE(SUM(is_blocked = 0), 0) AS active,
                COALESCE(SUM(is_blocked = 1), 0) AS blocked,
                COALESCE(SUM(created_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)), 0) AS new_users,
                COALESCE(SUM(role = 'admin'), 0) AS administrators,
                COALESCE(SUM(role = 'medecin'), 0) AS medecins,
                COALESCE(SUM(role = 'user'), 0) AS users
            FROM users"
        );
        return $statement->fetch();
    }
}
