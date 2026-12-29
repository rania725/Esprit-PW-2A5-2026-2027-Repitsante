CREATE DATABASE IF NOT EXISTS sports_club_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sports_club_db;

CREATE TABLE IF NOT EXISTS utilisateur (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('patient', 'responsable_service', 'administrateur') NOT NULL DEFAULT 'patient',
  statut_compte ENUM('en_attente', 'actif', 'suspendu') NOT NULL DEFAULT 'en_attente',
  email_verifie_le DATETIME NULL,
  token_verification CHAR(64) NULL,
  token_reinitialisation CHAR(64) NULL,
  token_expiration DATETIME NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_utilisateur_email (email),
  INDEX idx_utilisateur_role_statut (role, statut_compte),
  UNIQUE KEY uq_utilisateur_token_verification (token_verification),
  UNIQUE KEY uq_utilisateur_token_reinitialisation (token_reinitialisation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclamation (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id INT UNSIGNED NULL,
  nom_patient VARCHAR(120) NOT NULL,
  email_patient VARCHAR(190) NOT NULL,
  objet VARCHAR(160) NOT NULL,
  contenu TEXT NOT NULL,
  fichier_vocal VARCHAR(255) NULL,
  statut ENUM('nouvelle', 'en_cours', 'resolue') NOT NULL DEFAULT 'nouvelle',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_reclamation_email (email_patient),
  INDEX idx_reclamation_statut (statut),
  INDEX idx_reclamation_patient (patient_id),
  CONSTRAINT fk_reclamation_patient FOREIGN KEY (patient_id) REFERENCES utilisateur(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration idempotente pour les bases qui avaient déjà les tables du module.
SET @has_patient_id = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reclamation' AND COLUMN_NAME = 'patient_id'
);
SET @sql_patient_id = IF(@has_patient_id = 0,
  'ALTER TABLE reclamation ADD COLUMN patient_id INT UNSIGNED NULL AFTER id',
  'SELECT 1');
PREPARE stmt_patient_id FROM @sql_patient_id;
EXECUTE stmt_patient_id;
DEALLOCATE PREPARE stmt_patient_id;

SET @has_voice_file = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reclamation' AND COLUMN_NAME = 'fichier_vocal'
);
SET @sql_voice_file = IF(@has_voice_file = 0,
  'ALTER TABLE reclamation ADD COLUMN fichier_vocal VARCHAR(255) NULL AFTER contenu',
  'SELECT 1');
PREPARE stmt_voice_file FROM @sql_voice_file;
EXECUTE stmt_voice_file;
DEALLOCATE PREPARE stmt_voice_file;

SET @has_patient_index = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reclamation' AND INDEX_NAME = 'idx_reclamation_patient'
);
SET @sql_patient_index = IF(@has_patient_index = 0,
  'ALTER TABLE reclamation ADD INDEX idx_reclamation_patient (patient_id)',
  'SELECT 1');
PREPARE stmt_patient_index FROM @sql_patient_index;
EXECUTE stmt_patient_index;
DEALLOCATE PREPARE stmt_patient_index;

SET @has_patient_fk = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'reclamation' AND CONSTRAINT_NAME = 'fk_reclamation_patient'
);
SET @sql_patient_fk = IF(@has_patient_fk = 0,
  'ALTER TABLE reclamation ADD CONSTRAINT fk_reclamation_patient FOREIGN KEY (patient_id) REFERENCES utilisateur(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt_patient_fk FROM @sql_patient_fk;
EXECUTE stmt_patient_fk;
DEALLOCATE PREPARE stmt_patient_fk;

CREATE TABLE IF NOT EXISTS reponse (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reclamation INT UNSIGNED NOT NULL,
  auteur VARCHAR(120) NOT NULL DEFAULT 'Équipe Répit Santé',
  role_auteur ENUM('patient', 'service') NOT NULL DEFAULT 'service',
  contenu TEXT NOT NULL,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  date_reponse DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_reponse_reclamation_date (id_reclamation, date_reponse),
  CONSTRAINT fk_reponse_reclamation
    FOREIGN KEY (id_reclamation) REFERENCES reclamation(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
