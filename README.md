# Répit Santé — module fiches médicales et ordonnances

Module PHP/MySQL autonome en MVC. Les données incluses sont fictives et ne doivent jamais être remplacées par des données de santé réelles dans cette version de démonstration.

Le logo fourni est intégré sous `views/assets/img/repit-sante-logo.png`. Le logo horizontal utilisé dans les layouts Front Office et Back Office est sous `views/assets/img/repit-sante-header.png`. La charte rose, bleu marine et blanche, les vues, le header, le footer et la sidebar existants ont été conservés.

## Organisation MVC

- `config.php` centralise la connexion PDO à `repitsante_medical`.
- `controllers/FicheMedicaleController.php` et `controllers/OrdonnanceController.php` portent les requêtes PDO, les jointures et les opérations CRUD.
- `models/FicheMedicale.php` et `models/Ordonnance.php` représentent les entités avec attributs privés typés, constructeur, getters et setters.
- `views/FrontOffice/` et `views/BackOffice/` contiennent les pages; `views/layouts/` et `views/shared/` gardent les éléments partagés.
- `views/assets/` contient le CSS, les images et le JavaScript; `SQL/` conserve le schéma et la migration d’intégration.
- `config/` conserve les utilitaires nécessaires au module (sessions de démonstration, fonctions communes et génération PDF).

## Configuration locale

1. Démarrer Apache et MySQL depuis XAMPP.
2. Dans phpMyAdmin, importer `SQL/repitsante_medical.sql`. Le script crée la base `repitsante_medical` et deux fiches de démonstration (utilisateurs 9001 et 9002).
3. Vérifier les paramètres MySQL dans `config.php` (par défaut : hôte `127.0.0.1`, utilisateur `root`, mot de passe vide).
4. Ouvrir `http://localhost/fichemedical/`.

Le projet nécessite PHP 8.1+ avec PDO MySQL. Les erreurs techniques sont inscrites dans le journal PHP, tandis que les pages affichent un message non sensible.

## Profils de test

- Patient fictif 9001 ou 9002 : lecture des seules fiches et ordonnances liées à cet identifiant.
- Médecin : accès aux CRUD et aux statistiques médicales.
- Admin : accès au seul tableau de bord technique; aucune fiche, ordonnance ou statistique médicale n’est accessible avec ce rôle.
- Les sessions démo ne fonctionnent que sur `localhost`, `127.0.0.1` ou `::1`. Elles sont activées par `config/demo.php`; passer `DEMO_SESSIONS_ENABLED` à `false` lors de l’intégration.
- L’authentification de démonstration ne remplace pas l’authentification de production.

Les liens disponibles :

- Front Office : `http://localhost/fichemedical/`
- Accès de sélection des profils démo : `http://localhost/fichemedical/#back-office-access`.
- Back Office : `http://localhost/fichemedical/index.php?page=dashboard` après ouverture d’une session Admin ou Médecin. L’accès direct sans session redirige vers l’accueil.

## Intégration au module User

1. Désactiver les sessions démo (`DEMO_SESSIONS_ENABLED = false` dans `config/demo.php`), puis remplacer `demo-login` et `demo_role` de `controllers/AuthController.php` / `config/helpers.php` par la session et les rôles du module User dans la base `repit_sante`.
2. Faire correspondre l’identifiant patient authentifié à `FicheMedicale.id_user`; conserver les contrôles de propriété côté serveur dans `FicheMedicaleController` et `OrdonnanceController`.
3. Valider le rôle de Médecin dans les contrôleurs. Le rôle d’Admin technique ne doit pas donner accès aux données médicales.
4. Aucune table `User` n’est créée dans `repitsante_medical`. Après remplacement des identifiants fictifs, la migration `SQL/migration_user_foreign_key.sql` relie `FicheMedicale.id_user` à `repit_sante.User.id_user`; adapter les noms réels si nécessaire. Les bases doivent être sur le même serveur MySQL pour cette clé étrangère.
5. Le template Répit Santé actuel et ses assets sont conservés; seuls les chemins des vues et des ressources ont été adaptés à l’organisation MVC.
6. Inclure les routes du module sous un préfixe adapté lors de l’intégration pour prévenir les conflits avec `index.php` du projet principal.

La migration suppose une table `repit_sante.User(id_user)`. Supprimer ou remplacer les identifiants fictifs avant de l’exécuter.
