<?php
/**
 * Models/MedecinModel.php
 * Représente UNE ligne de la table medecin (attributs + getters/setters uniquement).
 */
class MedecinModel
{
    private int $idMedecin = 0;
    private string $nom = '';
    private string $prenom = '';
    private string $specialite = '';
    private int $idService = 0;
    private string $telephone = '';
    private string $email = '';
    private bool $actif = true;

    public function getIdMedecin(): int { return $this->idMedecin; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getSpecialite(): string { return $this->specialite; }
    public function getIdService(): int { return $this->idService; }
    public function getTelephone(): string { return $this->telephone; }
    public function getEmail(): string { return $this->email; }
    public function isActif(): bool { return $this->actif; }
    public function getNomComplet(): string { return 'Dr ' . $this->prenom . ' ' . $this->nom; }

    public function setIdMedecin(int $v): void { $this->idMedecin = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setSpecialite(string $v): void { $this->specialite = $v; }
    public function setIdService(int $v): void { $this->idService = $v; }
    public function setTelephone(string $v): void { $this->telephone = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setActif(bool $v): void { $this->actif = $v; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setIdMedecin((int) ($row['id_medecin'] ?? 0));
        $m->setNom((string) ($row['nom'] ?? ''));
        $m->setPrenom((string) ($row['prenom'] ?? ''));
        $m->setSpecialite((string) ($row['specialite'] ?? ''));
        $m->setIdService((int) ($row['id_service'] ?? 0));
        $m->setTelephone((string) ($row['telephone'] ?? ''));
        $m->setEmail((string) ($row['email'] ?? ''));
        $m->setActif((bool) ($row['actif'] ?? true));
        return $m;
    }
}
