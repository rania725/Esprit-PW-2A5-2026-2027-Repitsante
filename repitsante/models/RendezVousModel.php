<?php
/**
 * models/RendezVousModel.php
 * Représente UNE ligne de la table rendez_vous (attributs + getters/setters uniquement).
 */
class RendezVousModel
{
    private int $idRendezVous = 0;
    private int $idPatient = 0;
    private int $idHoraire = 0;
    private string $motif = '';
    private ?string $pieceJointe = null;
    private string $statut = 'actif';
    private string $createdAt = '';

    public function getIdRendezVous(): int { return $this->idRendezVous; }
    public function getIdPatient(): int { return $this->idPatient; }
    public function getIdHoraire(): int { return $this->idHoraire; }
    public function getMotif(): string { return $this->motif; }
    public function getPieceJointe(): ?string { return $this->pieceJointe; }
    public function getStatut(): string { return $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setIdRendezVous(int $v): void { $this->idRendezVous = $v; }
    public function setIdPatient(int $v): void { $this->idPatient = $v; }
    public function setIdHoraire(int $v): void { $this->idHoraire = $v; }
    public function setMotif(string $v): void { $this->motif = $v; }
    public function setPieceJointe(?string $v): void { $this->pieceJointe = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }

    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->setIdRendezVous((int) ($row['id_rendez_vous'] ?? 0));
        $r->setIdPatient((int) ($row['id_patient'] ?? 0));
        $r->setIdHoraire((int) ($row['id_horaire'] ?? 0));
        $r->setMotif((string) ($row['motif'] ?? ''));
        $r->setPieceJointe($row['piece_jointe'] ?? null);
        $r->setStatut((string) ($row['statut'] ?? 'actif'));
        $r->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $r;
    }
}
