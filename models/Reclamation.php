<?php

/** Une demande de suivi envoyée par un patient. */
class Reclamation
{
    private ?int $id;
    private int $patientId;
    private string $nomPatient;
    private string $emailPatient;
    private string $objet;
    private string $contenu;
    private ?string $fichierVocal;
    private string $statut;

    public function __construct(
        int $patientId,
        string $nomPatient,
        string $emailPatient,
        string $objet,
        string $contenu,
        string $statut = 'nouvelle',
        ?int $id = null,
        ?string $fichierVocal = null
    ) {
        $this->id = $id;
        $this->patientId = $patientId;
        $this->nomPatient = trim($nomPatient);
        $this->emailPatient = trim($emailPatient);
        $this->objet = trim($objet);
        $this->contenu = trim($contenu);
        $this->fichierVocal = $fichierVocal;
        $this->statut = $statut;
    }

    public function getId(): ?int { return $this->id; }
    public function getPatientId(): int { return $this->patientId; }
    public function getNomPatient(): string { return $this->nomPatient; }
    public function getEmailPatient(): string { return $this->emailPatient; }
    public function getObjet(): string { return $this->objet; }
    public function getContenu(): string { return $this->contenu; }
    public function getFichierVocal(): ?string { return $this->fichierVocal; }
    public function getStatut(): string { return $this->statut; }

    public function setNomPatient(string $nomPatient): void { $this->nomPatient = trim($nomPatient); }
    public function setEmailPatient(string $emailPatient): void { $this->emailPatient = trim($emailPatient); }
    public function setObjet(string $objet): void { $this->objet = trim($objet); }
    public function setContenu(string $contenu): void { $this->contenu = trim($contenu); }
    public function setStatut(string $statut): void { $this->statut = $statut; }
}

