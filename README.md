
# Ex8 — Gathering Evidence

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
- La sélection et l'ajout de modèles et de tâches.
- Un espace partenaire avec invitation et attribution des codes animaux.
- Une interface de collecte par animal, avec progression sur 16 réponses.
- Des opérations de gestion des réponses réservées au partenaire autorisé.
- Une consultation anonymisée pour le participant.
- Une interface d'authentification proposant Omeka S, GitHub et Google.

### Navigation dans l'enquête commune

L'application affiche les exercices référencés dans Omeka S et met en évidence ceux liés à l'exercice 8. Les liens transmettent les paramètres `enquete` et `lang` ; la compatibilité effective avec les autres applications reste à vérifier.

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

Les réponses contiennent notamment un titre, un identifiant métier, le texte original, la tâche, le code animal et les liens vers l'enquête et l'exercice. Les opérations d'écriture passent par PHP. La synchronisation de la passation est prévue après les opérations de collecte, avec possibilité de relancer le suivi en cas d'échec.

Documentation : https://omeka.org/s/docs/developer/api/

## 8. Fonctionnalités CRUD

Le CRUD a été testé dans la version initiale locale et dans la première version connectée à Omeka S commune avec le compte de développement. La V2 adapte ces opérations au rôle du partenaire.

| Opération | Fonctionnalité V2 |
|---|---|
| Create | Enregistrer une réponse pour une tâche et un animal |
| Read | Consulter les réponses anonymisées |
| Update | Corriger une réponse autorisée |
| Delete | Supprimer une réponse autorisée |

Les écritures sont réservées au partenaire associé à l'enquête, avec contrôle de session et jeton CSRF. Le participant consulte les réponses sans accéder à la correspondance privée des modèles. Le scénario CRUD complet de la V2 avec deux comptes reste à tester.

## 9. Authentification et sécurité

La V2 utilise une authentification par clés API personnelles Omeka S, vérifiées côté serveur. La connexion avec le compte de développement a été testée.

- Sessions PHP et contrôles d'accès selon le rôle.
- Jetons CSRF pour les opérations d'écriture.
- Invitations temporaires à usage unique, stockées sous forme d'empreinte.
- Correspondances modèles-animaux conservées dans SQLite hors du dossier web public.
- Configuration et clés API non publiées sur GitHub.
- Intégration OAuth pour GitHub et Google.

### Méthodes de connexion — mise à jour du 1er décembre 2026

Suite aux retours des étudiants dans les issues GitHub, de nouvelles méthodes d'authentification ont été intégrées à l'application.

| Méthode | État |
|---|---|
| Omeka S | Disponible — connexion testée |
| GitHub OAuth | Intégrée — identité vérifiée et accès au tableau de bord testé avec les clés Omeka S |
| Google OAuth | Intégrée — parcours testé avec un compte autorisé, application Google encore en mode test |
| CAS Paris 8 | Intégration en cours — authentification universitaire non validée pour cette application |

### Nouvelle interface d'authentification

[Accéder à la nouvelle interface de connexion](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)

GitHub et Google vérifient l'identité externe ; les clés personnelles Omeka S restent nécessaires pour accéder aux ressources et effectuer les opérations autorisées.

Les secrets OAuth sont conservés hors du dossier web public. L'harmonisation des identités entre les applications reste à valider. Les protections doivent être vérifiées en conditions réelles avant de considérer l'anonymat comme entièrement validé.

## 10. Publication sur GitHub Pages

### Accéder à l'application

- [Application — Gathering Evidence](https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html)
- [Nouvelle interface d'authentification](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)
- [Tableau de bord V2](https://maroua-artinq8.alwaysdata.net/api-v2/dashboard.php)

GitHub Pages héberge le point d'entrée statique ; Alwaysdata exécute PHP et assure la communication avec Omeka S. La V2 n'utilise plus `responses.json` comme source principale des réponses : ce fichier appartient à la version de démonstration initiale.

La V2 est désormais accessible publiquement sur Alwaysdata après retrait de la protection temporaire de test. Les fonctionnalités protégées restent soumises à l'authentification applicative. Google reste limité aux comptes de test autorisés.

## 11. Exécution locale

Le prototype initial a été développé avec XAMPP et Omeka S :

1. Démarrer Apache et MySQL/MariaDB.
2. Vérifier l'installation locale d'Omeka S.
3. Ouvrir l'interface locale du prototype initial.
4. Utiliser le backend PHP configuré pour les opérations autorisées.

La V2 nécessite un environnement PHP avec cURL, PDO SQLite, HTTPS, une configuration privée et un accès à l'instance Omeka S commune. Les fichiers de configuration et la base privée ne doivent pas être placés dans le dépôt public. L'installation locale initiale ne constitue pas à elle seule une procédure de déploiement de la V2.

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

### Backend V2 déployé sur Alwaysdata

| Fichiers | Rôle |
|---|---|
| `login-omeka.php`, `logout.php`, `omeka.php` | Connexion, session et API |
| `github-login.php`, `github-callback.php` | Vérification OAuth GitHub |
| `google-login.php`, `google-callback.php` | Vérification OAuth Google |
| `dashboard.php`, `enquetes.php`, `suivi-exercices.php` | Enquête et suivi |
| `modeles.php`, `selection-modeles.php` | Gestion des modèles |
| `partenaire.php`, `anonymisation.php`, `codes-anonymes.php` | Partenariat et anonymisation |
| `taches.php` | Gestion des tâches |
| `collecte.php`, `passations.php` | Collecte et synchronisation |

Ces fichiers backend sont déployés sur Alwaysdata ; leur présence dans le dépôt GitHub n'est pas affirmée ici.

## 14. Limites et perspectives

### État de validation

| Fonctionnalité | État |
|---|---|
| Connexion Omeka S, participant et enquête | Testés avec le compte de développement |
| Sélection de quatre modèles et quatre tâches | Testée |
| Tableau de bord et suivi des exercices | Déployés, affichage vérifié |
| Relations RDF entre exercices 7.b, 8, 9 et 10.a | Enregistrées pour l'exercice 8 |
| Invitation et attribution anonyme | Implémentées ; scénario réel à deux comptes à valider |
| Collecte CRUD V2 et synchronisation des passations | Implémentées ; test complet restant |
| Relation `produitePar` | À finaliser sans compromettre l'anonymat |
| Interopérabilité et identité commune | À valider entre applications |
| Publication publique V2 | Effectuée |
| GitHub OAuth | Parcours testé avec le compte de développement |
| Google OAuth | Parcours testé ; ouverture à tous restante |
| CAS Paris 8 | En cours ; blocage à résoudre |
| Réévaluation par les testeurs | À effectuer |

Les prochaines validations concernent la collecte des seize réponses réelles, la confidentialité des associations, la compatibilité avec les exercices liés, l'ouverture de Google à tous les utilisateurs ainsi que l'intégration CAS.

Les retours des étudiants sont pris en compte dans les mises à jour successives de l'application et de sa documentation.

## 15. Références

- Artificial Inquiries Vademecum, septembre 2025, exercice 8, page 54.
- Documentation Omeka S : https://omeka.org/s/docs/
- API Omeka S : https://omeka.org/s/docs/developer/api/
- Instance commune : https://humanum-p8.fr/omk_artificialinquiries/
- Dépôt GitHub : https://github.com/MarouaBenjelloun/ArtificialInquiries_8
