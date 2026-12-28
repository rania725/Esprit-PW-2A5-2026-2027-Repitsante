-- Répit Santé : schéma + données de démonstration (fictives)
CREATE DATABASE IF NOT EXISTS repit_sante_rdv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE repit_sante_rdv;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Entité 0 : Médecin (un médecin a plusieurs créneaux : creneau.id_medecin -> medecin.id_medecin)
CREATE TABLE IF NOT EXISTS medecin (
  id_medecin INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  specialite VARCHAR(60) NOT NULL,
  id_service INT NOT NULL,
  telephone VARCHAR(15) NULL,
  email VARCHAR(150) NULL UNIQUE,
  actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Entité 1 : Créneau (horaire proposé par un service)
CREATE TABLE IF NOT EXISTS creneau (
  id_horaire INT AUTO_INCREMENT PRIMARY KEY,
  id_service INT NOT NULL,
  `date` DATE NOT NULL,
  heure TIME NOT NULL,
  recurrence ENUM('aucune','hebdomadaire','mensuelle') NOT NULL DEFAULT 'aucune',
  disponibilite TINYINT(1) NOT NULL DEFAULT 1,
  id_medecin INT NULL,
  UNIQUE KEY uq_creneau (id_service, `date`, heure),
  CONSTRAINT fk_creneau_medecin FOREIGN KEY (id_medecin) REFERENCES medecin(id_medecin) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Entité 2 : Rendez-vous (jointure : rendez_vous.id_horaire -> creneau.id_horaire)
CREATE TABLE IF NOT EXISTS rendez_vous (
  id_rendez_vous INT AUTO_INCREMENT PRIMARY KEY,
  id_patient INT NOT NULL,
  id_horaire INT NOT NULL,
  motif VARCHAR(255) NOT NULL,
  piece_jointe VARCHAR(255) NULL,
  statut ENUM('actif','annule') NOT NULL DEFAULT 'actif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rdv_patient FOREIGN KEY (id_patient) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_rdv_horaire FOREIGN KEY (id_horaire) REFERENCES creneau(id_horaire) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Comptes de démonstration
-- admin@repitsante.tn / Admin@1234   |   patient@repitsante.tn / User@1234
INSERT INTO users (username, email, password, role) VALUES
('admin',   'admin@repitsante.tn',   '$2y$10$NeepwYzYGCr3HhTr1m10eeUQ3jhG7EWYLUYMwjIK8KC2l2zmause6', 'admin'),
('patient', 'patient@repitsante.tn', '$2y$10$PCVOtr/bGjpoErz2W5ELquHHTY1HmRkNIQygcr.tP.U5lfmMjdQ8G', 'user');

-- Médecins fictifs (services 1 = Analyses, 2 = Radiologie, 3 = Consultation)
INSERT INTO medecin (nom, prenom, specialite, id_service, telephone, email, actif) VALUES
('Ben Salah', 'Amel',  'Biologie médicale', 1, '71111111', 'amel.bensalah@repitsante.tn', 1),
('Trabelsi',  'Karim', 'Radiologue',        2, '71222222', 'karim.trabelsi@repitsante.tn', 1),
('Gharbi',    'Sonia', 'Médecine générale', 3, '71333333', 'sonia.gharbi@repitsante.tn', 1),
('Mansour',   'Walid', 'Cardiologue',       3, NULL,       NULL, 1);

-- Créneaux fictifs
INSERT INTO creneau (id_service, `date`, heure, recurrence, disponibilite, id_medecin) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '08:00:00', 'hebdomadaire', 1, 1),
(2, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '14:00:00', 'aucune',       1, 2),
(3, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '10:00:00', 'aucune',       1, 3),
(1, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '09:30:00', 'aucune',       1, 1),
(2, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '11:00:00', 'mensuelle',    1, 2),
(3, DATE_ADD(CURDATE(), INTERVAL 11 DAY), '15:00:00', 'aucune',       1, 4);
