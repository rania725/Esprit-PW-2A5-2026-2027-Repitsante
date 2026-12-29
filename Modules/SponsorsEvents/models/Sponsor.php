<?php
declare(strict_types=1);

final class Sponsor
{
    private ?int $idS = null;
    private string $nom;
    private string $date_debut;
    private string $date_fin;
    private string $site_web;
    private ?string $logo;
    private string $description;
    private string $categorie;
    private string $type_partenariat;
    private bool $est_prospect;

    public function __construct(
        string $nom,
        string $date_debut,
        string $date_fin,
        string $site_web,
        ?string $logo,
        string $description,
        string $categorie,
        string $type_partenariat,
        bool $est_prospect
    ) {
        $this->nom = $nom;
        $this->date_debut = $date_debut;
        $this->date_fin = $date_fin;
        $this->site_web = $site_web;
        $this->logo = $logo;
        $this->description = $description;
        $this->categorie = $categorie;
        $this->type_partenariat = $type_partenariat;
        $this->est_prospect = $est_prospect;
    }

    public function getIdS(): ?int { return $this->idS; }
    public function getNom(): string { return $this->nom; }
    public function getDateDebut(): string { return $this->date_debut; }
    public function getDateFin(): string { return $this->date_fin; }
    public function getSiteWeb(): string { return $this->site_web; }
    public function getLogo(): ?string { return $this->logo; }
    public function getDescription(): string { return $this->description; }
    public function getCategorie(): string { return $this->categorie; }
    public function getTypePartenariat(): string { return $this->type_partenariat; }
    public function isProspect(): bool { return $this->est_prospect; }

    public function setIdS(int $idS): void { $this->idS = $idS; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDateDebut(string $date_debut): void { $this->date_debut = $date_debut; }
    public function setDateFin(string $date_fin): void { $this->date_fin = $date_fin; }
    public function setSiteWeb(string $site_web): void { $this->site_web = $site_web; }
    public function setLogo(?string $logo): void { $this->logo = $logo; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
    public function setTypePartenariat(string $type_partenariat): void { $this->type_partenariat = $type_partenariat; }
    public function setProspect(bool $est_prospect): void { $this->est_prospect = $est_prospect; }
}