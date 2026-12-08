# Ex8 — Gathering Evidence

**Master 2 THYP — Université Paris 8**  
**Dernière mise à jour : 8 décembre 2026**

[Accéder à l’application](https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html) · [Connexion directe](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php) · [Code source V2](api-v2/)

### Documentations

[Guide utilisateur](api-v2/docs/UTILISATEUR.md) · [Documentation technique](api-v2/docs/TECHNIQUE.md) · [Guide d'installation](api-v2/docs/INSTALLATION.md)

## 1. Description

Ce projet est réalisé dans le cadre de l'exercice 08 — Gathering Evidence du projet Artificial Inquiries (Master 2 THYP, Université Paris 8).

L'objectif est de collecter les réponses de quatre modèles à quatre tâches afin de pouvoir évaluer leur qualité de manière impartiale. Un partenaire attribue à chaque modèle un code animal :

- 🦒 `giraffe`
- 🦥 `sloth`
- 🐉 `dragon`
- 🦃 `turkey`

La correspondance entre les modèles et les animaux est confidentielle pendant l'évaluation. Les réponses sont associées à un identifiant de tâche et à un code animal.

L'application s'inscrit dans une enquête commune aux différents exercices du Vademecum et utilise les ressources partagées de l'instance Omeka S commune.

## 2. Méthode

1. Le participant se connecte et sélectionne ou crée son enquête.
2. Il sélectionne quatre modèles dans le catalogue commun.
3. Il génère une invitation et la transmet à son partenaire.
4. Le partenaire se connecte avec son propre compte et accepte l'invitation.
5. Le partenaire attribue quatre codes animaux distincts aux modèles.
6. Le participant sélectionne quatre tâches avec leurs consignes et les éventuels documents nécessaires, en privilégiant les ressources issues de l'exercice 7.a.
7. Le partenaire soumet les consignes aux modèles et collecte uniquement leur première réponse.
8. Il enregistre les réponses sous leur identifiant de tâche et leur code animal.
9. Les résultats anonymisés sont destinés à l'évaluation dans l'exercice 9.

### Exemple

Si le modèle associé au code `sloth` répond à la tâche `Z7`, la réponse est enregistrée sous `Z7/sloth`.

## 3. Résultats attendus

Quatre modèles exécutent chacune des quatre tâches, soit **16 réponses**.

L'exercice 8 est considéré comme terminé lorsque les seize réponses sont collectées.

Un mécanisme de synchronisation de la passation permet de relier la réalisation de l'exercice à l'enquête commune.

### État actuel des données

La première version locale utilisait quatre réponses de démonstration (Response 1 à Response 4). Elles ne constituent pas les résultats d'une enquête réelle.

Dans la V2, une enquête de test a été créée dans la base commune (item 384).

Les tâches de test portent les identifiants `EX8-TEST-01` à `EX8-TEST-04`. Elles ne proviennent pas de l'exercice 7.a.

La sélection et l'enregistrement de quatre modèles et de quatre tâches ont été vérifiés.

La récupération d'enquêtes créées depuis d'autres exercices a également été testée.

La génération d'une invitation partenaire est fonctionnelle.

La collecte complète des seize réponses avec deux comptes distincts reste à valider. Aucun résultat fictif n'est présenté comme une réponse réelle de modèle.

## 4. Technologies utilisées

- HTML5 et CSS3 : structure, présentation et responsive design.
- JavaScript : interactions, autocomplétion, dictée vocale et modals de traitement.
- PHP : backend, sessions, contrôle des droits et opérations API.
- PHP 8.4.28 : version CLI vérifiée sur Alwaysdata.
- Omeka S et API REST : ressources, métadonnées et relations RDF communes.
- SQLite : stockage privé des sélections, invitations, correspondances anonymes et informations de propriété.
- XAMPP et MariaDB : environnement de développement initial d'Omeka S.
- OAuth 2.0 : authentifications GitHub et Google.
- CAS : authentification universitaire Paris 8.
- HTTPS : communication sécurisée.
- Alwaysdata : hébergement du backend PHP.
- GitHub et GitHub Pages : gestion du dépôt et publication du point d'entrée public.

## 5. Modélisation des données

Le fichier `artificial_inquiries.ttl` décrit la modélisation initiale : Exercise, Partner, Model, AnimalCode, Task, Document et Response.

Le diagramme de classes est disponible dans [diagram_class.md](diagram_class.md).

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
| `foaf:account` | Identifiant du compte |
| `foaf:accountServiceHomepage` | Service d'authentification |
| `artinq:hasParticipant` | Association enquête-participant |
| `dcterms:isPartOf` | Association réponse ou passation-enquête |
| `artinq:porteSur` | Association à l'exercice concerné |
| `artinq:aPourTache` | Association réponse-tâche |
| `artinq:codeAnonyme` | Association réponse-code animal |
| `artinq:aPourReponse` | Association passation-réponses |
| `artinq:realiseePar` | Association passation-participant |
| `artinq:statut` | État de la passation |
| `dcterms:relation` | Relations entre exercices |

La relation `artinq:produitePar`, demandée pour la traçabilité, reste à finaliser dans Omeka S sans compromettre l'anonymat.

La correspondance réelle entre les modèles et les codes animaux est conservée dans un stockage privé afin d'éviter de révéler prématurément l'identité des modèles.

## 6. Interface utilisateur — response.html

`response.html` constitue le point d'entrée GitHub Pages de l'application PHP.

La page d'accueil présente le fonctionnement de l'exercice, les quatre codes animaux et les différentes possibilités de connexion.

Les informations concernant les connexions Omeka S, GitHub, Google et CAS Paris 8 ont été actualisées en français et en anglais.

### Fonctionnalités de la V2

- Une interface bilingue français/anglais.
- Quatre méthodes d'authentification : Omeka S, GitHub, Google et CAS Paris 8.
- La récupération ou la création du participant dans la base commune.
- La création et la sélection d'une enquête.
- La récupération des enquêtes associées à l'identité connectée.
- La consultation du suivi des exercices de l'enquête.
- L'affichage des exercices dans leur ordre naturel.
- La mise en évidence de l'exercice courant.
- Des liens vers les autres exercices.
- La consultation du catalogue commun des modèles et des tâches.
- La recherche et l'autocomplétion.
- La réutilisation des ressources existantes.
- La création des ressources manquantes.
- La modification et la suppression des ressources autorisées.
- La sélection et l'enregistrement de quatre modèles.
- La sélection et l'enregistrement de quatre tâches.
- Des sections distinctes pour les modèles et tâches déjà enregistrés.
- Des messages de confirmation.
- Des modals d'information pendant les traitements.
- La dictée vocale dans les champs compatibles.
- Un espace partenaire avec invitation.
- L'attribution confidentielle des codes animaux.
- Une interface de collecte avec progression sur 16 réponses.
- Une consultation anonymisée pour le participant.
- Un mécanisme de synchronisation de la passation.
- Un accès direct aux trois documentations du projet depuis les interfaces PHP.

### Navigation dans l'enquête commune

L'application affiche les exercices référencés dans Omeka S et met en évidence l'exercice 8.

Les liens transmettent les paramètres `enquete` et `lang`.

Les exercices sont présentés dans leur ordre naturel, notamment les exercices 2.a, 2.b, 3.a, 3.b, 7.a et 7.b.

La récupération des enquêtes communes a été testée avec GitHub, Google et CAS Paris 8.

Une enquête créée depuis un autre exercice peut être retrouvée en utilisant la même identité et la même méthode de connexion.

Les comptes associés à différents fournisseurs d'authentification ne sont pas automatiquement fusionnés.

| Exercice | Rôle |
|---|---|
| 7.a — Writing Guidelines | Consignes des tâches |
| 7.b — Choosing the Models | Choix des modèles |
| 8 — Gathering Evidence | Collecte anonymisée |
| 9 — Judgment Day | Évaluation des réponses |
| 10.a | Exercice lié dans Omeka S |

Les relations entre exercices sont prises en compte dans le suivi.

Le lien de l'exercice 7.a reste à confirmer. Le lien de l'exercice 9 renvoyait une erreur 404 lors d'un test précédent.

La validation complète des échanges de données entre les exercices reste à effectuer.

### Ergonomie

L'interface a été améliorée afin de faciliter la navigation et la compréhension des opérations.

Les modèles et tâches enregistrés sont affichés séparément du catalogue disponible.

Les utilisateurs disposent de compteurs de sélection, de filtres, de messages de confirmation et d'indications concernant les opérations autorisées.

Lorsqu'un traitement est lancé, un modal informe l'utilisateur que l'opération est en cours.

La dictée vocale facilite la saisie des informations dans les champs de texte compatibles.

Les interfaces PHP proposent également un pied de page contenant des liens vers :

- Le guide utilisateur.
- La documentation technique.
- Le guide d'installation.
- La documentation officielle de l'API Omeka S.

Les libellés des liens sont adaptés à la langue sélectionnée.

## 7. Intégration avec l'API Omeka S

La première version utilisait une instance locale (`http://localhost/omeka-s/api/items`).

La V2 communique avec l'instance commune :

- Base : https://humanum-p8.fr/omk_artificialinquiries/
- API : https://humanum-p8.fr/omk_artificialinquiries/api/
- Exercice 8 : item 24.
- Classe des réponses : ReponseLLM (147).
- Modèle de ressource des réponses : 69.

Les réponses contiennent notamment :

- Un titre.
- Un identifiant métier.
- Le texte original.
- La tâche associée.
- Le code animal.
- La relation avec l'enquête.
- La relation avec l'exercice.

Les opérations d'écriture passent par le backend PHP.

Les ressources communes sont consultées directement dans Omeka S afin de favoriser leur réutilisation entre les exercices.

### Synchronisation de la passation

Le mécanisme de synchronisation est implémenté dans `passations.php`.

Il permet de relier la réalisation de l'exercice à l'enquête commune, notamment à travers les propriétés `dcterms:isPartOf` et `artinq:porteSur`.

La synchronisation est prévue après les opérations de collecte, avec possibilité de relancer le suivi en cas d'échec.

### Prise en compte du retour d'interopérabilité — Issue #15

Suite au retour concernant l'impossibilité de reconnaître l'exercice 8 comme terminé dans l'enquête commune, le mécanisme de passation intègre les relations suivantes :

- `dcterms:isPartOf` : association de la passation à l'enquête active.
- `artinq:porteSur` : association de la passation à l'exercice 8, correspondant à l'item 24 dans Omeka S.

Le mécanisme prévoit la mise à jour du statut de réalisation lorsque les seize réponses attendues sont enregistrées.

La correction est implémentée dans le backend et publiée sur GitHub.

La validation finale après l'enregistrement des seize réponses, ainsi que la reconnaissance de la passation depuis les autres applications, restent à effectuer.

[Consulter l'issue #15](https://github.com/MarouaBenjelloun/ArtificialInquiries_8/issues/15)

Documentation API : https://omeka.org/s/docs/developer/api/

## 8. Fonctionnalités CRUD

Le CRUD a été testé dans la version initiale locale et dans la première version connectée à Omeka S commune avec le compte de développement.

La V2 adapte ces opérations aux rôles du participant et du partenaire.

### Gestion des réponses

| Opération | Fonctionnalité V2 |
|---|---|
| Create | Enregistrer une réponse pour une tâche et un animal |
| Read | Consulter les réponses anonymisées |
| Update | Corriger une réponse autorisée |
| Delete | Supprimer une réponse autorisée |

Les écritures sont réservées au partenaire associé à l'enquête, avec contrôle de session, contrôle de propriété et jeton CSRF.

Le participant consulte les réponses sans accéder à la correspondance privée des modèles.

Le scénario CRUD complet des réponses avec deux comptes distincts reste à tester.

### Gestion des modèles et des tâches

Les opérations de création, consultation, modification et suppression ont été testées avec le compte de développement sur des ressources de test.

Les améliorations comprennent :

- La consultation des ressources communes.
- La recherche et l'autocomplétion.
- La réutilisation des ressources existantes.
- La création de nouveaux modèles et de nouvelles tâches.
- La modification des ressources appartenant à l'acteur connecté.
- La suppression des ressources autorisées.
- Le contrôle des ressources déjà utilisées.
- La prise en compte de la propriété des ressources.
- L'enregistrement des sélections.
- L'affichage distinct des sélections enregistrées.

Le fichier `ownership.php` introduit un mécanisme de contrôle de propriété adapté aux connexions directes.

Les contrôles sont effectués côté serveur et ne reposent pas uniquement sur la visibilité des boutons dans l'interface.

La validation des droits entre deux utilisateurs distincts reste nécessaire.

## 9. Authentification et sécurité

### Méthodes de connexion

Suite aux retours des étudiants et aux recommandations pédagogiques, quatre méthodes d'authentification sont désormais proposées.

| Méthode | État |
|---|---|
| Omeka S | Disponible — connexion testée |
| GitHub OAuth | Disponible — connexion directe testée |
| Google OAuth | Disponible — connexion directe testée |
| CAS Paris 8 | Disponible — connexion directe testée |

Les connexions GitHub, Google et CAS ne nécessitent plus la saisie de clés API personnelles Omeka S.

L'identité externe est vérifiée avant l'accès au tableau de bord.

Les opérations API des connexions directes utilisent une configuration serveur privée.

### Identification du participant

Lors de la connexion, l'application recherche le participant correspondant à l'identité authentifiée.

Si le participant existe déjà dans Omeka S, son identifiant est récupéré.

Dans le cas contraire, un participant est créé dans la base commune.

L'identification prend notamment en compte le compte et le service d'authentification.

Les enquêtes sont ensuite recherchées à partir de leur relation avec le participant.

### Nouvelle interface d'authentification

L'interface de connexion a été entièrement repensée afin d'améliorer l'expérience utilisateur.

Elle propose :

- Une présentation moderne en deux panneaux.
- Une identité visuelle dédiée à Gathering Evidence.
- Une représentation des quatre codes animaux.
- Un formulaire de connexion Omeka S.
- Des boutons de connexion GitHub, Google et CAS Paris 8.
- Des messages explicatifs.
- Une interface bilingue.
- Un accès aux trois documentations du projet.

La version sur ordinateur a été vérifiée. La validation complète sur mobile reste à effectuer.

[Accéder à l'interface de connexion](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)

### Mécanismes de sécurité

- Sessions PHP.
- Vérification des identités externes.
- Contrôles d'accès selon le rôle.
- Jetons CSRF pour les opérations d'écriture.
- Invitations temporaires à usage unique.
- Stockage des empreintes des invitations.
- Contrôles de propriété côté serveur.
- Correspondances modèles-animaux conservées hors du dossier web public.
- Configuration API et secrets OAuth conservés dans un espace privé.
- Communication HTTPS.

### Stockage privé

Deux bases SQLite sont utilisées :

- `anonymisation.sqlite` : sélections, partenariats et correspondances anonymes.
- `resource-owners.sqlite` : associations entre les ressources et leurs propriétaires applicatifs.

Les configurations privées et les bases SQLite ne doivent pas être publiées sur GitHub.

Les permissions du compte API utilisé par le serveur doivent être adaptées aux opérations nécessaires et validées avec l'administration.

Les protections doivent être vérifiées en conditions réelles avec plusieurs comptes avant de considérer l'anonymat et les droits d'accès comme entièrement validés.

## 10. Publication sur GitHub Pages et Alwaysdata

### Accéder à l'application

- [Application — Gathering Evidence](https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html)
- [Interface d'authentification](https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php)
- [Tableau de bord V2](https://maroua-artinq8.alwaysdata.net/api-v2/dashboard.php)
- [Code source de la V2](api-v2/)

### Architecture de publication

GitHub Pages héberge le point d'entrée statique.

Alwaysdata exécute le backend PHP et assure la communication avec Omeka S.

La V2 n'utilise plus `responses.json` comme source principale des réponses. Ce fichier appartient à la version de démonstration initiale.

L'application est accessible publiquement sur Alwaysdata. Les fonctionnalités protégées restent soumises à l'authentification applicative.

Google OAuth est configuré en production.

Les connexions directes GitHub, Google et CAS sont disponibles.

### Code source

La version déployée sur Alwaysdata au 8 décembre 2026 comprend :

- 21 fichiers PHP.
- 2 fichiers CSS.
- 1 fichier JavaScript.
- 3 documentations Markdown.

Les 24 fichiers sources du backend et les trois documentations ont été publiés sur GitHub.

La version du backend déployée sur Alwaysdata est synchronisée avec le dépôt GitHub depuis le 8 décembre 2026.

Les 21 fichiers PHP ont fait l'objet d'une vérification syntaxique sans erreur.

Une vérification ciblée des fichiers destinés à la publication n'a détecté aucune valeur secrète inscrite directement dans les fichiers d'authentification contrôlés. Cette vérification ne constitue pas un audit de sécurité exhaustif.

Les configurations privées, secrets OAuth, clés API et bases SQLite confidentielles sont exclus de l'archive de publication.

### Documentations

Trois documentations distinctes sont disponibles :

| Documentation | Contenu |
|---|---|
| [Guide utilisateur](api-v2/docs/UTILISATEUR.md) | Connexion, enquête, modèles, tâches, partenariat et collecte |
| [Documentation technique](api-v2/docs/TECHNIQUE.md) | Architecture, API, RDF, authentification, CRUD et sécurité |
| [Guide d'installation](api-v2/docs/INSTALLATION.md) | Prérequis, configuration et déploiement |

Les trois fichiers sont publiés sur GitHub et disponibles dans le dossier [api-v2/docs](api-v2/docs/).

Des liens directs vers ces documentations sont intégrés dans les interfaces PHP de l'application, avec des libellés en français et en anglais.

L'accessibilité des trois documentations a été vérifiée avec succès.

## 11. Exécution locale et installation

Le prototype initial a été développé avec XAMPP et Omeka S :

1. Démarrer Apache et MySQL/MariaDB.
2. Vérifier l'installation locale d'Omeka S.
3. Ouvrir l'interface locale du prototype initial.
4. Utiliser le backend PHP configuré pour les opérations autorisées.

### Prérequis de la V2

- Un environnement PHP.
- PHP 8.4.28 : version CLI vérifiée sur Alwaysdata.
- L'extension cURL.
- PDO et PDO SQLite.
- SQLite3.
- SimpleXML.
- OpenSSL.
- Sessions PHP.
- Une connexion HTTPS.
- Une configuration privée.
- Un accès autorisé à l'instance Omeka S commune.
- Une configuration OAuth pour GitHub et Google.
- Un accès au service CAS Paris 8.

Les fichiers de configuration et les bases privées doivent être placés en dehors du dossier web public.

L'installation locale initiale ne constitue pas à elle seule une procédure de déploiement de la V2.

Une documentation d'installation distincte est disponible pour présenter les prérequis, la configuration et le déploiement.

[Consulter le guide d'installation](api-v2/docs/INSTALLATION.md)

La reproductibilité complète sur un autre serveur reste à vérifier.

## 12. Formulaire de l'exercice

Une copie d'écran du formulaire papier correspondant à l'exercice 08 — Gathering Evidence est disponible ci-dessous.

![Formulaire de l'Exercice 8](exercice8-formulaire.png)

## 13. Fichiers principaux du dépôt

| Fichier | Description |
|---|---|
| `README.md` | Présentation générale du projet |
| `response.html` | Point d'entrée de l'application |
| `responses.json` | Export historique de démonstration |
| `artificial_inquiries.ttl` | Ontologie RDF initiale |
| `diagram_class.md` | Diagramme de classes |
| `exercice8-formulaire.png` | Capture du formulaire papier |
| `omk.sql` | Export SQL historique à vérifier avant toute réutilisation |
| `resource-template/` | Ressources de modélisation initiales Omeka S |
| `privacy.html` | Politique de confidentialité |
| `terms.html` | Conditions d'utilisation |
| `api-v2/` | Code source du backend PHP |
| `api-v2/docs/` | Documentations du projet |

### Backend V2 déployé

| Fichier | Rôle |
|---|---|
| `login-omeka.php` | Interface et traitement de l'authentification |
| `logout.php` | Déconnexion et fermeture de session |
| `omeka.php` | Communication avec l'API Omeka S |
| `github-login.php` | Initialisation de l'authentification GitHub |
| `github-callback.php` | Traitement du retour OAuth GitHub |
| `google-login.php` | Initialisation de l'authentification Google |
| `google-callback.php` | Traitement du retour OAuth Google |
| `cas-login.php` | Authentification CAS Paris 8 |
| `direct-auth.php` | Gestion des connexions directes |
| `ownership.php` | Contrôles de propriété des ressources |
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
| `enhancements.js` | Interactions, dictée vocale, modals et liens documentaires |

### Documentation complémentaire

| Fichier | Rôle |
|---|---|
| [UTILISATEUR.md](api-v2/docs/UTILISATEUR.md) | Guide utilisateur |
| [TECHNIQUE.md](api-v2/docs/TECHNIQUE.md) | Documentation technique |
| [INSTALLATION.md](api-v2/docs/INSTALLATION.md) | Guide d'installation |

GitHub Pages ne peut pas exécuter PHP. Le backend actif reste hébergé sur Alwaysdata.

## 14. Limites et perspectives

### État de validation au 8 décembre 2026

| Fonctionnalité | État |
|---|---|
| Connexion Omeka S | Testée |
| Connexion directe GitHub | Testée |
| Connexion directe Google | Testée |
| Connexion directe CAS Paris 8 | Testée |
| Récupération du participant existant | Testée |
| Création et sélection d'une enquête | Testées |
| Récupération des enquêtes communes | Testée avec GitHub, Google et CAS |
| Tableau de bord | Déployé et testé |
| Affichage de l'exercice courant | Vérifié |
| Ordre naturel des exercices | Vérifié |
| Navigation entre exercices | Implémentée |
| Interface français/anglais | Testée |
| Sélection de quatre modèles | Testée |
| Sélection de quatre tâches | Testée |
| Enregistrement des sélections | Vérifié |
| Affichage distinct des sélections enregistrées | Vérifié |
| CRUD des modèles et tâches | Testé sur des ressources de test |
| Autocomplétion et réutilisation | Testées |
| Création de ressources manquantes | Testée sur des ressources de test |
| Dictée vocale | Testée |
| Modals de traitement | Testés |
| Génération d'une invitation | Testée |
| Acceptation de l'invitation | À valider avec un partenaire |
| Attribution anonyme | Implémentée, test complet restant |
| Contrôles de propriété | Implémentés, test entre comptes restant |
| Collecte des seize réponses | Test complet restant |
| CRUD des réponses V2 | Implémenté, test complet restant |
| Synchronisation de la passation | Implémentée, validation finale restante |
| Relations demandées dans l'issue #15 | Implémentées et publiées, test d'interopérabilité restant |
| Relation `artinq:produitePar` | À finaliser sans compromettre l'anonymat |
| Publication publique sur Alwaysdata | Effectuée |
| Actualisation de response.html | Effectuée |
| Trois documentations distinctes | Rédigées et publiées |
| Publication des documentations sur GitHub | Effectuée et vérifiée |
| Liens directs vers les documentations | Intégrés dans les interfaces PHP |
| Accessibilité des documentations | Vérifiée |
| Synchronisation du code source | Effectuée |
| Vérification syntaxique PHP | 21 fichiers sans erreur |
| Réévaluation par les testeurs | À effectuer |

### Prise en compte des recommandations pédagogiques

Les recommandations du professeur et les retours des étudiants sont pris en compte dans les mises à jour successives de l'application.

| Recommandation | Réponse apportée |
|---|---|
| Autocomplétion et ressources communes | Recherche, réutilisation et création de ressources |
| Modals pour les traitements longs | Modal de traitement intégré et testé |
| Affichage de l'exercice courant | Exercice 8 mis en évidence |
| Liens vers les documentations | Trois guides publiés et accessibles |
| Ordre des exercices | Affichage dans l'ordre naturel |
| CRUD réservé au propriétaire | Contrôles de propriété côté serveur |
| Dictée orale | Fonction intégrée aux champs compatibles |
| Récupération du participant existant | Recherche par identité et service d'authentification |
| Enquête commune | Récupération des enquêtes associées au participant |
| Interface bilingue | Français et anglais |
| Relations entre exercices | Relations RDF et mécanisme de passation |
| Suivi de la réalisation de l'exercice | Relations `dcterms:isPartOf` et `artinq:porteSur` implémentées |
| Accessibilité du projet | Publication sur GitHub Pages et Alwaysdata |
| Documentation du projet | Guides utilisateur, technique et installation disponibles |

### Principales améliorations apportées

- Intégration de quatre méthodes d'authentification.
- Suppression de la saisie obligatoire des clés personnelles Omeka S pour les connexions externes.
- Amélioration de l'identification des participants.
- Récupération des enquêtes communes.
- Amélioration de l'ergonomie et du design.
- Harmonisation des pages Modèles et Tâches.
- Autocomplétion et réutilisation des ressources communes.
- Gestion des modèles et des tâches.
- Contrôles de propriété et d'accès.
- Dictée vocale.
- Modals de traitement.
- Navigation entre les exercices.
- Suivi de la progression.
- Intégration des relations nécessaires au suivi de la passation.
- Actualisation de la page d'accueil GitHub Pages.
- Rédaction et publication de trois documentations distinctes.
- Intégration des liens documentaires dans les interfaces PHP.
- Synchronisation des fichiers sources entre Alwaysdata et GitHub.
- Vérification syntaxique des fichiers PHP.

### Perspectives

Les prochaines validations concernent :

- L'acceptation d'une invitation par un partenaire.
- L'attribution des quatre codes animaux.
- La collecte des seize réponses réelles.
- La confidentialité des associations entre modèles et animaux.
- Les contrôles de propriété entre plusieurs utilisateurs.
- La synchronisation finale de la passation.
- La reconnaissance de l'exercice 8 comme terminé depuis les autres applications.
- La compatibilité avec les exercices liés.
- La finalisation de la relation `artinq:produitePar`.
- La validation complète de l'interface sur mobile.
- L'ajout des trois liens documentaires distincts sur la page d'accueil publique.
- La vérification de la politique de confidentialité et des conditions d'utilisation.
- La validation de la procédure d'installation sur un autre environnement.
- Le traitement des issues GitHub après validation des corrections.
- La réévaluation du projet.

## 15. Références

- Artificial Inquiries Vademecum, septembre 2025, exercice 8, page 54.
- Documentation Omeka S : https://omeka.org/s/docs/
- API Omeka S : https://omeka.org/s/docs/developer/api/
- Instance commune : https://humanum-p8.fr/omk_artificialinquiries/
- Dépôt GitHub : https://github.com/MarouaBenjelloun/ArtificialInquiries_8
- Application : https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html
- [Guide utilisateur](api-v2/docs/UTILISATEUR.md)
- [Documentation technique](api-v2/docs/TECHNIQUE.md)
- [Guide d'installation](api-v2/docs/INSTALLATION.md)
