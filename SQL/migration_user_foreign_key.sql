-- A executer uniquement lors de l'integration au vrai module User.
-- Avant cette migration, remplacer les id_user fictifs 9001/9002 par des identifiants
-- reels existants. Cette cle cible la table User dans la base repit_sante existante.
-- Les deux bases doivent etre sur le meme serveur MySQL. Adapter les noms au besoin.
USE repitsante_medical;

ALTER TABLE FicheMedicale
    ADD CONSTRAINT fk_fiche_user
    FOREIGN KEY (id_user) REFERENCES repit_sante.`User` (id_user)
    ON UPDATE CASCADE
    ON DELETE RESTRICT;
