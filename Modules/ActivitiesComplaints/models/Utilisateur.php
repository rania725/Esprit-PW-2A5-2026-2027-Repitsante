<?php

/** Compte patient, responsable de service ou administrateur. */
class Utilisateur
{
    private ?int $id;
    private string $nom;
    private string $email;
    private string $motDePasseHash;
    private string $role;

    public function __construct(string $nom, string $email, string $motDePasseHash, string $role = 'patient', ?int $id = null)
    {
        $this->id = $id;
        $this->nom = trim($nom);
        $this->email = strtolower(trim($email));
        $this->motDePasseHash = $motDePasseHash;
        $this->role = $role;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getEmail(): string { return $this->email; }
    public function getMotDePasseHash(): string { return $this->motDePasseHash; }
    public function getRole(): string { return $this->role; }
}

