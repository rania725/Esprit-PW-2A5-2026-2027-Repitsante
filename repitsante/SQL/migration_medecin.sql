-- Migration : ajoute l'entité Médecin à une base repit_sante_rdv DÉJÀ importée
-- (à exécuter UNE SEULE FOIS : phpMyAdmin > base repit_sante_rdv > onglet SQL > coller > Exécuter)
USE repit_sante_rdv;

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

ALTER TABLE creneau ADD COLUMN id_medecin INT NULL;
ALTER TABLE creneau ADD CONSTRAINT fk_creneau_medecin
  FOREIGN KEY (id_medecin) REFERENCES medecin(id_medecin) ON DELETE RESTRICT;

INSERT INTO medecin (nom, prenom, specialite, id_service, telephone, email, actif) VALUES
('Ben Salah', 'Amel',  'Biologie médicale', 1, '71111111', 'amel.bensalah@repitsante.tn', 1),
('Trabelsi',  'Karim', 'Radiologue',        2, '71222222', 'karim.trabelsi@repitsante.tn', 1),
('Gharbi',    'Sonia', 'Médecine générale', 3, '71333333', 'sonia.gharbi@repitsante.tn', 1),
('Mansour',   'Walid', 'Cardiologue',       3, NULL,       NULL, 1);

-- Affecte un médecin du même service aux créneaux existants
UPDATE creneau SET id_medecin = (SELECT id_medecin FROM medecin WHERE medecin.id_service = creneau.id_service ORDER BY id_medecin LIMIT 1);
