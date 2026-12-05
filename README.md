# Ex8 — Gathering Evidence

**Master 2 THYP — Université Paris 8**  
**Dernière mise à jour : 5 décembre 2026**

[Accéder à l’application](https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html) · [Connexion directe](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php) · [Code source V2](api-v2/)

## 1. Description

Ce projet est réalisé dans le cadre de l'exercice 08 — Gathering Evidence du projet Artificial Inquiries (Master 2 THYP, Université Paris 8).

L'objectif est de collecter les réponses de quatre modèles à quatre tâches afin de pouvoir évaluer leur qualité de manière impartiale. Un partenaire attribue à chaque modèle un code animal :

- 🦒 `giraffe`
- 🦥 `sloth`
- 🐉 `dragon`
- 🦃 `turkey`

La correspondance entre les modèles et les animaux est confidentielle pendant l'évaluation. Les réponses sont associées à un identifiant de tâche et à un code animal. L'application s'inscrit dans une enquête commune aux différents exercices du Vademecum.

## 2. Méthode

1. Le participant se connecte et sélectionne ou crée son enquête.
2. Il sélectionne quatre modèles et transmet une invitation à son partenaire.
3. Le partenaire attribue quatre codes animaux distincts aux modèles.
4. Le participant sélectionne quatre tâches avec leurs consignes issues de l'exercice 7.a et les éventuels documents nécessaires.
5. Le partenaire soumet les consignes aux modèles et collecte uniquement leur première réponse.
6. Il enregistre les réponses sous leur identifiant de tâche et leur code animal.
7. Les résultats anonymisés sont destinés à l'évaluation dans l'exercice 9.

### Exemple

Si le modèle associé au code `sloth` répond à la tâche `Z7`, la réponse est enregistrée sous `Z7/sloth`.

## 3. Résultats attendus

Quatre modèles exécutent chacune des quatre tâches, soit **16 réponses**. L'exercice 8 est considéré comme terminé lorsque les seize réponses sont collectées.

### État actuel des données

La première version locale utilisait quatre réponses de démonstration (Response 1 à Response 4). Elles ne constituent pas les résultats d'une enquête réelle.

Dans la V2, une enquête de test a été créée dans la base commune (item 384). La sélection de quatre modèles et de quatre tâches a été vérifiée. Les tâches de test portent les identifiants `EX8-TEST-01` à `EX8-TEST-04`. Elles ne proviennent pas de l'exercice 7.a.

La collecte complète des seize réponses avec deux comptes distincts reste à valider. Aucun résultat fictif n'est présenté comme une réponse réelle de modèle.

## 4. Technologies utilisées

- HTML5, CSS3 : structure, présentation et responsive design.
- JavaScript : interactions et sélection des ressources.
- PHP : backend, sessions, contrôle des droits et opérations API.
- Omeka S et API REST : ressources, métadonnées et relations RDF communes.
- SQLite : stockage privé des sélections, invitations et correspondances anonymes.
- XAMPP et MariaDB : environnement de développement initial d'Omeka S.
- OAuth 2.0 : intégration des authentifications GitHub et Google.
- Alwaysdata : hébergement du backend PHP.
- GitHub et GitHub Pages : gestion du dépôt et publication du point d'entrée public.

## 5. Modélisation des données

Le fichier `artificial_inquiries.ttl` décrit la modélisation initiale : Exercise, Partner, Model, AnimalCode, Task, Document et Response. Le diagramme de classes figure dans `diagram_class.md`.

La V2 s'appuie sur le vocabulaire partagé de l'instance Omeka S commune, et non sur une réimportation de l'ontologie locale.

| Ressource commune | Rôle |
|---|---|
| Participant | Identité du participant |
| Enquete | Contexte commun des exercices |
| Exercice | Référence de l'exercice |
| LLM | Modèle sélectionné |
| Tache | Travail et consignes |
| Document | Document complémentaire |
| CodeAnonyme | Code animal |
| ReponseLLM | Réponse originale collectée |
| Passation | Suivi de la réalisation de l'exercice |

### Relations RDF

| Propriété | Utilisation |
|---|---|
| `foaf:account` et `foaf:accountServiceHomepage` | Identification du participant |
| `artinq:hasParticipant` | Association enquête-participant |
| `dcterms:isPartOf` | Association réponse ou passation-enquête |
| `artinq:porteSur` | Association à l'exercice concerné |
| `artinq:aPourTache` | Association réponse-tâche |
| `artinq:codeAnonyme` | Association réponse-code animal |
| `artinq:aPourReponse` | Association passation-réponses |
| `artinq:realiseePar` | Association passation-participant |
| `artinq:statut` | État de la passation |
| `dcterms:relation` | Relations entre exercices |

