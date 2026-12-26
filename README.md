# Répit Santé — module fiches médicales et ordonnances

Module PHP/MySQL autonome en MVC. Les données incluses sont fictives et ne doivent jamais être remplacées par des données de santé réelles dans cette version de démonstration.

Le logo fourni est intégré sous `views/assets/img/repit-sante-logo.png`. Le logo horizontal utilisé dans les layouts Front Office et Back Office est sous `views/assets/img/repit-sante-header.png`. La charte rose, bleu marine et blanche, les vues, le header, le footer et la sidebar existants ont été conservés.

## Organisation MVC

- `config.php` centralise la connexion PDO à `repitsante_medical`.
- `controllers/FicheMedicaleController.php` et `controllers/OrdonnanceController.php` portent les requêtes PDO, les jointures et les opérations CRUD.
- `models/FicheMedicale.php` et `models/Ordonnance.php` représentent les entités avec attributs privés typés, constructeur, getters et setters.
- `views/FrontOffice/` et `views/BackOffice/` contiennent les pages; `views/layouts/` et `views/shared/` gardent les éléments partagés.
- `views/assets/` contient le CSS, les images, le JavaScript et les bibliothèques locales; SweetAlert2 est fourni avec sa licence sous `views/assets/vendor/sweetalert2/` pour éviter tout chargement tiers sur les pages médicales. `SQL/` conserve le schéma et la migration d’intégration.
- `config/` conserve les utilitaires nécessaires au module (sessions de démonstration, fonctions communes et génération PDF).

## Configuration locale

1. Démarrer Apache et MySQL depuis XAMPP.
2. Dans phpMyAdmin, importer `SQL/repitsante_medical.sql`. Le script crée la base `repitsante_medical` et deux fiches de démonstration (utilisateurs 9001 et 9002).
3. Vérifier les paramètres MySQL dans `config.php` (par défaut : hôte `127.0.0.1`, utilisateur `root`, mot de passe vide).
4. Ouvrir `http://localhost/fichemedical/`.

Le projet nécessite PHP 8.1+ avec PDO MySQL, cURL pour les appels API et GD pour générer les PDF avec le logo PNG. Les erreurs techniques sont inscrites dans le journal PHP, tandis que les pages affichent un message non sensible.

## API externes optionnelles

Les appels externes sont effectués côté PHP, jamais depuis le navigateur avec une clé privée. Aucune clé n’est enregistrée dans le dépôt. Définir les variables d’environnement côté serveur puis redémarrer Apache dans XAMPP; on peut aussi configurer `SetEnv NOM_DE_VARIABLE "valeur"` dans un fichier de configuration Apache local, hors du dépôt et avec des permissions limitées.

### Recherche de médicaments openFDA

1. Obtenir gratuitement une clé depuis la page officielle [openFDA Authentication](https://open.fda.gov/apis/authentication/).
2. Définir `OPENFDA_API_KEY` côté serveur.
3. En tant que Médecin, ouvrir **Ajouter une ordonnance**, saisir au moins deux caractères dans la recherche openFDA et lancer la recherche.

Les noms commerciaux, substances actives, fabricant, indication et avertissements disponibles sont affichés comme références. Aucun résultat n’est copié automatiquement dans l’ordonnance et aucune posologie n’est générée. Les informations openFDA reflètent des étiquettes soumises aux États-Unis; elles ne remplacent pas la notice applicable localement ni l’avis du médecin.

### Résumé Gemini

1. Ouvrir [Google AI Studio — API keys](https://aistudio.google.com/apikey), créer une clé pour un projet autorisé à utiliser la Gemini API et la conserver dans un gestionnaire sécurisé.
2. Dans Windows, ouvrir **Modifier les variables d’environnement pour votre compte**, ajouter `GEMINI_API_KEY` comme variable utilisateur et saisir la clé comme valeur. Ne pas la placer dans un fichier du dépôt, un script, JavaScript ou GitHub.
3. Fermer puis relancer XAMPP Control Panel et Apache pour qu’ils héritent de la nouvelle variable. Si Apache est exécuté comme service Windows, définir la variable au niveau système puis redémarrer le service.
4. Vérifier le `php.ini` chargé par Apache (visible dans `phpinfo()` local), généralement `C:\xampp\php\php.ini`. Activer `extension=curl` si elle est commentée, puis redémarrer Apache. PHP 8.1+ et cURL sont requis.
5. Se connecter avec le profil Médecin, ouvrir une fiche fictive et essayer **Générer un résumé intelligent** ou la conversation. En cas de problème, l’application distingue notamment clé non configurée/refusée, modèle indisponible, quota atteint, erreur réseau/TLS et réponse invalide.

Le modèle REST est `gemini-3.5-flash-lite` (`v1beta:generateContent`), répertorié comme modèle stable dans la [documentation officielle des modèles Gemini](https://ai.google.dev/gemini-api/docs/models). PHP cURL transmet la clé dans l’en-tête `x-goog-api-key`; elle n’est jamais incluse dans l’URL, le HTML ou les journaux.

Le résumé et la conversation sont réservés au Médecin et aux dossiers fictifs des utilisateurs 9001/9002. Seuls les champs de santé de la fiche et les ordonnances associées sont envoyés; aucun nom ni identifiant utilisateur/de fiche n’est ajouté. Les adresses e-mail et numéros de téléphone repérés dans le dossier ou la question bloquent l’envoi. Confirmer dans l’interface que les données sont fictives et ne saisir aucun nom, identifiant ou autre donnée personnelle. L’historique est limité à huit échanges et reste dans la session; il disparaît à la déconnexion. Le médecin doit relire puis valider explicitement le résumé. Gemini n’est pas autorisé à diagnostiquer, prescrire, proposer une posologie ou recommander un traitement.

Sans clé valide, cURL, connexion au service ou réponse complète, aucune réponse de remplacement n’est affichée ni conservée.

### Conversation Gemini

La conversation se trouve dans les détails d’une fiche du Back Office Médecin. Chaque envoi requiert une confirmation des données fictives et non identifiantes. Le bouton **Effacer la conversation** supprime l’historique temporaire de cette fiche; **Copier le résumé** utilise le presse-papiers du navigateur. L’indicateur de chargement est affiché pendant l’envoi. Aucune réponse n’est enregistrée dans MySQL.

### Documents PDF

Installer le moteur HTML vers PDF depuis la racine du projet avec `composer install --no-dev`. Dans le `php.ini` chargé par Apache, activer `extension=gd` si elle est commentée, puis redémarrer Apache. La dépendance libre `dompdf/dompdf` est verrouillée dans `composer.lock`. Les téléchargements sont générés en A4 à partir des valeurs MySQL actuelles, incluent le logo complet en en-tête et en filigrane, et restent soumis au rôle Médecin ou à l’accès du Patient à sa propre ordonnance. Le bouton PDF de la fiche médicale est dans ses détails; celui de l’ordonnance est disponible dans les deux espaces autorisés. Aucune migration SQL n’est nécessaire.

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
