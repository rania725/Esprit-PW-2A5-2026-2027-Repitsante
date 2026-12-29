SET NAMES utf8mb4;

CREATE DATABASE repit_sante_integration_v1_test
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE repit_sante_integration_v1_test;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(80) NULL,
    last_name VARCHAR(80) NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin', 'medecin') NOT NULL DEFAULT 'user',
    phone VARCHAR(30) NULL,
    profile_photo VARCHAR(64) NULL,
    is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE password_reset_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    user_id INT UNSIGNED NULL,
    code_hash VARCHAR(255) NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    request_window_started_at DATETIME NULL,
    last_requested_at DATETIME NULL,
    expires_at DATETIME NULL,
    used_at DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_password_reset_user (user_id),
    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE password_reset_ip_limits (
    ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    window_started_at DATETIME NOT NULL,
    request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE conversations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE conversation_participants (
    conversation_id BIGINT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    last_read_message_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (conversation_id, user_id),
    KEY idx_conversation_participants_user (user_id),
    CONSTRAINT fk_conversation_participants_conversation
        FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_conversation_participants_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_conversation_id_id (conversation_id, id),
    KEY idx_messages_sender_id (sender_id),
    CONSTRAINT fk_messages_conversation
        FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender
        FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE FicheMedicale (
    id_fiche INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_sanguin ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    maladies TEXT NOT NULL,
    description TEXT NOT NULL,
    `date` DATE NOT NULL,
    id_user INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_fiche),
    KEY idx_fiche_user (id_user),
    KEY idx_fiche_date (`date`),
    CONSTRAINT fk_fiche_user
        FOREIGN KEY (id_user) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Ordonnance (
    id_ordonnance INT UNSIGNED NOT NULL AUTO_INCREMENT,
    medicaments TEXT NOT NULL,
    `date` DATE NOT NULL,
    conseils TEXT NOT NULL,
    id_fiche INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_ordonnance),
    KEY idx_ordonnance_date (`date`),
    KEY idx_ordonnance_fiche (id_fiche),
    CONSTRAINT fk_ordonnance_fiche
        FOREIGN KEY (id_fiche) REFERENCES FicheMedicale (id_fiche)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE medecin (
    id_medecin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    specialite VARCHAR(60) NOT NULL,
    id_service INT NOT NULL,
    telephone VARCHAR(15) NULL,
    email VARCHAR(150) NULL UNIQUE,
    actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE creneau (
    id_horaire INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_service INT NOT NULL,
    `date` DATE NOT NULL,
    heure TIME NOT NULL,
    recurrence ENUM('aucune', 'hebdomadaire', 'mensuelle') NOT NULL DEFAULT 'aucune',
    disponibilite TINYINT(1) NOT NULL DEFAULT 1,
    id_medecin INT UNSIGNED NULL,
    UNIQUE KEY uq_creneau (id_service, `date`, heure),
    KEY idx_creneau_medecin (id_medecin),
    CONSTRAINT fk_creneau_medecin
        FOREIGN KEY (id_medecin) REFERENCES medecin (id_medecin) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE rendez_vous (
    id_rendez_vous INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_patient INT UNSIGNED NOT NULL,
    id_horaire INT UNSIGNED NOT NULL,
    motif VARCHAR(255) NOT NULL,
    piece_jointe VARCHAR(255) NULL,
    statut ENUM('actif', 'annule') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rdv_patient (id_patient),
    KEY idx_rdv_horaire (id_horaire),
    CONSTRAINT fk_rdv_patient
        FOREIGN KEY (id_patient) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_rdv_horaire
        FOREIGN KEY (id_horaire) REFERENCES creneau (id_horaire) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Test-only accounts. Change these credentials before using this database beyond local testing.
INSERT INTO users (id, username, first_name, last_name, email, password, role) VALUES
(1, 'admin', 'Admin', 'Répit', 'admin@repitsante.tn', '$2y$10$NeepwYzYGCr3HhTr1m10eeUQ3jhG7EWYLUYMwjIK8KC2l2zmause6', 'admin'),
(2, 'patient', 'Patient', 'Test', 'patient@repitsante.tn', '$2y$10$PCVOtr/bGjpoErz2W5ELquHHTY1HmRkNIQygcr.tP.U5lfmMjdQ8G', 'user'),
(9001, 'demo_patient_9001', 'Patient', 'Démo 9001', 'demo9001@example.test', '$2y$10$PCVOtr/bGjpoErz2W5ELquHHTY1HmRkNIQygcr.tP.U5lfmMjdQ8G', 'user'),
(9002, 'demo_patient_9002', 'Patient', 'Démo 9002', 'demo9002@example.test', '$2y$10$PCVOtr/bGjpoErz2W5ELquHHTY1HmRkNIQygcr.tP.U5lfmMjdQ8G', 'user');

INSERT INTO FicheMedicale (id_fiche, type_sanguin, maladies, description, `date`, id_user) VALUES
(1, 'A+', 'Aucune maladie chronique déclarée', 'Dossier fictif de test non identifiant.', '2026-01-15', 9001),
(2, 'O-', 'Allergie saisonnière fictive', 'Dossier fictif de test non identifiant.', '2026-02-10', 9002);

INSERT INTO Ordonnance (id_ordonnance, medicaments, `date`, conseils, id_fiche) VALUES
(1, 'Vitamine C - exemple fictif', '2026-01-18', 'Exemple de conseil de démonstration. Ne pas utiliser comme prescription médicale.', 1),
(2, 'Antihistaminique - exemple fictif', '2026-02-12', 'Exemple de conseil de démonstration. Ne pas utiliser comme prescription médicale.', 2);

INSERT INTO medecin (id_medecin, nom, prenom, specialite, id_service, telephone, email, actif) VALUES
(1, 'Ben Salah', 'Amel', 'Biologie médicale', 1, '71111111', 'amel.bensalah@repitsante.tn', 1),
(2, 'Trabelsi', 'Karim', 'Radiologue', 2, '71222222', 'karim.trabelsi@repitsante.tn', 1),
(3, 'Gharbi', 'Sonia', 'Médecine générale', 3, '71333333', 'sonia.gharbi@repitsante.tn', 1),
(4, 'Mansour', 'Walid', 'Cardiologue', 3, NULL, NULL, 1);

INSERT INTO creneau (id_service, `date`, heure, recurrence, disponibilite, id_medecin) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '08:00:00', 'hebdomadaire', 1, 1),
(2, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:00:00', 'aucune', 1, 2),
(3, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '10:00:00', 'aucune', 1, 3),
(1, DATE_ADD(CURDATE(), INTERVAL 9 DAY), '09:30:00', 'aucune', 1, 1),
(2, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '11:00:00', 'mensuelle', 1, 2),
(3, DATE_ADD(CURDATE(), INTERVAL 11 DAY), '15:00:00', 'aucune', 1, 4);
