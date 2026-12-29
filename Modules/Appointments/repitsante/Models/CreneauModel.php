<?php
/**
 * Models/CreneauModel.php
 * Représente UNE ligne de la table creneau (attributs + getters/setters uniquement).
 */
class CreneauModel
{
    private int $idHoraire = 0;
    private int $idService = 0;
    private string $date = '';
    private string $heure = '';
    private string $recurrence = 'aucune';
    private bool $disponibilite = true;
    private int $idMedecin = 0; // 0 = aucun médecin affecté

    public function getIdHoraire(): int { return $this->idHoraire; }
    public function getIdService(): int { return $this->idService; }
    public function getDate(): string { return $this->date; }
    public function getHeure(): string { return $this->heure; }
    public function getRecurrence(): string { return $this->recurrence; }
    public function isDisponible(): bool { return $this->disponibilite; }
    public function getIdMedecin(): int { return $this->idMedecin; }

    public function setIdHoraire(int $v): void { $this->idHoraire = $v; }
    public function setIdService(int $v): void { $this->idService = $v; }
    public function setDate(string $v): void { $this->date = $v; }
    public function setHeure(string $v): void { $this->heure = $v; }
    public function setRecurrence(string $v): void { $this->recurrence = $v; }
    public function setDisponibilite(bool $v): void { $this->disponibilite = $v; }
    public function setIdMedecin(int $v): void { $this->idMedecin = $v; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setIdHoraire((int) ($row['id_horaire'] ?? 0));
        $c->setIdService((int) ($row['id_service'] ?? 0));
        $c->setDate((string) ($row['date'] ?? ''));
        $c->setHeure(substr((string) ($row['heure'] ?? ''), 0, 5));
        $c->setRecurrence((string) ($row['recurrence'] ?? 'aucune'));
        $c->setDisponibilite((bool) ($row['disponibilite'] ?? true));
        $c->setIdMedecin((int) ($row['id_medecin'] ?? 0));
        return $c;
    }
}