La relation `artinq:produitePar`, demandée pour la traçabilité, reste à finaliser dans Omeka S. La correspondance réelle est conservée dans le stockage privé pour éviter de révéler prématurément l'identité des modèles.

## 6. Interface utilisateur — response.html

`response.html` constitue le point d'entrée GitHub Pages de la nouvelle application PHP.

La V2 propose :

- Un tableau de bord bilingue français/anglais.
- La création et la sélection d'une enquête.
- La consultation du suivi des exercices de l'enquête et des responsables.
- La sélection et l'ajout de modèles et de tâches, avec autocomplétion et réutilisation des ressources communes.
- La modification et la suppression des modèles et tâches appartenant au compte connecté, sous réserve des contraintes d'utilisation des ressources.
- La mise en évidence de l'exercice courant.
- L'affichage des exercices dans leur ordre naturel.
- Un lien vers la documentation du projet.
- Des indicateurs de traitement pour les opérations longues.
- Une fonction de dictée vocale dont le fonctionnement reste à valider.
- Un espace partenaire avec invitation et attribution des codes animaux.
- Une interface de collecte par animal, avec progression sur 16 réponses.
- Des opérations de gestion des réponses réservées au partenaire autorisé.
- Une consultation anonymisée pour le participant.
- Une interface d'authentification proposant Omeka S, GitHub et Google.

### Navigation dans l'enquête commune

L'application affiche les exercices référencés dans Omeka S et met en évidence ceux liés à l'exercice 8.

Les liens transmettent les paramètres `enquete` et `lang`. La transmission des paramètres a été vérifiée pour les exercices 7.b et 10.a.

Le lien de l'exercice 9 renvoyait une erreur 404 lors du test et celui de 7.a reste à confirmer. L'interopérabilité effective reste à vérifier.

| Exercice | Rôle |
|---|---|
| 7.a — Writing Guidelines | Consignes des tâches ; lien à confirmer |
| 7.b — Choosing the Models | Choix des modèles |
| 8 — Gathering Evidence | Collecte anonymisée |
| 9 — Judgment Day | Évaluation des réponses |
| 10.a | Exercice lié dans Omeka S |

## 7. Intégration avec l'API Omeka S

La première version utilisait une instance locale (`http://localhost/omeka-s/api/items`). La V2 communique avec l'instance commune :

- Base : https://humanum-p8.fr/omk_artificialinquiries/
- API : https://humanum-p8.fr/omk_artificialinquiries/api/
- Exercice 8 : item 24.
- Classe des réponses : ReponseLLM (147), modèle de ressource 69.

Les réponses contiennent notamment un titre, un identifiant métier, le texte original, la tâche, le code animal et les liens vers l'enquête et l'exercice.

Les opérations d'écriture passent par PHP. La synchronisation de la passation est prévue après les opérations de collecte, avec possibilité de relancer le suivi en cas d'échec.

Documentation : https://omeka.org/s/docs/developer/api/

## 8. Fonctionnalités CRUD

Le CRUD a été testé dans la version initiale locale et dans la première version connectée à Omeka S commune avec le compte de développement. La V2 adapte ces opérations au rôle du partenaire.

| Opération | Fonctionnalité V2 |
|---|---|
| Create | Enregistrer une réponse pour une tâche et un animal |
| Read | Consulter les réponses anonymisées |
| Update | Corriger une réponse autorisée |
| Delete | Supprimer une réponse autorisée |

Les écritures sont réservées au partenaire associé à l'enquête, avec contrôle de session et jeton CSRF.

Le participant consulte les réponses sans accéder à la correspondance privée des modèles. Le scénario CRUD complet de la V2 avec deux comptes reste à tester.

### Gestion des modèles et des tâches

Les opérations de création, consultation, modification et suppression ont été testées avec le compte de développement sur des ressources de test.

Les améliorations comprennent :

- La consultation des ressources communes.
- L'autocomplétion et la réutilisation des ressources existantes.
- La création de nouveaux modèles et de nouvelles tâches.
- La modification des ressources appartenant au compte connecté.
- La suppression des ressources autorisées.
- Le blocage de la modification et de la suppression d'un modèle déjà utilisé, vérifié lors des tests.
- La prise en compte de la propriété des ressources.

Ces tests ne remplacent pas la validation des droits avec deux comptes distincts ni celle du CRUD des réponses V2.

## 9. Authentification et sécurité

La V2 utilise une authentification par clés API personnelles Omeka S, vérifiées côté serveur. La connexion avec le compte de développement a été testée.

