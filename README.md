# Répit Santé — Intégration Finale (`Projet-Final`)

Application web complète **Répit Santé**, intégrant l'ensemble des modules MVC de l'équipe sur une **seule base de données (`repit_sante_final`)**, un **système d'authentification unique (`users`)**, un **système de session partagé (`REPITSESSID`)** et une **charte graphique harmonisée** (référence visuelle : **Espace Médecin**).

> **URL locale (XAMPP)** : `http://localhost/Projet-Final/`

---

## 1. Installation sous XAMPP

1. **Prérequis** : XAMPP avec **PHP 8.2+** (extensions `pdo_mysql`, `mbstring`, `curl`, `gd`, `dom`, `fileinfo`, `openssl`) et MySQL/MariaDB.
2. **Dossier du projet** : `C:\xampp\htdocs\Projet-Final` (déjà installé).
3. **Base de données globale** :
   - Importer `SQL/repit_sante_final.sql` dans phpMyAdmin (crée automatiquement la base `repit_sante_final`, les **25 tables**, les clés étrangères et les données de démonstration).
   - Aucune ancienne base de données n'est modifiée.
4. **Dépendances PHP** (`composer.json`) :
   - `dompdf/dompdf` (`v3.1.6`) — export PDF des fiches médicales et ordonnances.
   - `phpmailer/phpmailer` (`v7.5.2`) — envoi SMTP et journalisation des notifications.
   - Les deux bibliothèques sont déjà installées dans `vendor/`.
5. **Variables d'environnement optionnelles** :
   - Copier `.env.example` vers `.env` uniquement en local pour renseigner `SMTP_*`, `GEMINI_API_KEY` ou `RECAPTCHA_SECRET_KEY`.
   - **Ne jamais commiter `.env`** (exclu via `.gitignore`).

---

## 2. Comptes de démonstration locale

> ⚠️ **Identifiants de test local uniquement** — à modifier avant tout déploiement.

| Rôle | E-mail | Mot de passe | Espace par défaut |
|---|---|---|---|
| **Administrateur** (`admin`) | `admin@repitsante.tn` | `Admin123!` | Back Office (`index.php?action=admin`) |
| **Médecin** (`medecin`) | `medecin@repitsante.tn` | `Medecin123!` | Espace Médecin (`index.php?action=medical`) |
| **Responsable de service** (`responsable_service`) | `service@repitsante.tn` | `Service123!` | Activités & Réclamations BO *(sans privilèges admin)* |
| **Utilisateur / Patient** (`user`) | `patient@repitsante.tn` | `Patient123!` | Mon profil (`index.php?action=dashboard`) |

---

## 3. Modules intégrés et architecture MVC

| Module | Membre / Branche source | Emplacement | Tables principales |
|---|---|---|---|
| **Utilisateurs, Auth, Sécurité & Messagerie** | Rania (`integration-v1`) | `Controller/`, `Models/`, `Views/`, `config/` | `users`, `password_reset_requests`, `password_reset_ip_limits`, `conversations`, `conversation_participants`, `messages` |
| **Fiches médicales & Ordonnances (+ PDF Dompdf & IA Gemini)** | Rania (`fiche-medicale-ordonnance-v2` / `integration-v1`) | `Modules/Medical/` | `FicheMedicale`, `Ordonnance` |
| **Créneaux, Médecins, Rendez-vous, Calendrier & Chatbot RDV** | Ameni (`creneau-rendezvous-new-version` / `integration-v1`) | `Modules/Appointments/repitsante/` | `medecin`, `creneau`, `rendez_vous` |
| **Articles, Commentaires, Dons de sang, Notifications & Chatbot** | Ahmed (`Ahmed-Ghariani`) & Aziz (`medazizabdelleoui`) | `api.php`, `controllers/`, `Models/`, `admin/`, `*.html` | `article`, `commentaire`, `demande_don`, `don_email_notifications`, `chatbot_conversations`, `chatbot_messages` |
| **Sponsors & Événements (version enrichie N-N + SVG + stats)** | Yassmine (`sponsor/evenement`) | `Modules/SponsorsEvents/` | `Sponsor`, `Evenement`, `Evenement_Sponsor` |
| **Activités, Adhérents, Abonnements & Réclamations** *(SSE, vocal, dictée, traduction)* | Sarra (`sarra`) | `Modules/ActivitiesComplaints/` | `activity`, `member`, `subscription`, `reclamation`, `reponse` |

