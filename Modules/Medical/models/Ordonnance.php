<?php
declare(strict_types=1);

class Ordonnance
{
    private ?int $idOrdonnance = null;
    private string $medicaments;
    private string $date;
    private string $conseils;
    private int $idFiche;

    public function __construct(string $medicaments, string $date, string $conseils, int $idFiche)
    {
        $this->medicaments = $medicaments;
        $this->date = $date;
        $this->conseils = $conseils;
        $this->idFiche = $idFiche;
    }

    public function getIdOrdonnance(): ?int { return $this->idOrdonnance; }
    public function getMedicaments(): string { return $this->medicaments; }
    public function getDate(): string { return $this->date; }
    public function getConseils(): string { return $this->conseils; }
    public function getIdFiche(): int { return $this->idFiche; }

    public function setIdOrdonnance(int $idOrdonnance): void { $this->idOrdonnance = $idOrdonnance; }
    public function setMedicaments(string $medicaments): void { $this->medicaments = $medicaments; }
    public function setDate(string $date): void { $this->date = $date; }
    public function setConseils(string $conseils): void { $this->conseils = $conseils; }
    public function setIdFiche(int $idFiche): void { $this->idFiche = $idFiche; }
}
