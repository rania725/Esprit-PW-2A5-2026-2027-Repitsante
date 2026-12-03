# Répit Santé — module fiches médicales et ordonnances

Module PHP/MySQL autonome en MVC. Les données incluses sont fictives et ne doivent jamais être remplacées par des données de santé réelles dans cette version de démonstration.

Le logo fourni est intégré sous `assets/images/repit-sante-logo.png`. Le logo horizontal correspondant à l’en-tête de référence est dans `assets/images/repit-sante-header.png` et utilisé dans les layouts Front Office et Back Office. La charte rose, bleu marine et rose pâle reprend la capture fournie.

## Configuration locale

1. Démarrer Apache et MySQL depuis XAMPP.
2. Dans phpMyAdmin, importer `SQL/repitsante_medical.sql`. Le script crée la base `repitsante_medical` et deux fiches de démonstration (utilisateurs 9001 et 9002).
3. Vérifier les paramètres MySQL dans `config/database.php` (par défaut : hôte `127.0.0.1`, utilisateur `root`, mot de passe vide).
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

1. Désactiver les sessions démo (`DEMO_SESSIONS_ENABLED = false` dans `config/demo.php`), puis remplacer `demo-login` et `demo_role` de `controller/AuthController.php` / `config/helpers.php` par la session et les rôles du module User dans la base `repit_sante`.
2. Faire correspondre l’identifiant patient authentifié à `FicheMedicale.id_user`; conserver les contrôles de propriété côté serveur dans `MedicalRecord` et `Prescription`.
3. Valider le rôle de Médecin dans les contrôleurs. Le rôle d’Admin technique ne doit pas donner accès aux données médicales.
4. Aucune table `User` n’est créée dans `repitsante_medical`. Après remplacement des identifiants fictifs, la migration `SQL/migration_user_foreign_key.sql` relie `FicheMedicale.id_user` à `repit_sante.User.id_user`; adapter les noms réels si nécessaire. Les bases doivent être sur le même serveur MySQL pour cette clé étrangère.
5. Le logo fourni est déjà intégré. L’emplacement du projet principal indiqué dans la demande n’était pas accessible; le thème actuel reprend donc les couleurs et la structure visuelle de la capture fournie, sans prétendre reproduire tous les composants du template original. Lors de l’intégration, réutiliser les layouts, polices et autres assets exacts du projet principal, si disponibles.
6. Inclure les routes du module sous un préfixe adapté lors de l’intégration pour prévenir les conflits avec `index.php` du projet principal.

La migration suppose une table `repit_sante.User(id_user)`. Supprimer ou remplacer les identifiants fictifs avant de l’exécuter.
