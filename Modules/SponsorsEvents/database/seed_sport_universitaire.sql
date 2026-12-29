-- Données de démonstration. Les sponsors sont des prospects, jamais des partenaires confirmés.

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Decathlon Tunisia', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.decathlon.tn/', 'views/assets/img/sponsors/decathlon.svg',
       'Marque de matériel sportif proposant des équipements pour les activités universitaires.',
       'Equipement sportif', 'Fourniture d’équipements', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Decathlon Tunisia');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Adidas', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.adidas.tn/', 'views/assets/img/sponsors/adidas.svg',
       'Marque internationale de vêtements et chaussures dédiés au sport.',
       'Vêtements sportifs', 'Tenues et récompenses', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Adidas');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Nike', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.nike.com/', 'views/assets/img/sponsors/nike.svg',
       'Marque internationale spécialisée dans les équipements et vêtements sportifs.',
       'Equipement sportif', 'Dotations et visibilité', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Nike');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Infiny Nutrition', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.infinynutrition.com/', 'views/assets/img/sponsors/infiny.svg',
       'Marque de nutrition sportive ciblant la récupération et la performance.',
       'Nutrition sportive', 'Ravitaillement et conseils', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Infiny Nutrition');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Dell Technologies', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.dell.com/', 'views/assets/img/sponsors/dell.svg',
       'Entreprise technologique pouvant accompagner les compétitions e-sport et numériques.',
       'Technologie', 'Equipement informatique', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Dell Technologies');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Tunisie Telecom', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.tunisietelecom.tn/', 'views/assets/img/sponsors/tunisie-telecom.svg',
       'Opérateur tunisien pouvant soutenir la connectivité des événements universitaires.',
       'Télécommunications', 'Connectivité et communication', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Tunisie Telecom');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Délice Danone', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.delice.tn/', 'views/assets/img/sponsors/delice.svg',
       'Marque tunisienne de boissons et produits alimentaires adaptée aux journées sportives.',
       'Boissons locales', 'Ravitaillement', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Délice Danone');

INSERT INTO Sponsor (nom, date_debut, date_fin, site_web, logo, description, categorie, type_partenariat, est_prospect)
SELECT 'Ooredoo Tunisie', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY),
       'https://www.ooredoo.tn/', 'views/assets/img/sponsors/ooredoo.svg',
       'Opérateur tunisien proposant des solutions de connectivité pour les événements étudiants.',
       'Télécommunications', 'Communication et connectivité', 1
WHERE NOT EXISTS (SELECT 1 FROM Sponsor WHERE nom = 'Ooredoo Tunisie');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Tournoi de football inter-universités', 'Football', 'Université',
       0, 0, 'views/assets/img/events/football.svg', 0, NULL,
       'Une compétition conviviale réunissant les équipes universitaires dans un tournoi à élimination directe.',
       '09:00:00', 'Stade universitaire', 128, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Decathlon Tunisia' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Tournoi de football inter-universités');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Journée sportive et compétitions', 'Multisports', 'Université',
       0, 0, 'views/assets/img/events/multisports.svg', 0, NULL,
       'Une journée ouverte avec relais, défis sportifs, ateliers de mobilité et animations pour tous les niveaux.',
       '08:30:00', 'Campus principal', 300, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Délice Danone' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Journée sportive et compétitions');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Challenge basketball universitaire', 'Basketball', 'Université',
       1, 5.00, 'views/assets/img/events/basketball.svg', 0, NULL,
       'Un challenge 3x3 rythmé avec phases de poules, finales et remise de trophées.',
       '10:00:00', 'Gymnase universitaire', 96, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Nike' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Challenge basketball universitaire');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'Marathon universitaire campus', 'Course', 'Université',
       1, 8.00, 'views/assets/img/events/course.svg', 0, NULL,
       'Un parcours urbain sécurisé avec courses 5 km, 10 km et marche sportive.',
       '07:30:00', 'Boucle du campus', 500, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Infiny Nutrition' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Marathon universitaire campus');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 35 DAY), 'Fitness Day', 'Fitness', 'Université',
       0, 0, 'views/assets/img/events/fitness.svg', 0, NULL,
       'Des ateliers HIIT, yoga, mobilité et renforcement encadrés par des coachs.',
       '09:30:00', 'Salle de sport du campus', 180, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Adidas' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Fitness Day');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 42 DAY), 'Tournoi de volleyball inter-universités', 'Volleyball', 'Université',
       0, 0, 'views/assets/img/events/volleyball.svg', 0, NULL,
       'Une compétition mixte en poules puis en phases finales avec arbitrage étudiant.',
       '10:30:00', 'Gymnase central', 120, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Decathlon Tunisia' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Tournoi de volleyball inter-universités');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_ADD(CURDATE(), INTERVAL 49 DAY), 'Journée découverte des sports', 'Découverte', 'Université',
       0, 0, 'views/assets/img/events/decouverte.svg', 0, NULL,
       'Des initiations accessibles à la lutte, l’escrime, l’escalade, la danse et le tennis.',
       '09:00:00', 'Pôle sportif universitaire', 240, 'a_venir',
       (SELECT idS FROM Sponsor WHERE nom = 'Tunisie Telecom' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Journée découverte des sports');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT CURDATE(), 'Gaming & E-sport Tournament', 'E-sport', 'Université',
       1, 3.00, 'views/assets/img/events/esport.svg', 0, NULL,
       'Un tournoi universitaire sur plusieurs jeux avec espaces spectateurs et diffusion locale.',
       '14:00:00', 'Lab numérique du campus', 160, 'en_cours',
       (SELECT idS FROM Sponsor WHERE nom = 'Dell Technologies' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Gaming & E-sport Tournament');

INSERT INTO Evenement (`date`, sujet, `type`, secteur, payant, montant, affiche, en_ligne, lien,
                       description, heure, lieu, participants_max, statut, idS)
SELECT DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Festival sportif universitaire', 'Multisports', 'Université',
       0, 0, 'views/assets/img/events/festival.svg', 0, NULL,
       'Une précédente édition réunissant démonstrations, compétitions et rencontres estudiantines.',
       '10:00:00', 'Campus principal', 350, 'termine',
       (SELECT idS FROM Sponsor WHERE nom = 'Ooredoo Tunisie' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE sujet = 'Festival sportif universitaire');

INSERT IGNORE INTO Evenement_Sponsor (idE, idS)
SELECT idE, idS FROM Evenement WHERE idS IS NOT NULL;
