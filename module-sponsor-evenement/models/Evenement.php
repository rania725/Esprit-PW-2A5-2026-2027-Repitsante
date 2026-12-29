<?php
declare(strict_types=1);

final class Evenement
{
    private ?int $idE = null;
    private string $date;
    private string $sujet;
    private string $type;
    private string $secteur;
    private bool $payant;
    private float $montant;
    private ?string $affiche;
    private bool $en_ligne;
    private ?string $lien;
    private string $description;
    private string $heure;
    private string $lieu;
    private int $participants_max;
    private string $statut;
    private ?int $idS;
    private array $sponsorIds;

    public function __construct(
        string $date,
        string $sujet,
        string $type,
        string $secteur,
        bool $payant,
        float $montant,
        ?string $affiche,
        bool $en_ligne,
        ?string $lien,
        string $description,
        string $heure,
        string $lieu,
        int $participants_max,
        string $statut,
        ?int $idS,
        array $sponsorIds = array()
    ) {
        $this->date = $date;
        $this->sujet = $sujet;
        $this->type = $type;
        $this->secteur = $secteur;
        $this->payant = $payant;
        $this->montant = $montant;
        $this->affiche = $affiche;
        $this->en_ligne = $en_ligne;
        $this->lien = $lien;
        $this->description = $description;
        $this->heure = $heure;
        $this->lieu = $lieu;
        $this->participants_max = $participants_max;
        $this->statut = $statut;
        $this->idS = $idS;
        $this->sponsorIds = $sponsorIds;
    }

    public function getIdE(): ?int { return $this->idE; }
    public function getDate(): string { return $this->date; }
    public function getSujet(): string { return $this->sujet; }
    public function getType(): string { return $this->type; }
    public function getSecteur(): string { return $this->secteur; }
    public function isPayant(): bool { return $this->payant; }
    public function getMontant(): float { return $this->montant; }
    public function getAffiche(): ?string { return $this->affiche; }
    public function isEnLigne(): bool { return $this->en_ligne; }
    public function getLien(): ?string { return $this->lien; }
    public function getDescription(): string { return $this->description; }
    public function getHeure(): string { return $this->heure; }
    public function getLieu(): string { return $this->lieu; }
    public function getParticipantsMax(): int { return $this->participants_max; }
    public function getStatut(): string { return $this->statut; }
    public function getIdS(): ?int { return $this->idS; }
    public function getSponsorIds(): array { return $this->sponsorIds; }

    public function setIdE(int $idE): void { $this->idE = $idE; }
    public function setDate(string $date): void { $this->date = $date; }
    public function setSujet(string $sujet): void { $this->sujet = $sujet; }
    public function setType(string $type): void { $this->type = $type; }
    public function setSecteur(string $secteur): void { $this->secteur = $secteur; }
    public function setPayant(bool $payant): void { $this->payant = $payant; }
    public function setMontant(float $montant): void { $this->montant = $montant; }
    public function setAffiche(?string $affiche): void { $this->affiche = $affiche; }
    public function setEnLigne(bool $en_ligne): void { $this->en_ligne = $en_ligne; }
    public function setLien(?string $lien): void { $this->lien = $lien; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setHeure(string $heure): void { $this->heure = $heure; }
    public function setLieu(string $lieu): void { $this->lieu = $lieu; }
    public function setParticipantsMax(int $participants_max): void { $this->participants_max = $participants_max; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setIdS(?int $idS): void { $this->idS = $idS; }
    public function setSponsorIds(array $sponsorIds): void { $this->sponsorIds = $sponsorIds; }
}