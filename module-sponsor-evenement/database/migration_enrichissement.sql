-- À exécuter une seule fois sur la base spo_ev existante.

ALTER TABLE Sponsor
    ADD COLUMN description TEXT DEFAULT NULL AFTER logo,
    ADD COLUMN categorie VARCHAR(100) NOT NULL DEFAULT 'Autre' AFTER description,
    ADD COLUMN type_partenariat VARCHAR(100) NOT NULL DEFAULT 'Prospect' AFTER categorie,
    ADD COLUMN est_prospect TINYINT(1) NOT NULL DEFAULT 1 AFTER type_partenariat;

ALTER TABLE Evenement
    ADD COLUMN description TEXT DEFAULT NULL AFTER lien,
    ADD COLUMN heure TIME DEFAULT NULL AFTER description,
    ADD COLUMN lieu VARCHAR(200) DEFAULT NULL AFTER heure,
    ADD COLUMN participants_max INT UNSIGNED DEFAULT NULL AFTER lieu,
    ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'a_venir' AFTER participants_max;

UPDATE Sponsor
SET description = COALESCE(description, 'Sponsor prospect pour les événements sportifs universitaires.')
WHERE description IS NULL;

UPDATE Evenement
SET description = COALESCE(description, 'Événement sportif universitaire ouvert à la communauté.'),
    heure = COALESCE(heure, '09:00:00'),
    lieu = COALESCE(lieu, 'Campus universitaire'),
    participants_max = COALESCE(participants_max, 100),
    statut = CASE
        WHEN `date` < CURDATE() THEN 'termine'
        WHEN `date` = CURDATE() THEN 'en_cours'
        ELSE 'a_venir'
    END;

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

INSERT IGNORE INTO Evenement_Sponsor (idE, idS)
SELECT idE, idS FROM Evenement WHERE idS IS NOT NULL;