### Doublons supprimés / résolus
- Ancien `spo-ev/` remplacé par la version enrichie `Modules/SponsorsEvents/`.
- Collision de casse Windows `config/Database.php` vs `config/database.php` résolue : **un seul `config/database.php`** exposant `getConnection()`, `get()` et `connect()` sur `repit_sante_final`.
- Doublon du module médical et doublon `modules/gestion-activites-reclamations/` présents dans `sarra` exclus.
- Ancienne auth séparée (`don_users`, `don_admin_credentials`, `utilisateur`, `users` RDV dupliqué) supprimée : **authentification unique sur `users`**.

---

## 4. Éléments reconstruits (manquants dans les archives / branches sources)

1. **Module Aziz (`medazizabdelleoui`)** — fichiers référencés dans `api.php` et `GUIDE_COMPTE_PAR_ETAPES.md` mais absents du dépôt GitHub :
   - `config/DonMailer.php` — envoi d'e-mails via **PHPMailer** + journalisation dans `don_email_notifications`.
   - `controllers/DonAccountController.php` — unifié sur la table `users` (captcha puzzle, inscription/connexion, vérification e-mail, profil, CRUD propriétaire des demandes de don, activation/désactivation admin).
   - `controllers/AzizChatbotController.php` — renommé pour éviter tout conflit avec `ChatbotController` (RDV d'Ameni) ; persiste l'historique dans `chatbot_conversations` et `chatbot_messages`.
   - `assets/js/compte-don.js` — pilotage JS de `compte.html` via `api.php`.
   - `admin/comptes.html` — tableau d'administration des comptes et historique des notifications e-mail.
2. **Module Sarra (`sarra`)** — tables absentes de `database/reclamations.sql` reconstituées d'après les contrôleurs PHP :
   - `activity` (colonnes `promotion` et `places` corrigées pour correspondre à `ActivityController.php`).
   - `member` (liée à `users.id` en `ON DELETE SET NULL`).
   - `subscription` (clé unique `(member_id, activity_id)`, FK vers `member` et `activity`).
   - `Modules/ActivitiesComplaints/controllers/UtilisateurController.php` adapté en lecture sur la table unique `users`.

---

## 5. Matrice des permissions (RBAC)

| Fonctionnalité | Visiteur | `user` | `responsable_service` | `medecin` | `admin` |
|---|:---:|:---:|:---:|:---:|:---:|
| Accueil, Articles, Dons validés, Événements/Sponsors, Activités | ✅ | ✅ | ✅ | ✅ | ✅ |
| Profil, Messagerie, Rendez-vous, Ma fiche & ordonnances (PDF), Réclamations | — | ✅ | ✅ *(profil/msg)* | ✅ *(profil/msg)* | ✅ |
| Espace Activités, Adhérents, Abonnements & Réclamations BO *(SSE, vocal, traduction)* | — | ❌ (403) | ✅ | — | ✅ |
| Espace Médecin *(Fiches, Ordonnances, PDF, Gemini, Stats médicales)* | — | ❌ (403) | ❌ (403) | ✅ | Aperçu `admin-medical` |
| Back Office Admin *(Users, Sponsors/Événements, Articles/Dons, RDV/Créneaux, Stats)* | — | ❌ (403) | ❌ (403) | ❌ (403) | ✅ |

---

## 6. Harmonisation visuelle

- Feuille de thème unifiée `Views/assets/css/repit-theme.css` construite à partir de l'**Espace Médecin** (`#082653` marine, `#f32972` rose accent, `#00aeb6` turquoise, `#fff1f7` fond doux, `#f5c9dd` bordures, cartes arrondies, responsive mobile).
- Logo officiel Répit Santé conservé sur tous les layouts.
- Pont CSS appliqué également à `Modules/SponsorsEvents/`, `Modules/ActivitiesComplaints/` et aux pages Articles/Dons.

---

## 7. Git et préservation de l'historique

- Dépôt distant : `https://github.com/rania725/Esprit-PW-2A5-2026-2027-Repitsante.git`.
- **Aucune branche originale modifiée, aucun push ni merge sur `main`.**
- Branche finale locale : **`integration-finale-v2`** (sauvegarde : `backup/integration-finale-20261230-003639`).
- Les **10 branches distantes** (`main`, `integration-v1`, `integration`, `sauvegarde-integration-phase1`, `medazizabdelleoui`, `sarra`, `Ahmed-Ghariani`, `sponsor/evenement`, `creneau-rendezvous-new-version`, `fiche-medicale-ordonnance-v2`) ont été vérifiées avec `git ls-remote`, `git fetch --all` et `git merge-base --is-ancestor` : **100 % sont des ancêtres directs de `integration-finale-v2`** (aucun nouveau commit manquant).
- Les **38 commits originaux** (auteurs, e-mails et dates) sont intégralement préservés dans l'historique (`git log --graph --oneline --decorate --all` et `git shortlog -sne HEAD`).
- **Sécurité avant publication GitHub** :
  - `HEAD` (`integration-finale-v2`) ne contient **aucun secret** (`.env` et `*.ini` exclus via `.gitignore`).
  - **Alerte historique Git** : le commit historique `2fed1c8` (`origin/main` & `origin/medazizabdelleoui`, auteur `medaziz`, `2026-12-29`) contient un fichier `.env` exposant 9 variables non vides (`SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `ADMIN_EMAIL`, `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`). Aucune clé Gemini `AIza` n'est présente. **Renouvelez impérativement le mot de passe SMTP et les clés reCAPTCHA avant toute publication publique**, et stockez les nouvelles valeurs uniquement dans `C:\xampp\repit-private\Projet-Final.ini` (hors dépôt Git).

---

## 8. Résultats des tests sous XAMPP

- **Base de données `repit_sante_final`** : **25 / 25 tables** alignées avec `SQL/repit_sante_final.sql` (incluant la migration non destructive `reclamation.date_creation`, `reponse.date_reponse` et `reponse.lu`).
- **Dépendances** : `Dompdf` (`v3.1.6`) et `PHPMailer` (`v7.5.2`) chargées et vérifiées.
- **Correctifs fonctionnels et visuels récents** :
  - Sidebar permanente sur tous les espaces connectés (`Views/shared/sidebar-shell.php`) et suppression des doubles sidebars dans `ActivitiesComplaints/views/BackOffice/`.
  - Validation inline rouge sans bulles natives orange (`Views/assets/js/rs-form-validate.js` + `validation.js`).
  - Messagerie corrigée (affichage des messages `$conversation['messages']`, envoi via `name="id"`, conservation de la session sur 404, persistance 2 comptes).
  - Chatbot universel (`#chat-btn`/`#chat-box` + `data-api-base`) disponible pour tous les comptes et sur toutes les pages `Modules/...`.
  - Connexion automatique après inscription publique avec message de bienvenue personnalisé.
  - Tableaux Événements/Sponsors modernisés, bouton turquoise **+ Ajouter un sponsor** visible, boutons **Modifier** / **Supprimer** sur une seule ligne dans Rendez-vous/Créneaux/Médecins, et profil administrateur modernisé.
- **Suites de tests HTTP / cURL / SQL / RBAC en direct sur `http://localhost/Projet-Final/`** :
  - `verify_final.php` : **53 / 53 PASS** (4 rôles, RBAC, CRUD, exports PDF, SSE temps réel, `.htaccess`).
  - `verify_round2.php` : **42 / 42 PASS** (4 scénarios de messagerie 2 comptes dont conversation `#4` Yassmine ↔ Amani intacte, auto-login après inscription, chatbot sur 8 vues et 5 rôles, boutons RDV et Sponsors).
  - `verify_extra.php` : **8 / 8 PASS** (login 2 colonnes, fiche événement, profils, don de sang, studio vocal, messagerie).
  - `verify_targeted.php` : **45 / 46 PASS** *(le seul écart venait de l'apostrophe ASCII vs typographique `’` dans le test du libellé `Nom d’utilisateur`)*.
  - Journal Apache `error.log` : **0 nouvelle erreur PHP**.

### Points restants / actions manuelles avant mise en production
- Renouveler les identifiants SMTP et reCAPTCHA exposés dans le commit historique `2fed1c8`.
- Configurer localement `SMTP_*` et `GEMINI_API_KEY` dans `C:\xampp\repit-private\Projet-Final.ini` (hors dépôt Git) pour activer l'envoi réel d'e-mails PHPMailer et les appels API Gemini (sans simulation de réponse).
- Effectuer un rechargement forcé (`Ctrl + F5`) dans Chrome pour valider visuellement les derniers ajustements CSS/JS.
- Aucun push ni merge sur `main` n'a été effectué.