Les mécanismes de sécurité comprennent :

- Sessions PHP et contrôles d'accès selon le rôle.
- Jetons CSRF pour les opérations d'écriture.
- Invitations temporaires à usage unique, stockées sous forme d'empreinte.
- Correspondances modèles-animaux conservées dans SQLite hors du dossier web public.
- Configuration et clés API non publiées sur GitHub.
- Intégration OAuth pour GitHub et Google.

### Méthodes de connexion — mise à jour du 5 décembre 2026

Suite aux retours des étudiants dans les issues GitHub, de nouvelles méthodes d'authentification ont été intégrées à l'application.

| Méthode | État |
|---|---|
| Omeka S | Disponible — connexion testée |
| GitHub OAuth | Intégrée — identité vérifiée et accès au tableau de bord testé avec les clés Omeka S |
| Google OAuth | Intégrée — application passée en production, parcours testé avec le compte de développement et les clés Omeka S |
| CAS Paris 8 | Non opérationnelle — intégration CAS restant à finaliser |

### Nouvelle interface d'authentification

L'interface de connexion a été entièrement repensée afin d'améliorer l'expérience utilisateur.

Elle propose :

- Une présentation moderne en deux panneaux.
- Une identité visuelle dédiée à Gathering Evidence.
- Une représentation des quatre codes animaux.
- Un formulaire de connexion Omeka S.
- Des boutons de connexion GitHub et Google.
- Des messages explicatifs concernant les méthodes de connexion.
- Un accès à la documentation.

La version compacte a été vérifiée sur ordinateur. La validation sur mobile reste à effectuer.

[Accéder à la nouvelle interface de connexion](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)

GitHub et Google vérifient l'identité externe ; les clés personnelles Omeka S restent nécessaires pour accéder aux ressources et effectuer les opérations autorisées.

Les secrets OAuth sont conservés hors du dossier web public. L'harmonisation des identités entre les applications reste à valider.

Les protections doivent être vérifiées en conditions réelles avant de considérer l'anonymat comme entièrement validé.

## 10. Publication sur GitHub Pages

### Accéder à l'application

