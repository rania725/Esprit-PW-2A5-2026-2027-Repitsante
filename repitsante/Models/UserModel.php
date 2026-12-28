<?php
/**
 * Models/UserModel.php
 * Représente UNE ligne de la table users (attributs + getters/setters uniquement).
 */
class UserModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'user';

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getRole(): string { return $this->role; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUsername(string $v): void { $this->username = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setPassword(string $v): void { $this->password = $v; }
    public function setRole(string $v): void { $this->role = $v; }

    public static function fromArray(array $row): self
    {
        $u = new self();
        $u->setId((int) ($row['id'] ?? 0));
        $u->setUsername((string) ($row['username'] ?? ''));
        $u->setEmail((string) ($row['email'] ?? ''));
        $u->setPassword((string) ($row['password'] ?? ''));
        $u->setRole((string) ($row['role'] ?? 'user'));
        return $u;
    }
}
