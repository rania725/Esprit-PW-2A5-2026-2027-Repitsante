CREATE DATABASE IF NOT EXISTS spo_ev
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE spo_ev;

-- Importez ce fichier uniquement dans une base de démonstration dédiée.
CREATE TABLE IF NOT EXISTS Sponsor (
    idS INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    site_web VARCHAR(255) NOT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    categorie VARCHAR(100) NOT NULL DEFAULT 'Autre',
    type_partenariat VARCHAR(100) NOT NULL DEFAULT 'Prospect',
    est_prospect TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (idS),
    CONSTRAINT chk_sponsor_dates CHECK (date_fin > date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Evenement (
    idE INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `date` DATE NOT NULL,
    sujet VARCHAR(200) NOT NULL,
    `type` VARCHAR(100) NOT NULL,
    secteur VARCHAR(150) NOT NULL,
    payant TINYINT(1) NOT NULL DEFAULT 0,
    montant DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    affiche VARCHAR(255) DEFAULT NULL,
    en_ligne TINYINT(1) NOT NULL DEFAULT 0,
    lien VARCHAR(500) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    heure TIME DEFAULT NULL,
    lieu VARCHAR(200) DEFAULT NULL,
    participants_max INT UNSIGNED DEFAULT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'a_venir',
    idS INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (idE),
    KEY idx_evenement_sponsor (idS),
    CONSTRAINT chk_evenement_montant CHECK (montant >= 0),
    CONSTRAINT fk_evenement_sponsor FOREIGN KEY (idS)
        REFERENCES Sponsor (idS)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Evenement_Sponsor (
    idE INT UNSIGNED NOT NULL,
    idS INT UNSIGNED NOT NULL,
    PRIMARY KEY (idE, idS),
    CONSTRAINT fk_evenement_sponsor_liaison_evenement FOREIGN KEY (idE)
        REFERENCES Evenement (idE)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_evenement_sponsor_liaison_sponsor FOREIGN KEY (idS)
        REFERENCES Sponsor (idS)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;