- [Application — Gathering Evidence](https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html)
- [Nouvelle interface d'authentification](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)
- [Tableau de bord V2](https://maroua-artinq8.alwaysdata.net/api-v2/dashboard.php)
- [Code source de la V2](api-v2/)

### Architecture de publication

GitHub Pages héberge le point d'entrée statique ; Alwaysdata exécute PHP et assure la communication avec Omeka S.

La V2 n'utilise plus `responses.json` comme source principale des réponses : ce fichier appartient à la version de démonstration initiale.

La V2 est désormais accessible publiquement sur Alwaysdata après retrait de la protection temporaire de test. Les fonctionnalités protégées restent soumises à l'authentification applicative.

Google OAuth est désormais configuré en production. Le parcours avec un autre utilisateur reste à vérifier.

Depuis le 5 décembre 2026, les 21 fichiers sources de la V2 sont également disponibles dans le dossier `api-v2/` du dépôt GitHub :

- 18 fichiers PHP.
- 2 fichiers CSS.
- 1 fichier JavaScript.

Les configurations privées, les secrets OAuth, les clés API et la base SQLite confidentielle ne sont pas inclus dans le code source publié.

## 11. Exécution locale

Le prototype initial a été développé avec XAMPP et Omeka S :

1. Démarrer Apache et MySQL/MariaDB.
2. Vérifier l'installation locale d'Omeka S.
3. Ouvrir l'interface locale du prototype initial.
4. Utiliser le backend PHP configuré pour les opérations autorisées.

La V2 nécessite :

- Un environnement PHP.
- L'extension cURL.
- L'extension PDO SQLite.
- Une connexion HTTPS.
- Une configuration privée.
- Un accès à l'instance Omeka S commune.
- Une configuration OAuth pour GitHub et Google.

Les fichiers de configuration et la base privée ne doivent pas être placés dans le dépôt public.

L'installation locale initiale ne constitue pas à elle seule une procédure de déploiement de la V2.

## 12. Formulaire de l'exercice

Une copie d'écran du formulaire papier correspondant à l'exercice 08 — Gathering Evidence est disponible ci-dessous.

![Formulaire de l'Exercice 8](exercice8-formulaire.png)

## 13. Fichiers principaux du dépôt

| Fichier | Description |
|---|---|
| `README.md` | Présentation et documentation du projet |
| `response.html` | Point d'entrée de l'application |
| `responses.json` | Export historique de démonstration |
| `artificial_inquiries.ttl` | Ontologie RDF initiale |
| `diagram_class.md` | Diagramme de classes |
| `exercice8-formulaire.png` | Capture du formulaire papier |
| `omk.sql` | Export SQL historique à vérifier avant toute réutilisation |
| `resource-template/` | Ressources de modélisation initiales Omeka S |
| [`api-v2/`](api-v2/) | Code source de la version PHP déployée |

### Backend V2

| Fichier | Rôle |
|---|---|
| `login-omeka.php` | Interface et traitement de l'authentification |
| `logout.php` | Déconnexion et fermeture de session |
| `omeka.php` | Communication avec l'API Omeka S |
| `github-login.php` | Initialisation de l'authentification GitHub |
| `github-callback.php` | Traitement du retour OAuth GitHub |
| `google-login.php` | Initialisation de l'authentification Google |
| `google-callback.php` | Traitement du retour OAuth Google |
| `dashboard.php` | Tableau de bord principal |
| `enquetes.php` | Gestion des participants et des enquêtes |
| `suivi-exercices.php` | Suivi et navigation entre les exercices |
| `modeles.php` | Gestion des modèles |
| `selection-modeles.php` | Sélection des quatre modèles |
| `partenaire.php` | Gestion du partenariat et des invitations |
| `anonymisation.php` | Gestion confidentielle des correspondances |
| `codes-anonymes.php` | Gestion des codes animaux |
| `taches.php` | Gestion et sélection des tâches |
| `collecte.php` | Collecte et gestion des réponses |
| `passations.php` | Synchronisation du suivi de l'exercice |
| `design.css` | Styles généraux de l'application |
| `login-premium.css` | Design de l'interface d'authentification |
| `enhancements.js` | Interactions et améliorations ergonomiques |

Ces fichiers sont publiés dans `api-v2/` sur GitHub et déployés sur Alwaysdata.

GitHub Pages ne peut pas exécuter PHP ; le backend actif reste hébergé sur Alwaysdata.

## 14. Limites et perspectives

### État de validation au 5 décembre 2026

| Fonctionnalité | État |
|---|---|
| Connexion Omeka S, participant et enquête | Testés avec le compte de développement |
| Sélection de quatre modèles et quatre tâches | Testée |
| Tableau de bord et suivi des exercices | Déployés, affichage vérifié |
| Relations RDF entre exercices 7.b, 8, 9 et 10.a | Enregistrées pour l'exercice 8 |
| Invitation partenaire | Génération d'invitation testée |
| Attribution anonyme | Implémentée ; scénario réel à deux comptes à valider |
| CRUD des modèles et tâches | Testé avec le compte de développement |
| Autocomplétion | Réutilisation testée |
| Nouvelle interface de connexion | Déployée et vérifiée sur ordinateur |
| Dictée vocale | Fonction intégrée ; fonctionnement à valider |
| Code source V2 sur GitHub | Publié le 5 décembre 2026 |
| Collecte CRUD V2 et synchronisation des passations | Implémentées ; test complet restant |
| Relation `produitePar` | À finaliser sans compromettre l'anonymat |
| Interopérabilité et identité commune | À valider entre applications |
| Publication publique V2 | Effectuée |
| GitHub OAuth | Parcours testé avec le compte de développement |
| Google OAuth | Mode production activé ; parcours testé avec le compte de développement |
| CAS Paris 8 | Non opérationnel ; intégration à finaliser |
| Réévaluation par les testeurs | À effectuer |

### Prise en compte des retours

Les retours des étudiants et les recommandations pédagogiques sont pris en compte dans les mises à jour successives de l'application.

Les principales améliorations apportées concernent :

- L'intégration de nouvelles méthodes d'authentification.
- L'amélioration de l'ergonomie et du design.
- L'autocomplétion et la réutilisation des ressources communes.
- La gestion des modèles et des tâches.
- Les contrôles de propriété et d'accès.
- La navigation entre les exercices.
- Le suivi de la progression.
- La publication du code source complet de la V2.

Les prochaines validations concernent la collecte des seize réponses réelles, la confidentialité des associations, la compatibilité avec les exercices liés, la validation de Google avec un autre utilisateur ainsi que l'intégration CAS.

## 15. Références

- Artificial Inquiries Vademecum, septembre 2025, exercice 8, page 54.
- Documentation Omeka S : https://omeka.org/s/docs/
- API Omeka S : https://omeka.org/s/docs/developer/api/
- Instance commune : https://humanum-p8.fr/omk_artificialinquiries/
- Dépôt GitHub : https://github.com/MarouaBenjelloun/ArtificialInquiries_8
