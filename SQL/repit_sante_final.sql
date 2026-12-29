-- =====================================================================
-- RÉPIT SANTÉ — Script d'installation global de la base repit_sante_final
-- Fusionne l'ensemble des modules MVC dans une seule base InnoDB UTF-8
-- Ne modifie aucune ancienne base existante.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `repit_sante_final`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `repit_sante_final`;

-- =====================================================================
-- 1. UTILISATEURS, AUTHENTIFICATION UNIQUE, SÉCURITÉ & MESSAGERIE
-- =====================================================================

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `first_name` VARCHAR(80) NULL,
    `last_name` VARCHAR(80) NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin', 'medecin', 'responsable_service') NOT NULL DEFAULT 'user',
    `phone` VARCHAR(30) NULL,
    `profile_photo` VARCHAR(64) NULL,
    `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
    `email_verified_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    `user_id` INT UNSIGNED NULL,
    `code_hash` VARCHAR(255) NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `request_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `request_window_started_at` DATETIME NULL,
    `last_requested_at` DATETIME NULL,
    `expires_at` DATETIME NULL,
    `used_at` DATETIME NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_password_reset_user` (`user_id`),
    CONSTRAINT `fk_password_reset_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_ip_limits` (
    `ip_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `window_started_at` DATETIME NOT NULL,
    `request_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversation_participants` (
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `last_read_message_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`conversation_id`, `user_id`),
    KEY `idx_conversation_participants_user` (`user_id`),
    CONSTRAINT `fk_conversation_participants_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_conversation_participants_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `body` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_messages_conversation_id_id` (`conversation_id`, `id`),
    KEY `idx_messages_sender_id` (`sender_id`),
    CONSTRAINT `fk_messages_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_messages_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 2. MODULE MÉDICAL — Fiches médicales & Ordonnances
-- =====================================================================

CREATE TABLE IF NOT EXISTS `FicheMedicale` (
    `id_fiche` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type_sanguin` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `maladies` TEXT NOT NULL,
    `description` TEXT NOT NULL,
    `date` DATE NOT NULL,
    `id_user` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_fiche`),
    KEY `idx_fiche_user` (`id_user`),
    KEY `idx_fiche_date` (`date`),
    CONSTRAINT `fk_fiche_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Ordonnance` (
    `id_ordonnance` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `medicaments` TEXT NOT NULL,
    `date` DATE NOT NULL,
    `conseils` TEXT NOT NULL,
    `id_fiche` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_ordonnance`),
    KEY `idx_ordonnance_date` (`date`),
    KEY `idx_ordonnance_fiche` (`id_fiche`),
    CONSTRAINT `fk_ordonnance_fiche`
        FOREIGN KEY (`id_fiche`) REFERENCES `FicheMedicale` (`id_fiche`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 3. MODULE RENDEZ-VOUS, CRÉNEAUX & MÉDECINS (Ameni)
-- =====================================================================

CREATE TABLE IF NOT EXISTS `medecin` (
    `id_medecin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(50) NOT NULL,
    `prenom` VARCHAR(50) NOT NULL,
    `specialite` VARCHAR(60) NOT NULL,
    `id_service` INT NOT NULL,
    `telephone` VARCHAR(15) NULL,
    `email` VARCHAR(150) NULL UNIQUE,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_medecin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `creneau` (
    `id_horaire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_service` INT NOT NULL,
    `date` DATE NOT NULL,
    `heure` TIME NOT NULL,
    `recurrence` ENUM('aucune', 'hebdomadaire', 'mensuelle') NOT NULL DEFAULT 'aucune',
    `disponibilite` TINYINT(1) NOT NULL DEFAULT 1,
    `id_medecin` INT UNSIGNED NULL,
    PRIMARY KEY (`id_horaire`),
    UNIQUE KEY `uq_creneau` (`id_service`, `date`, `heure`),
    KEY `idx_creneau_medecin` (`id_medecin`),
    CONSTRAINT `fk_creneau_medecin`
        FOREIGN KEY (`id_medecin`) REFERENCES `medecin` (`id_medecin`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rendez_vous` (
    `id_rendez_vous` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_patient` INT UNSIGNED NOT NULL,
    `id_horaire` INT UNSIGNED NOT NULL,
    `motif` VARCHAR(255) NOT NULL,
    `piece_jointe` VARCHAR(255) NULL,
    `statut` ENUM('actif', 'annule') NOT NULL DEFAULT 'actif',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_rendez_vous`),
    KEY `idx_rdv_patient` (`id_patient`),
    KEY `idx_rdv_horaire` (`id_horaire`),
    CONSTRAINT `fk_rdv_patient`
        FOREIGN KEY (`id_patient`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rdv_horaire`
        FOREIGN KEY (`id_horaire`) REFERENCES `creneau` (`id_horaire`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 4. MODULE ARTICLES, COMMENTAIRES, DONS DE SANG, NOTIFICATIONS & CHATBOT (Ahmed & Aziz)
-- Authentification unifiée sur la table `users` (sans don_users ni don_admin_credentials)
-- =====================================================================

CREATE TABLE IF NOT EXISTS `article` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(150) NOT NULL UNIQUE,
    `contenu` TEXT NOT NULL,
    `categorie` VARCHAR(60) NOT NULL,
    `statut` ENUM('brouillon', 'publie') NOT NULL DEFAULT 'brouillon',
    `author_id` INT UNSIGNED NULL,
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_article_author` (`author_id`),
    CONSTRAINT `fk_article_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commentaire` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `article_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `auteur` VARCHAR(80) NOT NULL,
    `contenu` TEXT NOT NULL,
    `statut` ENUM('en_attente', 'valide', 'rejete') NOT NULL DEFAULT 'en_attente',
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_commentaire_article` (`article_id`),
    KEY `idx_commentaire_user` (`user_id`),
    CONSTRAINT `fk_commentaire_article`
        FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_commentaire_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `demande_don` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL,
    `nom` VARCHAR(80) NOT NULL,
    `type_sang` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `quantite` TINYINT UNSIGNED NOT NULL,
    `image` VARCHAR(120) NULL,
    `statut` ENUM('en_attente', 'validee', 'rejetee') NOT NULL DEFAULT 'en_attente',
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_demande_user` (`user_id`),
    CONSTRAINT `fk_demande_don_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `don_email_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipient` VARCHAR(190) NOT NULL,
    `subject` VARCHAR(190) NOT NULL,
    `status` ENUM('sent', 'failed') NOT NULL,
    `error_message` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_don_email_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chatbot_conversations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL,
    `owner_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_chatbot_conversation_owner` (`owner_hash`, `updated_at`),
    KEY `idx_chatbot_conversation_user` (`user_id`),
    CONSTRAINT `fk_chatbot_conversation_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chatbot_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `role` ENUM('user', 'assistant') NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_chatbot_message_conversation` (`conversation_id`, `id`),
    CONSTRAINT `fk_chatbot_message_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `chatbot_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 5. MODULE SPONSORS & ÉVÉNEMENTS (Yassmine — version enrichie)
-- =====================================================================

CREATE TABLE IF NOT EXISTS `Sponsor` (
    `idS` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(150) NOT NULL,
    `date_debut` DATE NOT NULL,
    `date_fin` DATE NOT NULL,
    `site_web` VARCHAR(255) NOT NULL,
    `logo` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `categorie` VARCHAR(100) NOT NULL DEFAULT 'Autre',
    `type_partenariat` VARCHAR(100) NOT NULL DEFAULT 'Prospect',
    `est_prospect` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`idS`),
    CONSTRAINT `chk_sponsor_dates` CHECK (`date_fin` > `date_debut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Evenement` (
    `idE` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `date` DATE NOT NULL,
    `sujet` VARCHAR(200) NOT NULL,
    `type` VARCHAR(100) NOT NULL,
    `secteur` VARCHAR(150) NOT NULL,
    `payant` TINYINT(1) NOT NULL DEFAULT 0,
    `montant` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `affiche` VARCHAR(255) DEFAULT NULL,
    `en_ligne` TINYINT(1) NOT NULL DEFAULT 0,
    `lien` VARCHAR(500) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `heure` TIME DEFAULT NULL,
    `lieu` VARCHAR(200) DEFAULT NULL,
    `participants_max` INT UNSIGNED DEFAULT NULL,
    `statut` VARCHAR(20) NOT NULL DEFAULT 'a_venir',
    `idS` INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (`idE`),
    KEY `idx_evenement_sponsor` (`idS`),
    CONSTRAINT `chk_evenement_montant` CHECK (`montant` >= 0),
    CONSTRAINT `fk_evenement_sponsor`
        FOREIGN KEY (`idS`) REFERENCES `Sponsor` (`idS`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Evenement_Sponsor` (
    `idE` INT UNSIGNED NOT NULL,
    `idS` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`idE`, `idS`),
    CONSTRAINT `fk_evenement_sponsor_liaison_evenement`
        FOREIGN KEY (`idE`) REFERENCES `Evenement` (`idE`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_evenement_sponsor_liaison_sponsor`
        FOREIGN KEY (`idS`) REFERENCES `Sponsor` (`idS`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 6. MODULE ACTIVITÉS, ADHÉRENTS, ABONNEMENTS & RÉCLAMATIONS (Sarra)
-- Tables activity, member et subscription reconstituées d'après les contrôleurs PHP
-- =====================================================================

CREATE TABLE IF NOT EXISTS `activity` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `category` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `day` VARCHAR(100) NOT NULL,
    `time` VARCHAR(50) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `spots` VARCHAR(100) NOT NULL DEFAULT 'Disponible',
    `badge` VARCHAR(100) NOT NULL DEFAULT '',
    `status` VARCHAR(60) NOT NULL DEFAULT 'active',
    `promotion` TINYINT(1) NOT NULL DEFAULT 0,
    `places` INT NOT NULL DEFAULT 10,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_member_user` (`user_id`),
    CONSTRAINT `fk_member_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscription` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_id` INT UNSIGNED NOT NULL,
    `activity_id` INT UNSIGNED NOT NULL,
    `subscription_date` DATE NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_member_activity` (`member_id`, `activity_id`),
    KEY `idx_subscription_activity` (`activity_id`),
    CONSTRAINT `fk_subscription_member`
        FOREIGN KEY (`member_id`) REFERENCES `member` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_subscription_activity`
        FOREIGN KEY (`activity_id`) REFERENCES `activity` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reclamation` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `patient_id` INT UNSIGNED NULL,
    `nom_patient` VARCHAR(120) NOT NULL,
    `email_patient` VARCHAR(150) NOT NULL,
    `objet` VARCHAR(180) NOT NULL,
    `contenu` TEXT NOT NULL,
    `fichier_vocal` VARCHAR(255) NULL DEFAULT NULL,
    `statut` ENUM('nouvelle', 'en_cours', 'resolue') NOT NULL DEFAULT 'nouvelle',
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reclamation_patient` (`patient_id`),
    KEY `idx_reclamation_statut` (`statut`),
    CONSTRAINT `fk_reclamation_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reponse` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_reclamation` INT UNSIGNED NOT NULL,
    `author_id` INT UNSIGNED NULL,
    `auteur` VARCHAR(120) NOT NULL,
    `role_auteur` ENUM('patient', 'service') NOT NULL DEFAULT 'service',
    `contenu` TEXT NOT NULL,
    `lu` TINYINT(1) NOT NULL DEFAULT 0,
    `date_reponse` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reponse_reclamation` (`id_reclamation`),
    KEY `idx_reponse_author` (`author_id`),
    CONSTRAINT `fk_reponse_reclamation`
        FOREIGN KEY (`id_reclamation`) REFERENCES `reclamation` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reponse_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 7. DONNÉES DE DÉMONSTRATION (environnement local uniquement)
-- Mots de passe documentés dans README.md
-- =====================================================================

INSERT IGNORE INTO `users` (`id`, `username`, `first_name`, `last_name`, `email`, `password`, `role`, `phone`, `email_verified_at`) VALUES
(1, 'admin', 'Admin', 'Répit Santé', 'admin@repitsante.tn', '$2y$10$Q7urQyC8.l9GAnGh5QdXMunKl3w2ozqciu0J5nBLeGlxR8jfyeEDG', 'admin', '+21671000001', NOW()),
(2, 'dr_amina', 'Amina', 'Ben Salem', 'medecin@repitsante.tn', '$2y$10$k9ZoQuhEFcloMXVTMYs/6ehhow.5.wRFJ/L.gdr3MTiAekVcBPfI.', 'medecin', '+21671000002', NOW()),
(3, 'patient_demo', 'Youssef', 'Trabelsi', 'patient@repitsante.tn', '$2y$10$nuVMIeFkOjZEjtQYaF/ddOWzLHbM7iMAacyQaQZeKUQWjSsbp1dWO', 'user', '+21671000003', NOW()),
(4, 'service_demo', 'Sarra', 'Responsable Service', 'service@repitsante.tn', '$2y$10$ihSsrxpiDL6sDaC4Nkf5buGvmHKlEZai1kRZ.O2U6lFi2zlFFbWGm', 'responsable_service', '+21671000004', NOW()),
(5, 'patient_leila', 'Leila', 'Mansouri', 'leila@repitsante.tn', '$2y$10$nuVMIeFkOjZEjtQYaF/ddOWzLHbM7iMAacyQaQZeKUQWjSsbp1dWO', 'user', '+21671000005', NOW());

-- Fiches médicales & Ordonnances
INSERT IGNORE INTO `FicheMedicale` (`id_fiche`, `type_sanguin`, `maladies`, `description`, `date`, `id_user`) VALUES
(1, 'A+', 'Hypertension légère', 'Suivi médical trimestriel coordonné.', '2026-10-15', 3),
(2, 'O-', 'Allergie saisonnière', 'Bilan préventif et suivi respiratoire.', '2026-11-02', 5);

INSERT IGNORE INTO `Ordonnance` (`id_ordonnance`, `medicaments`, `date`, `conseils`, `id_fiche`) VALUES
(1, 'Amlodipine 5mg (1 comprimé le matin)', '2026-10-15', 'Surveillance tensionnelle hebdomadaire et marche quotidienne douce.', 1),
(2, 'Cétirizine 10mg (1 comprimé le soir si besoin)', '2026-11-02', 'Hydratation régulière et renouvellement sous 3 mois.', 2);

-- Médecins & Créneaux & Rendez-vous
INSERT IGNORE INTO `medecin` (`id_medecin`, `nom`, `prenom`, `specialite`, `id_service`, `telephone`, `email`, `actif`) VALUES
(1, 'Ben Salem', 'Amina', 'Médecine générale', 1, '71000002', 'medecin@repitsante.tn', 1),
(2, 'Khelifi', 'Karim', 'Cardiologie', 2, '71000012', 'k.khelifi@repitsante.tn', 1),
(3, 'Gharbi', 'Nadia', 'Psychologie & soutien', 3, '71000013', 'n.gharbi@repitsante.tn', 1);

INSERT IGNORE INTO `creneau` (`id_horaire`, `id_service`, `date`, `heure`, `recurrence`, `disponibilite`, `id_medecin`) VALUES
(1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', 'hebdomadaire', 0, 1),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:30:00', 'aucune', 1, 1),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '14:00:00', 'aucune', 1, 2),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '11:00:00', 'mensuelle', 1, 3),
(5, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '09:30:00', 'aucune', 1, 2);

INSERT IGNORE INTO `rendez_vous` (`id_rendez_vous`, `id_patient`, `id_horaire`, `motif`, `statut`) VALUES
(1, 3, 1, 'Bilan de suivi tensionnel trimestriel', 'actif');

-- Articles, Commentaires & Dons de sang
INSERT IGNORE INTO `article` (`id`, `titre`, `contenu`, `categorie`, `statut`, `author_id`) VALUES
(1, 'Bouger à son rythme : l''activité physique adaptée', 'L''activité physique adaptée s''adresse à toutes et à tous, quels que soient l''âge, la condition physique ou le handicap. Elle commence par des gestes simples : quelques minutes d''étirements assis, une marche courte, de la respiration guidée. L''essentiel est de choisir un rythme qui respecte votre corps et d''augmenter la durée très progressivement, avec l''avis d''un professionnel de santé si besoin.', 'Activité physique adaptée', 'publie', 1),
(2, 'Parler de santé mentale sans tabou', 'Un trouble anxieux ou dépressif n''est ni une faiblesse ni un manque de volonté. En parler à un proche, à un médecin ou à une ligne d''écoute est une première étape qui compte. Cet article rappelle quelques repères pour reconnaître les signaux d''alerte, soutenir quelqu''un sans le juger et trouver un accompagnement près de chez soi.', 'Santé mentale', 'publie', 1),
(3, 'Sommeil et troubles sensoriels : conseils pratiques', 'Texte en cours de rédaction par l''équipe éditoriale Répit Santé.', 'Sommeil', 'brouillon', 1);

INSERT IGNORE INTO `commentaire` (`id`, `article_id`, `user_id`, `auteur`, `contenu`, `statut`) VALUES
(1, 1, 5, 'Leila Mansouri', 'Merci, les exercices assis sont exactement ce qu''il me fallait.', 'valide'),
(2, 1, 3, 'Youssef Trabelsi', 'Pourriez-vous ajouter des exemples pour les personnes en fauteuil ?', 'en_attente'),
(3, 2, 5, 'Leila Mansouri', 'Article rassurant et clair, merci de l''avoir partagé.', 'valide');

INSERT IGNORE INTO `demande_don` (`id`, `user_id`, `nom`, `type_sang`, `quantite`, `statut`) VALUES
(1, 3, 'Youssef Trabelsi', 'O-', 2, 'validee'),
(2, 5, 'Leila Mansouri', 'A+', 3, 'en_attente');

-- Activités, Adhérents, Abonnements & Réclamations (Sarra)
INSERT IGNORE INTO `activity` (`id`, `name`, `category`, `description`, `day`, `time`, `price`, `spots`, `badge`, `status`, `promotion`, `places`) VALUES
(1, 'Yoga doux adapté', 'Bien-être', 'Séance de relaxation et mobilité articulaire accessible à tous.', 'Lundi', '10:00', 0.00, '12 places', 'Gratuit', 'active', 0, 12),
(2, 'Marche santé accompagnée', 'Activité physique', 'Parcours plat en groupe encadré par un professionnel.', 'Mercredi', '09:30', 10.00, '8 places', 'Populaire', 'active', 1, 8),
(3, 'Atelier nutrition équilibrée', 'Prévention', 'Conseils pratiques pour composer des repas sains au quotidien.', 'Vendredi', '15:00', 15.00, '15 places', 'Nouveau', 'active', 0, 15);

INSERT IGNORE INTO `member` (`id`, `user_id`, `first_name`, `last_name`, `email`) VALUES
(1, 3, 'Youssef', 'Trabelsi', 'patient@repitsante.tn'),
(2, 5, 'Leila', 'Mansouri', 'leila@repitsante.tn');

INSERT IGNORE INTO `subscription` (`id`, `member_id`, `activity_id`, `subscription_date`) VALUES
(1, 1, 1, CURDATE()),
(2, 2, 2, CURDATE());

INSERT IGNORE INTO `reclamation` (`id`, `patient_id`, `nom_patient`, `email_patient`, `objet`, `contenu`, `statut`) VALUES
(1, 3, 'Youssef Trabelsi', 'patient@repitsante.tn', 'Question sur un créneau de suivi', 'Bonjour, est-il possible d''avancer mon prochain créneau de suivi cardiologique ?', 'en_cours'),
(2, 5, 'Leila Mansouri', 'leila@repitsante.tn', 'Inscription atelier bien-être', 'Je souhaite confirmer mon inscription à l''atelier de vendredi.', 'nouvelle');

INSERT IGNORE INTO `reponse` (`id`, `id_reclamation`, `author_id`, `auteur`, `role_auteur`, `contenu`) VALUES
(1, 1, 4, 'Sarra Responsable Service', 'service', 'Bonjour Youssef, nous vérifions les disponibilités du Dr Khelifi et revenons vers vous rapidement.');

-- Sponsors, Événements et liaisons Evenement_Sponsor (Yassmine)
-- Données de démonstration. Les sponsors sont des prospects, jamais des partenaires confirmés.

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Decathlon Tunisia', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.decathlon.tn/', 'Modules/SponsorsEvents/views/assets/img/sponsors/decathlon.svg',
       'Marque de matériel sportif proposant des équipements pour les activités universitaires.',
       'Equipement sportif', 'Fourniture d’équipements', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Decathlon Tunisia');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Adidas', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.adidas.tn/', 'Modules/SponsorsEvents/views/assets/img/sponsors/adidas.svg',
       'Marque internationale de vêtements et chaussures dédiés au sport.',
       'Vêtements sportifs', 'Tenues et récompenses', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Adidas');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Nike', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.nike.com/', 'Modules/SponsorsEvents/views/assets/img/sponsors/nike.svg',
       'Marque internationale spécialisée dans les équipements et vêtements sportifs.',
       'Equipement sportif', 'Dotations et visibilité', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Nike');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Infiny Nutrition', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.infinynutrition.com/', 'Modules/SponsorsEvents/views/assets/img/sponsors/infiny.svg',
       'Marque de nutrition sportive ciblant la récupération et la performance.',
       'Nutrition sportive', 'Ravitaillement et conseils', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Infiny Nutrition');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Dell Technologies', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.dell.com/', 'Modules/SponsorsEvents/views/assets/img/sponsors/dell.svg',
       'Entreprise technologique pouvant accompagner les compétitions e-sport et numériques.',
       'Technologie', 'Equipement informatique', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Dell Technologies');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Tunisie Telecom', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.tunisietelecom.tn/', 'Modules/SponsorsEvents/views/assets/img/sponsors/tunisie-telecom.svg',
       'Opérateur tunisien pouvant soutenir la connectivité des événements universitaires.',
       'Télécommunications', 'Connectivité et communication', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Tunisie Telecom');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Délice Danone', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.delice.tn/', 'Modules/SponsorsEvents/views/assets/img/sponsors/delice.svg',
       'Marque tunisienne de boissons et produits alimentaires adaptée aux journées sportives.',
       'Boissons locales', 'Ravitaillement', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Délice Danone');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Ooredoo Tunisie', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.ooredoo.tn/', 'Modules/SponsorsEvents/views/assets/img/sponsors/ooredoo.svg',
       'Opérateur tunisien proposant des solutions de connectivité pour les événements étudiants.',
       'Télécommunications', 'Communication et connectivité', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Ooredoo Tunisie');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Tournoi de football inter-universités', 'Football', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/football.svg', 0, NULL,
       'Une compétition conviviale réunissant les équipes universitaires dans un tournoi à élimination directe.',
       '09:00:00', 'Stade universitaire', 128, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Decathlon Tunisia' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Tournoi de football inter-universités');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Journée sportive et compétitions', 'Multisports', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/multisports.svg', 0, NULL,
       'Une journée ouverte avec relais, défis sportifs, ateliers de mobilité et animations pour tous les niveaux.',
       '08:30:00', 'Campus principal', 300, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Délice Danone' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Journée sportive et compétitions');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Challenge basketball universitaire', 'Basketball', 'Université',
       1, 5.00, 'Modules/SponsorsEvents/views/assets/img/events/basketball.svg', 0, NULL,
       'Un challenge 3x3 rythmé avec phases de poules, finales et remise de trophées.',
       '10:00:00', 'Gymnase universitaire', 96, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Nike' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Challenge basketball universitaire');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'Marathon universitaire campus', 'Course', 'Université',
       1, 8.00, 'Modules/SponsorsEvents/views/assets/img/events/course.svg', 0, NULL,
       'Un parcours urbain sécurisé avec courses 5 km, 10 km et marche sportive.',
       '07:30:00', 'Boucle du campus', 500, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Infiny Nutrition' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Marathon universitaire campus');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 35 DAY), 'Fitness Day', 'Fitness', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/fitness.svg', 0, NULL,
       'Des ateliers HIIT, yoga, mobilité et renforcement encadrés par des coachs.',
       '09:30:00', 'Salle de sport du campus', 180, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Adidas' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Fitness Day');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 42 DAY), 'Tournoi de volleyball inter-universités', 'Volleyball', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/volleyball.svg', 0, NULL,
       'Une compétition mixte en poules puis en phases finales avec arbitrage étudiant.',
       '10:30:00', 'Gymnase central', 120, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Decathlon Tunisia' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Tournoi de volleyball inter-universités');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 49 DAY), 'Journée découverte des sports', 'Découverte', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/decouverte.svg', 0, NULL,
       'Des initiations accessibles à la lutte, l’escrime, l’escalade, la danse et le tennis.',
       '09:00:00', 'Pôle sportif universitaire', 240, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Tunisie Telecom' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Journée découverte des sports');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT CURDATE(), 'Gaming & E-sport Tournament', 'E-sport', 'Université',
       1, 3.00, 'Modules/SponsorsEvents/views/assets/img/events/esport.svg', 0, NULL,
       'Un tournoi universitaire sur plusieurs jeux avec espaces spectateurs et diffusion locale.',
       '14:00:00', 'Lab numérique du campus', 160, 'en_cours',
       (SELECT idS FROM Sponsor WHERE nom = 'Dell Technologies' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Gaming & E-sport Tournament');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Festival sportif universitaire', 'Multisports', 'Université',
       0, 0, 'Modules/SponsorsEvents/views/assets/img/events/festival.svg', 0, NULL,
       'Une précédente édition réunissant démonstrations, compétitions et rencontres estudiantines.',
       '10:00:00', 'Campus principal', 350, 'termine',
       (SELECT idS FROM Sponsor WHERE nom = 'Ooredoo Tunisie' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Festival sportif universitaire');

INSERT IGNORE INTO Evenement_Sponsor (idE, idS)
SELECT idE, idS FROM Evenement WHERE idS IS NOT NULL;
