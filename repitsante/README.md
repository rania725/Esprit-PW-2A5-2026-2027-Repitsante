# Répit Santé — CRUD Créneau ↔ Rendez-vous

## Installation
1. Copier le dossier dans `htdocs` (XAMPP/WAMP). PHP 8.1 minimum.
2. phpMyAdmin → onglet SQL → importer `sql/schema.sql` (crée la base `repit_sante_rdv`, les tables et des données fictives).
3. Adapter si besoin l'utilisateur/mot de passe MySQL dans `config/database.php`.
4. Ouvrir `http://localhost/repitsante/index.php`.

## Comptes de démonstration
| Rôle | Email | Mot de passe |
|---|---|---|
| Admin (Back Office) | admin@repitsante.tn | Admin@1234 |
| Patient (Front Office) | patient@repitsante.tn | User@1234 |

## Entités et jointure
- `creneau` (id_horaire, id_service, date, heure, recurrence, disponibilite)
- `rendez_vous` (id_rendez_vous, id_patient → users.id, id_horaire → creneau.id_horaire, motif, piece_jointe, statut)
- Jointure : `rendez_vous JOIN creneau ON id_horaire JOIN users ON id_patient`

## CRUD
| | Front Office (patient) | Back Office (admin) |
|---|---|---|
| Créneau | Lire (créneaux libres) | Créer, lire, modifier, supprimer |
| Rendez-vous | Créer, lire, modifier, annuler | Créer, lire (jointure + filtres), modifier, supprimer |

## Règles métiers
**Créneau** : date non passée, pas de dimanche, heure entre 08:00 et 17:30 par pas de 15 min, unicité (service + date + heure), un créneau réservé ne peut pas être déplacé ni rouvert à la main, suppression refusée si des rendez-vous y sont liés.
**Rendez-vous** : seul un créneau libre et futur est réservable (transaction avec verrou), le créneau devient indisponible à la réservation puis redevient libre à l'annulation ou à la suppression, pas deux rendez-vous actifs au même moment pour un patient, annulation patient interdite à moins de 24 h, motif de 5 à 255 caractères, pièce jointe PDF/JPG/PNG de 2 Mo max.

## Validation
- JavaScript : `assets/js/validation.js` (attributs `data-*` sur les formulaires).
- PHP : dans les contrôleurs (référence côté serveur).

## Sécurité (workshop)
PDO + requêtes préparées, `password_verify`, session sécurisée + expiration 30 min, `requireRole()` sur chaque page, jeton CSRF sur tous les POST, `htmlspecialchars` en sortie, en-têtes HTTP de sécurité, upload contrôlé par type MIME réel.

## Structure
`config/` · `models/` (attributs + getters/setters) · `controllers/` (toute la logique) · `views/` (HTML uniquement) · `index.php` (routeur).

## À brancher plus tard
`config/services.php` contient une liste provisoire de services. Quand le module « Hôpitaux et services » sera prêt, remplacer par une table `services` et une clé étrangère sur `creneau.id_service`.
