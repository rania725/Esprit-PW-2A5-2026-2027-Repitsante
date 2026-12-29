# Répit Santé — parcours du compte par étapes

Cette version conserve les pages et styles existants du site. Les formulaires de compte ne sont plus affichés tous ensemble : l'utilisateur avance d'un écran à l'autre.

## Parcours utilisateur

1. `compte.html` affiche d'abord la connexion.
2. Le lien « Créer un compte » ouvre uniquement l'inscription.
3. Après inscription, l'écran de vérification de l'adresse e-mail s'affiche.
4. Après vérification, retour à la connexion.
5. Après connexion, affichage du profil et des demandes personnelles.
6. « Mot de passe oublié » ouvre la saisie de l'e-mail, puis le formulaire du code et du nouveau mot de passe.

## Parcours administrateur

Dans `admin/connexion.html`, la connexion est affichée au départ. Le lien de récupération ouvre l'étape e-mail. Le formulaire de code et de nouveau mot de passe apparaît seulement après la demande du code.

## Installation locale (XAMPP)

1. Décompresser le dossier `sante-inclusive-html` dans `C:\xampp\htdocs\`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Importer `database.sql` dans phpMyAdmin.
4. Importer ensuite `SQL/don_accounts_migration.sql` dans la même base `sante_inclusive`.
5. Vérifier les paramètres PDO dans `config/database.php` (hôte, base, utilisateur et mot de passe MySQL).
6. Installer Composer si nécessaire, puis exécuter dans le dossier du projet :

   ```bash
   composer install
   ```

7. Configurer les variables SMTP indiquées dans `.env.example` dans l'environnement Apache/PHP. Le fichier `.env.example` est un modèle : PHP ne charge pas automatiquement ce fichier. Ne pas publier le vrai mot de passe SMTP.
8. Ouvrir `http://localhost/sante-inclusive-html/index.html`.
9. Ouvrir `http://localhost/sante-inclusive-html/compte.html` pour le parcours utilisateur et `http://localhost/sante-inclusive-html/admin/connexion.html` pour l'administration.

## Configuration e-mail

Le projet utilise PHPMailer et SMTP via `config/DonMailer.php`. Les variables attendues sont `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM` et `ADMIN_EMAIL`. Sans configuration SMTP valide et sans dépendance PHPMailer installée, les e-mails ne peuvent pas être envoyés.

## À savoir avant la première utilisation

- L'inscription publique crée uniquement un compte utilisateur. Elle ne permet pas de créer un compte administrateur.
- Un utilisateur doit vérifier son e-mail et son compte doit être actif pour se connecter.
- L'administrateur active ou désactive les comptes depuis `admin/comptes.html`.
- Les contrôles de propriété des demandes sont effectués côté serveur.
- Les notifications sont envoyées par les actions déjà reliées à `DonMailer`; l'historique des tentatives est conservé dans `don_email_notifications`.
- Cette archive n'inclut pas vos identifiants SMTP personnels. Ils doivent être configurés sur votre machine.

## Vérifications

Les fichiers PHP principaux ont été passés au contrôle de syntaxe PHP. Le fonctionnement réel des e-mails dépend de la configuration SMTP de votre environnement et doit être testé avec vos propres identifiants.
