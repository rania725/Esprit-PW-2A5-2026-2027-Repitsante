CREATE DATABASE IF NOT EXISTS sante_inclusive CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sante_inclusive;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS article (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL UNIQUE,
  contenu TEXT NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  statut ENUM('brouillon','publie') NOT NULL DEFAULT 'brouillon',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commentaire (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  auteur VARCHAR(80) NOT NULL,
  contenu TEXT NOT NULL,
  statut ENUM('en_attente','valide','rejete') NOT NULL DEFAULT 'en_attente',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_commentaire_article FOREIGN KEY (article_id)
    REFERENCES article(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO article (titre, contenu, categorie, statut) VALUES
('Bouger à son rythme : l''activité physique adaptée',
 'L''activité physique adaptée s''adresse à toutes et à tous, quels que soient l''âge, la condition physique ou le handicap. Elle commence par des gestes simples : quelques minutes d''étirements assis, une marche courte, de la respiration guidée. L''essentiel est de choisir un rythme qui respecte votre corps et d''augmenter la durée très progressivement, avec l''avis d''un professionnel de santé si besoin.',
 'Activité physique adaptée', 'publie'),
('Parler de santé mentale sans tabou',
 'Un trouble anxieux ou dépressif n''est ni une faiblesse ni un manque de volonté. En parler à un proche, à un médecin ou à une ligne d''écoute est une première étape qui compte. Cet article rappelle quelques repères pour reconnaître les signaux d''alerte, soutenir quelqu''un sans le juger et trouver un accompagnement près de chez soi.',
 'Santé mentale', 'publie'),
('Brouillon : sommeil et troubles sensoriels',
 'Texte en cours de rédaction.', 'Sommeil', 'brouillon');

INSERT INTO commentaire (article_id, auteur, contenu, statut) VALUES
(1, 'Amel', 'Merci, les exercices assis sont exactement ce qu''il me fallait.', 'valide'),
(1, 'Karim', 'Pourriez-vous ajouter des exemples pour les personnes en fauteuil ?', 'en_attente'),
(2, 'Sana', 'Article rassurant et clair, merci de l''avoir partagé.', 'valide');

-- Module Demande de don (sang)
CREATE TABLE IF NOT EXISTS demande_don (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  type_sang ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  quantite TINYINT UNSIGNED NOT NULL,
  image VARCHAR(120) NULL,
  statut ENUM('en_attente','validee','rejetee') NOT NULL DEFAULT 'en_attente',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO demande_don (nom, type_sang, quantite, statut) VALUES
('Samir B.', 'O-', 2, 'validee'),
('Leila M.', 'A+', 3, 'en_attente');
