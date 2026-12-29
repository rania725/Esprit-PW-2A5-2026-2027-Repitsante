# Module Réclamations — Répit Santé

Le module suit les conventions PHP du projet : les modèles `Utilisateur`, `Reclamation` et `Reponse`, leurs contrôleurs, puis les vues Front Office et Back Office.

## Installation avec XAMPP

1. Démarrer Apache et MySQL dans le panneau XAMPP.
2. Ouvrir `http://localhost/phpmyadmin` et importer `database/reclamations.sql`. Le script crée ou met à jour les tables `utilisateur`, `reclamation` et `reponse`.
3. Vérifier dans `config.php` que le serveur, la base `sports_club_db`, l’utilisateur `root` et le mot de passe correspondent à la configuration locale.
4. Ouvrir le projet depuis `htdocs` ou configurer un hôte local vers le dossier du projet. S’il se trouve dans `htdocs/mon-projet-activites`, les pages sont disponibles sous `http://localhost/mon-projet-activites/views/FrontOffice/messages.php` et `http://localhost/mon-projet-activites/views/BackOffice/reclamations.php`.

Pages du module :

- Inscription et connexion : `views/FrontOffice/register.php`, `views/FrontOffice/login.php`
- Patient : `views/FrontOffice/messages.php`
- Gestion par le service : `views/BackOffice/reclamations.php`
- Gestion des rôles par l’administrateur : `views/BackOffice/utilisateurs.php`

Le premier administrateur se crée une seule fois depuis `views/FrontOffice/setup-admin.php`. Le formulaire se désactive après sa création. Un patient confirme son adresse avec le lien de démonstration affiché après l’inscription. Un compte responsable de service doit aussi être activé par l’administrateur depuis la page utilisateurs. Une réclamation appartient au patient connecté; la suppression d’une réclamation supprime ses réponses liées. Le service peut modifier ou supprimer une réponse tant qu’elle n’a pas été marquée comme lue par le patient.

La dictée des messages et des réponses exige un navigateur qui expose un modèle français local pour `SpeechRecognition.processLocally`. Chrome documente la prise en charge de `fr-FR`, mais la disponibilité réelle dépend du navigateur, du modèle installé et de son niveau de qualité. L’application vérifie les niveaux dictée, conversation puis commande et tente d’installer un modèle disponible. Brave indique actuellement ne proposer la reconnaissance vocale locale que pour l’anglais. Le code ne bascule pas vers un service de reconnaissance distant. Les alertes de nouvelles réclamations et de nouvelles réponses sont envoyées dans l’application par Server-Sent Events tant que la page d’un responsable ou d’un patient est ouverte.

Dans le fil de conversation et le détail côté service, l’utilisateur choisit la langue source et la langue cible parmi le français, l’arabe et l’anglais. La traduction utilise le Translator API local du navigateur compatible; au premier usage, le modèle de langue peut être téléchargé sur l’appareil. Tout le message est transmis au traducteur local, y compris les termes scientifiques et les noms de médicaments.

Le patient peut envoyer une réclamation écrite, vocale ou les deux. Un enregistrement web limité à deux minutes et deux mégaoctets est stocké dans `storage/voice`, qui est protégé contre l’accès HTTP direct. La lecture passe par `views/api/voice.php`, qui vérifie le rôle et l’appartenance de la réclamation avant de servir l’audio.

Les liens de vérification et de réinitialisation sont affichés directement dans l’interface pour la démonstration locale XAMPP. Une configuration SMTP est nécessaire pour envoyer ces liens par e-mail.

## Limite de la démonstration

Le rôle administrateur suit le diagramme du PDF : gestion des comptes et des rôles, puis activation des comptes professionnels. L’application est conçue pour une démonstration locale; avant tout déploiement, il faudra configurer l’envoi d’e-mails et protéger les espaces avec HTTPS et une configuration serveur adaptée.
