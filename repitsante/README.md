# Répit Santé — CRUD Médecin, Créneau, Rendez-vous + Calendrier + Chatbot

## Installation
1. Copier le dossier dans `htdocs` (XAMPP/WAMP). PHP 8.1 minimum.
2. phpMyAdmin → onglet SQL → importer `SQL/schema.sql` (crée la base `repit_sante_rdv`, les tables et des données fictives).
3. Adapter si besoin l'utilisateur/mot de passe MySQL dans `config/database.php`.
4. Ouvrir `http://localhost/repitsante/index.php`.

## Comptes de démonstration
| Rôle | Email | Mot de passe |
|---|---|---|
| Admin (Back Office) | admin@repitsante.tn | Admin@1234 |
| Patient (Front Office) | patient@repitsante.tn | User@1234 |

## Ajouts (demande de la prof)
- **CRUD Médecin** (Back Office) : `Models/MedecinModel.php`, `Controller/MedecinController.php`, `Views/Medecin/`. Recherche, filtre par service et **tri** des colonnes. Lien : `creneau.id_medecin → medecin.id_medecin` (un médecin a plusieurs créneaux).
  Règles : nom/prénom en lettres (2–50), spécialité 3–60, téléphone 8 chiffres, email unique, service figé si le médecin a des créneaux, désactivation refusée s'il a des rendez-vous à venir, suppression refusée s'il a des créneaux. Un créneau ne peut recevoir qu'un médecin actif du même service, et jamais deux créneaux au même moment pour un médecin.
- **Calendrier** (`?action=calendrier`) : vue mensuelle. Admin : tous les créneaux (libres / réservés). Patient : créneaux libres à réserver + ses rendez-vous.
- **Chatbot** (bulle en bas à droite, patient et admin) : assistant à règles, répond avec les vraies données (créneaux libres, médecins, mes rendez-vous, règles). `Controller/ChatbotController.php` + `assets/js/chatbot.js`, sans service externe.
- Base déjà importée ? Exécuter **`SQL/migration_medecin.sql`** (une seule fois). Nouvelle installation : `SQL/schema.sql` contient déjà tout.

## Entités et jointure
- `medecin` (id_medecin, nom, prenom, specialite, id_service, telephone, email, actif)
- `creneau` (id_horaire, id_service, date, heure, recurrence, disponibilite, id_medecin → medecin)
- `rendez_vous` (id_rendez_vous, id_patient → users.id, id_horaire → creneau.id_horaire, motif, piece_jointe, statut)
- Jointure : `rendez_vous JOIN creneau ON id_horaire JOIN users ON id_patient LEFT JOIN medecin ON creneau.id_medecin`

## CRUD
| | Front Office (patient) | Back Office (admin) |
|---|---|---|
| Créneau | Lire (créneaux libres) | Créer, lire, modifier, supprimer |
| Médecin | Lire (nom affiché sur les créneaux) | Créer, lire (recherche, filtre, tri), modifier, supprimer |
| Rendez-vous | Créer, lire, modifier, annuler | Créer, lire (jointure + filtres), modifier, supprimer |

## Règles métiers
**Créneau** : date non passée, pas de dimanche, heure entre 08:00 et 17:30 par pas de 15 min, unicité (service + date + heure), un créneau réservé ne peut pas être déplacé ni rouvert à la main, suppression refusée si des rendez-vous y sont liés.
**Rendez-vous** : seul un créneau libre et futur est réservable (transaction avec verrou), le créneau devient indisponible à la réservation puis redevient libre à l'annulation ou à la suppression, pas deux rendez-vous actifs au même moment pour un patient, annulation patient interdite à moins de 24 h, motif de 5 à 255 caractères, pièce jointe PDF/JPG/PNG de 2 Mo max.

## Validation
- JavaScript : `assets/js/validation.js` (attributs `data-*` sur les formulaires).
- PHP : dans les contrôleurs (référence côté serveur).

## Sécurité (workshop)
PDO + requêtes préparées, `password_verify`, session sécurisée + expiration 30 min, `requireRole()` sur chaque page, jeton CSRF sur tous les POST, `htmlspecialchars` en sortie, en-têtes HTTP de sécurité, upload contrôlé par type MIME réel.

## Structure (une table = ses propres fichiers)
```
index.php                      routeur : lit ?action=... et appelle un contrôleur
config/                        database.php, helpers.php, services.php
Models/
  CreneauModel.php             table creneau
  RendezVousModel.php          table rendez_vous
  UserModel.php                table users
Controller/
  CreneauController.php        CRUD + règles métiers + pages (back office) de creneau
  RendezVousController.php     CRUD + règles métiers + pages (front et back office) de rendez_vous
  AuthController.php           connexion, sessions, rôles, CSRF
  HomeController.php           accueil patient et tableau de bord admin
Views/
  Creneau/      admin_list.php, admin_form.php
  RendezVous/   front_list.php, front_form.php, admin_list.php, admin_form.php
  Home/         accueil.php, dashboard.php
  Auth/         login.php
  Layouts/      front.php, back.php
SQL/schema.sql
assets/ (css, js)   uploads/
```

## À brancher plus tard
`config/services.php` contient une liste provisoire de services. Quand le module « Hôpitaux et services » sera prêt, remplacer par une table `services` et une clé étrangère sur `creneau.id_service`.
