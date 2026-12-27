<?php

/** Une réponse publiée dans le suivi d'une réclamation. */
class Reponse
{
    private ?int $id;
    private int $idReclamation;
    private string $auteur;
    private string $roleAuteur;
    private string $contenu;

    public function __construct(
        int $idReclamation,
        string $auteur,
        string $contenu,
        string $roleAuteur = 'service',
        ?int $id = null
    ) {
        $this->id = $id;
        $this->idReclamation = $idReclamation;
        $this->auteur = trim($auteur);
        $this->roleAuteur = $roleAuteur;
        $this->contenu = trim($contenu);
    }

    public function getId(): ?int { return $this->id; }
    public function getIdReclamation(): int { return $this->idReclamation; }
    public function getAuteur(): string { return $this->auteur; }
    public function getRoleAuteur(): string { return $this->roleAuteur; }
    public function getContenu(): string { return $this->contenu; }

    public function setAuteur(string $auteur): void { $this->auteur = trim($auteur); }
    public function setContenu(string $contenu): void { $this->contenu = trim($contenu); }
}

