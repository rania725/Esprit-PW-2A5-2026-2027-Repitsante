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

Le projet nécessite PHP 8.1+ avec PDO MySQL et cURL pour les appels API. Les erreurs techniques sont inscrites dans le journal PHP, tandis que les pages affichent un message non sensible.

## API externes optionnelles

Les appels externes sont effectués côté PHP, jamais depuis le navigateur avec une clé privée. Aucune clé n’est enregistrée dans le dépôt. Définir les variables d’environnement côté serveur puis redémarrer Apache dans XAMPP; on peut aussi configurer `SetEnv NOM_DE_VARIABLE "valeur"` dans un fichier de configuration Apache local, hors du dépôt et avec des permissions limitées.

### Recherche de médicaments openFDA

1. Obtenir gratuitement une clé depuis la page officielle [openFDA Authentication](https://open.fda.gov/apis/authentication/).
2. Définir `OPENFDA_API_KEY` côté serveur.
3. En tant que Médecin, ouvrir **Ajouter une ordonnance**, saisir au moins deux caractères dans la recherche openFDA et lancer la recherche.

Les noms commerciaux, substances actives, fabricant, indication et avertissements disponibles sont affichés comme références. Aucun résultat n’est copié automatiquement dans l’ordonnance et aucune posologie n’est générée. Les informations openFDA reflètent des étiquettes soumises aux États-Unis; elles ne remplacent pas la notice applicable localement ni l’avis du médecin.

### Résumé Gemini

1. Créer une clé dans [Google AI Studio](https://aistudio.google.com/apikey) et la restreindre à l’API Gemini/Generative Language.
2. Définir `GEMINI_API_KEY` côté serveur.
3. Ouvrir les détails d’une fiche avec le profil Médecin, confirmer qu’il s’agit uniquement de données fictives, générer puis relire et valider le résumé.

Le modèle configuré est `gemini-3.5-flash-lite`; son quota gratuit et ses conditions peuvent varier selon le compte et le pays. La demande n’envoie à Google que les champs de santé de la fiche (groupe sanguin, antécédents déclarés, description et date), sans identifiant utilisateur, nom ni adresse e-mail. Ces données restent néanmoins des informations médicales : cette fonction est limitée aux comptes de démonstration 9001/9002 et ne doit pas être utilisée avec des données réelles. Le résumé est conservé dans la session du médecin uniquement; il n’est pas écrit en base et disparaît à la fin de la session ou lorsque la fiche est modifiée. Il ne pose aucun diagnostic et ne produit aucun traitement, prescription ou dosage. Une validation explicite du médecin est requise.

Si une clé manque, cURL est désactivé, la connexion échoue ou une réponse API est invalide, l’application affiche une erreur et ne présente pas de résultat simulé. La recherche openFDA et le résumé Gemini nécessitent l’extension PHP cURL.

### Brevo — différé

Brevo n’est pas intégré dans cette version. Le schéma actuel ne contient ni adresse e-mail patient, ni échéance de rappel, ni état d’envoi permettant de planifier et dédoublonner les rappels. Aucune table ni modification du module User n’a été autorisée. Cette partie nécessitera une source d’adresses e-mail et une décision sur le stockage des échéances et des envois.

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

## Module autonome Activités et Réclamations

Le projet historique de gestion des activités et des réclamations est conservé séparément dans `modules/gestion-activites-reclamations/` afin de ne pas remplacer le routeur, la configuration ou les tables du module médical.

- Page d’accueil : `http://localhost/fichemedical/modules/gestion-activites-reclamations/`
- Installation de sa base `sports_club_db` et détails : [`modules/gestion-activites-reclamations/README-RECLAMATIONS.md`](modules/gestion-activites-reclamations/README-RECLAMATIONS.md).
- Les enregistrements vocaux locaux ne sont pas inclus dans Git; le dossier de stockage conserve sa protection Apache.
