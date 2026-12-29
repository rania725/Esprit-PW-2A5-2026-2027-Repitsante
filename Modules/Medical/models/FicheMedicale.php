<?php
declare(strict_types=1);

class FicheMedicale
{
    private ?int $idFiche = null;
    private string $typeSanguin;
    private string $maladies;
    private string $description;
    private string $date;
    private int $idUser;

    public function __construct(string $typeSanguin, string $maladies, string $description, string $date, int $idUser)
    {
        $this->typeSanguin = $typeSanguin;
        $this->maladies = $maladies;
        $this->description = $description;
        $this->date = $date;
        $this->idUser = $idUser;
    }

    public function getIdFiche(): ?int { return $this->idFiche; }
    public function getTypeSanguin(): string { return $this->typeSanguin; }
    public function getMaladies(): string { return $this->maladies; }
    public function getDescription(): string { return $this->description; }
    public function getDate(): string { return $this->date; }
    public function getIdUser(): int { return $this->idUser; }

    public function setIdFiche(int $idFiche): void { $this->idFiche = $idFiche; }
    public function setTypeSanguin(string $typeSanguin): void { $this->typeSanguin = $typeSanguin; }
    public function setMaladies(string $maladies): void { $this->maladies = $maladies; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setDate(string $date): void { $this->date = $date; }
    public function setIdUser(int $idUser): void { $this->idUser = $idUser; }
}
