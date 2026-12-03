CREATE DATABASE IF NOT EXISTS repitsante_medical
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE repitsante_medical;

CREATE TABLE IF NOT EXISTS FicheMedicale (
    id_fiche INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_sanguin ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    maladies TEXT NOT NULL,
    description TEXT NOT NULL,
    `date` DATE NOT NULL,
    id_user INT UNSIGNED NOT NULL COMMENT 'Identifiant User a relier lors de integration',
    PRIMARY KEY (id_fiche),
    INDEX idx_fiche_user (id_user),
    INDEX idx_fiche_date ( `date` )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Ordonnance (
    id_ordonnance INT UNSIGNED NOT NULL AUTO_INCREMENT,
    medicaments TEXT NOT NULL,
    `date` DATE NOT NULL,
    conseils TEXT NOT NULL,
    id_fiche INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_ordonnance),
    INDEX idx_ordonnance_date (`date`),
    INDEX idx_ordonnance_fiche (id_fiche),
    CONSTRAINT fk_ordonnance_fiche
        FOREIGN KEY (id_fiche) REFERENCES FicheMedicale(id_fiche)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- Donnees fictives reservees aux essais du module autonome.
INSERT INTO FicheMedicale (type_sanguin, maladies, description, `date`, id_user) VALUES
('A+', 'Aucune maladie chronique declaree', 'Fiche fictive de demonstration - profil patient 9001.', '2026-01-15', 9001),
('O-', 'Allergie saisonniere fictive', 'Fiche fictive de demonstration - profil patient 9002.', '2026-02-10', 9002);

INSERT INTO Ordonnance (medicaments, `date`, conseils, id_fiche) VALUES
('Vitamine C - exemple fictif', '2026-01-18', 'Exemple de conseil de demonstration. Ne pas utiliser comme prescription medicale.', 1),
('Antihistaminique - exemple fictif', '2026-02-12', 'Exemple de conseil de demonstration. Ne pas utiliser comme prescription medicale.', 2);
