
# Ex8 — Gathering Evidence

## 1. Description

Ce projet est réalisé dans le cadre de l'exercice 08 — Gathering Evidence du projet Artificial Inquiries, au sein du Master 2 Technologies de l'Hypermédia de l'Université Paris 8.

L'objectif est de collecter les réponses de quatre modèles d'intelligence artificielle à différentes tâches afin de pouvoir évaluer leur qualité de manière impartiale.

Pour éviter de connaître l'identité réelle des modèles pendant l'évaluation, chaque modèle reçoit un nom de code correspondant à un animal :

- 🦒 `giraffe`
- 🦥 `sloth`
- 🐉 `dragon`
- 🦃 `turkey`

L'attribution des codes animaux est effectuée par un partenaire. La correspondance entre les modèles et les animaux est conservée de manière confidentielle.

Les réponses sont associées à un identifiant de tâche et à un code animal.

L'application s'inscrit également dans une démarche d'enquête commune permettant aux participants de réaliser les différents exercices du Vademecum et de suivre leur progression.

### Accéder à l'application

**Application en ligne :**

https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html

L'application est accessible aux étudiants et aux enseignants disposant d'un compte sur l'instance Omeka S commune et des permissions nécessaires.

## 2. Méthode

1. Le participant se connecte à l'application.
2. Il crée une nouvelle enquête ou sélectionne une enquête existante.
3. Il sélectionne les quatre modèles à évaluer, conformément à l'Exercice 07b.
4. Il sélectionne les quatre tâches et leurs consignes, conformément à l'Exercice 07a.
5. Il transmet une invitation sécurisée à son partenaire.
6. Le partenaire attribue un code animal distinct à chaque modèle.
7. Le partenaire transmet les instructions et les éventuels documents associés aux modèles.
8. Pour chaque tâche et chaque modèle, seule la première réponse est collectée.
9. Chaque réponse est enregistrée dans Omeka S avec l'identifiant de la tâche et le code animal correspondant.
10. Le participant consulte les réponses anonymisées sans connaître l'identité réelle des modèles.
11. Les résultats sont destinés à être exploités dans l'Exercice 09 — Judgment Day.

### Exemple

Si le modèle associé au nom de code `sloth` répond à la tâche `Z7`, le résultat est enregistré sous :

`Z7/sloth`

Cette méthode permet de préserver l'impartialité du participant lors de l'évaluation.

## 3. Résultats attendus

Quatre modèles exécutent chacun quatre tâches.

| Code animal | Tâche 1 | Tâche 2 | Tâche 3 | Tâche 4 |
|---|---|---|---|---|
| 🦒 giraffe | Réponse | Réponse | Réponse | Réponse |
| 🦥 sloth | Réponse | Réponse | Réponse | Réponse |
| 🐉 dragon | Réponse | Réponse | Réponse | Réponse |
| 🦃 turkey | Réponse | Réponse | Réponse | Réponse |

Au total, **16 réponses anonymisées** doivent être collectées et enregistrées conformément à l'énoncé de l'exercice.

Les résultats seront utilisés dans l'exercice suivant pour évaluer et comparer la qualité des réponses.

### État actuel des données

Une enquête de test a été créée dans l'instance Omeka S commune afin de vérifier les fonctionnalités de l'application.

Les quatre tâches de test suivantes ont été créées et sélectionnées :

| Identifiant | Titre |
|---|---|
| EX8-TEST-01 | Rédaction d'un email professionnel |
| EX8-TEST-02 | Développement Python |
| EX8-TEST-03 | Gestion de projet informatique |
| EX8-TEST-04 | Analyse des besoins utilisateurs |

La sélection et l'enregistrement des quatre modèles et des quatre tâches ont été vérifiés.

Les données de démonstration utilisées lors des premières phases du développement ne constituent pas les 16 réponses attendues dans une enquête réelle.

### Suivi de la progression

L'application permet de suivre :

- Le nombre de réponses collectées pour chaque animal.
- La progression globale de la collecte sur 16 réponses.
- L'état d'avancement de l'Exercice 08.
- La progression des autres exercices de l'enquête commune, selon les données disponibles dans Omeka S.

L'Exercice 08 est considéré comme terminé lorsque les quatre réponses de chacun des quatre modèles ont été collectées.

## 4. Technologies utilisées

- **HTML5** : structure des interfaces.
- **CSS3** : mise en forme et responsive design.
- **JavaScript** : interactions et gestion dynamique des interfaces.
- **PHP** : logique métier, authentification, gestion des sessions et opérations CRUD.
- **Omeka S** : gestion des ressources et des métadonnées.
- **API REST Omeka S** : consultation et manipulation des données.
- **RDF** : modélisation sémantique et relations entre les ressources.
- **SQLite** : stockage privé des invitations, des sélections et des correspondances anonymisées.
- **MariaDB** : base de données utilisée lors du développement local avec Omeka S.
- **XAMPP** : environnement de développement local initial.
- **Alwaysdata** : hébergement du backend PHP.
- **GitHub** : gestion et publication du projet.
- **GitHub Pages** : hébergement de la page publique d'accès à l'application.

## 5. Modélisation des données

### Ontologie initiale

Le projet utilise initialement une ontologie RDF définie dans le fichier :

`artificial_inquiries.ttl`

Cette ontologie décrit notamment les ressources suivantes :

- Exercise
- Partner
- Model
- AnimalCode
- Task
- Document
- Response

Les relations entre ces ressources sont représentées dans le diagramme de classes du projet.

Le vocabulaire RDF a été importé dans Omeka S lors de la première phase de développement.

### Adaptation au vocabulaire commun

L'application a ensuite été adaptée au vocabulaire Artificial Inquiries utilisé dans l'instance Omeka S commune.

Les principales classes utilisées sont :

| Classe | Description |
|---|---|
| Participant | Participant à une enquête |
| Enquete | Enquête regroupant les exercices |
| Exercice | Exercice du Vademecum |
| Passation | Réalisation d'un exercice dans une enquête |
| LLM | Modèle de langage |
| CodeAnonyme | Code animal associé à un modèle |
| Tache | Tâche à réaliser |
| Prompt | Instructions transmises au modèle |
| Document | Document complémentaire |
| ReponseLLM | Réponse collectée |

### Principales relations RDF

| Propriété | Description |
|---|---|
| `artinq:hasParticipant` | Associe une enquête à son participant |
| `artinq:porteSur` | Associe une ressource à un exercice |
| `artinq:aPourTache` | Associe une réponse à une tâche |
| `artinq:codeAnonyme` | Associe une réponse à un code animal |
| `artinq:aPourDocument` | Associe une tâche à un document |
| `artinq:aPourPrompt` | Associe une tâche à des instructions |
| `artinq:realiseePar` | Associe une passation à un participant |
| `artinq:aPourReponse` | Associe une passation à ses réponses |
| `artinq:statut` | Indique l'état d'avancement d'une passation |
| `dcterms:isPartOf` | Associe une réponse ou une passation à une enquête |
| `dcterms:relation` | Relie les exercices entre eux |

La propriété `artinq:produitePar` est prévue pour assurer la traçabilité entre une réponse et son modèle producteur. Son intégration dans Omeka S doit respecter la confidentialité nécessaire à l'évaluation à l'aveugle.

Actuellement, la correspondance réelle entre les modèles et les codes animaux est conservée dans une base privée.

### Relations avec les autres exercices

L'Exercice 08 est associé aux exercices suivants :

| Exercice | Relation avec l'Exercice 08 |
|---|---|
| Exercice 07a | Récupération des tâches et des consignes |
| Exercice 07b — Choosing the Models | Sélection des modèles à évaluer |
| Exercice 09 — Judgment Day | Évaluation des réponses anonymisées |
| Exercice 10a | Continuité de l'enquête et exploitation des résultats |

Les relations RDF avec les exercices 07b, 09 et 10a sont enregistrées dans Omeka S.

Le référencement de l'Exercice 07a dans la base commune reste à confirmer.

## 6. Interface utilisateur

L'application propose une interface bilingue en français et en anglais, adaptée aux ordinateurs et aux appareils mobiles.

### 6.1. Page d'accès — response.html

Le fichier `response.html`, hébergé sur GitHub Pages, constitue le point d'entrée public de l'application.

Cette page présente :

- Les objectifs de l'Exercice 08.
- Le principe de l'évaluation à l'aveugle.
- Les quatre codes animaux.
- Le déroulement de l'exercice.
- Les instructions de connexion à Omeka S.
- L'intégration dans l'enquête commune.
- Un bouton d'accès à l'application.
- Un sélecteur de langue français et anglais.

Elle permet d'accéder à l'application PHP hébergée sur Alwaysdata et de transmettre les paramètres de l'enquête et de la langue.

### 6.2. Tableau de bord

Le tableau de bord permet :

- D'identifier le participant connecté.
- De créer une nouvelle enquête.
- De sélectionner une enquête existante.
- De consulter l'enquête active.
- D'accéder à la gestion des modèles.
- D'accéder à la gestion des tâches.
- D'accéder à l'espace partenaire.
- De consulter les réponses anonymisées.
- De suivre la progression de la collecte.
- De consulter les autres exercices de l'enquête.

### 6.3. Gestion des modèles

Cette interface permet :

- De consulter les modèles enregistrés dans Omeka S.
- D'ajouter un nouveau modèle.
- De renseigner son nom, son fournisseur et sa version.
- De sélectionner quatre modèles distincts pour une enquête.
- De conserver la sélection effectuée.

### 6.4. Gestion des tâches et des consignes

Cette interface permet :

- De consulter les tâches disponibles dans Omeka S.
- De rechercher les tâches.
- D'ajouter une nouvelle tâche.
- De renseigner son identifiant, son titre et ses instructions.
- D'associer des documents complémentaires.
- De sélectionner quatre tâches pour une enquête.
- De mettre les consignes à disposition du partenaire.

### 6.5. Espace partenaire

L'espace partenaire permet :

- De générer une invitation sécurisée.
- De rejoindre une enquête à l'aide d'un code d'invitation.
- D'attribuer les quatre codes animaux aux modèles sélectionnés.
- De consulter les tâches et les instructions.
- De collecter et d'enregistrer les réponses.
- De conserver la confidentialité de l'identité des modèles.

### 6.6. Collecte des réponses

La collecte est organisée autour de quatre cartes interactives :

- 🦒 Girafe
- 🦥 Paresseux
- 🐉 Dragon
- 🦃 Dindon

Chaque carte permet d'accéder aux réponses associées au code animal correspondant.

L'interface affiche les tâches, les consignes, les réponses enregistrées et la progression de la collecte.

Les opérations d'écriture sont réservées au partenaire autorisé.

### 6.7. Suivi de l'enquête commune

L'application intègre une section permettant de consulter les exercices référencés dans Omeka S.

Cette section affiche :

- La liste des exercices.
- Le nom des étudiants responsables.
- L'état d'avancement disponible pour chaque exercice.
- Une barre de progression générale.
- Les liens permettant d'accéder aux autres applications.
- Une mise en évidence des exercices liés à l'Exercice 08.

Cette fonctionnalité permet d'inscrire l'application dans le parcours global de l'enquête Artificial Inquiries.

## 7. Intégration avec l'API Omeka S

### Environnement local initial

Lors de la première phase du projet, l'application utilisait une instance locale d'Omeka S accessible notamment à l'adresse :

`http://localhost/omeka-s/api/items`

Cette phase a permis de développer et de tester la modélisation des ressources, les templates et les opérations CRUD.

### Instance commune

L'application utilise désormais l'instance Omeka S commune du projet Artificial Inquiries :

https://humanum-p8.fr/omk_artificialinquiries/

L'API REST est accessible à l'adresse :

https://humanum-p8.fr/omk_artificialinquiries/api/

Les opérations sont réalisées par l'intermédiaire du backend PHP hébergé sur Alwaysdata.

Les données manipulées comprennent notamment :

- Les participants.
- Les enquêtes.
- Les exercices.
- Les modèles de langage.
- Les tâches et les consignes.
- Les documents.
- Les codes animaux.
- Les réponses.
- Les passations.

Les réponses sont destinées à être enregistrées directement dans Omeka S en utilisant le vocabulaire et les modèles de ressources communs.

### Interopérabilité entre les exercices

L'application prend en charge les paramètres suivants dans les URL :

- `enquete` : identifiant de l'enquête.
- `lang` : langue de l'interface.

Exemple :

`response.html?enquete=384&lang=fr`

Ces paramètres permettent de transmettre le contexte de l'enquête lors de la navigation entre les applications.

L'accès à une enquête transmise dans l'URL est soumis à une vérification des droits du participant.

La compatibilité effective avec les autres applications dépend également de leur prise en charge de ces conventions et des identités utilisées.

Documentation officielle :

https://omeka.org/s/docs/developer/api/

## 8. Fonctionnalités CRUD

Les opérations CRUD ont été implémentées et testées lors de la phase de développement locale, puis adaptées à l'instance Omeka S commune.

Dans la version actuelle, ces opérations sont intégrées au processus de collecte et d'anonymisation des réponses.

| Opération | Fonctionnalité |
|---|---|
| Create | Enregistrer une nouvelle réponse dans Omeka S |
| Read | Consulter les réponses enregistrées |
| Update | Modifier une réponse autorisée |
| Delete | Supprimer une réponse autorisée |

### Répartition des droits

| Opération | Participant | Partenaire autorisé |
|---|---|---|
| Create | Non | Oui |
| Read | Oui | Oui |
| Update | Non | Oui |
| Delete | Non | Oui |

Cette répartition permet de préserver le principe d'évaluation à l'aveugle.

Le partenaire est chargé de collecter et d'enregistrer les réponses, tandis que le participant consulte les résultats anonymisés.

Les vérifications portent notamment sur :

- L'identité de l'utilisateur connecté.
- Son rôle dans l'enquête.
- Ses droits d'accès.
- La tâche associée à la réponse.
- Le code animal correspondant.
- L'appartenance de la réponse à l'enquête.
- La prévention des doublons.

Les opérations CRUD utilisent l'API REST Omeka S et ne reposent pas sur des modifications fictives en mémoire du navigateur.

### Procédure de test du CRUD

1. Se connecter avec un compte Omeka S.
2. Créer une enquête de test.
3. Sélectionner quatre modèles et quatre tâches.
4. Générer une invitation partenaire.
5. Rejoindre l'enquête depuis un deuxième compte Omeka S.
6. Attribuer les codes animaux aux modèles.
7. Enregistrer une réponse de test.
8. Consulter la réponse enregistrée.
9. Modifier son contenu depuis l'espace partenaire.
10. Vérifier la prise en compte de la modification.
11. Supprimer uniquement la réponse de test créée.
12. Vérifier sa disparition et l'actualisation de la progression.

Les opérations CRUD ont été testées avec succès dans les précédentes phases de développement, notamment avec l'instance Omeka S commune depuis le compte de développement.

Le scénario complet avec deux comptes distincts reste à valider dans la version actuelle.

## 9. Authentification et sécurité

### Authentification

L'application utilise une authentification fondée sur les clés API personnelles d'Omeka S.

Chaque utilisateur peut accéder à l'application avec ses propres identifiants :

- Key Identity : identifiant de clé API.
- Key Credential : clé secrète API.

Après authentification, le participant est identifié et peut accéder à ses enquêtes.

La gestion des participants s'appuie notamment sur les propriétés :

- `foaf:account`
- `foaf:accountServiceHomepage`

Cette approche suit le principe d'identification des participants dans l'instance commune.

### Comment obtenir ses clés API ?

1. Se connecter à l'instance Omeka S commune :

   https://humanum-p8.fr/omk_artificialinquiries/admin

2. Accéder à son profil utilisateur.
3. Ouvrir la rubrique des clés API, si les permissions du compte le permettent.
4. Utiliser ses propres clés API ou en générer de nouvelles.
5. Accéder à l'application Gathering Evidence.
6. Renseigner les deux clés dans le formulaire de connexion.
7. Accéder au tableau de bord.

L'authentification a été vérifiée avec succès après la publication de l'application sur Alwaysdata, depuis le compte de développement.

### Gestion des droits

Deux rôles sont distingués :

| Rôle | Fonctionnalités |
|---|---|
| Participant | Gestion de son enquête, sélection des modèles et des tâches, invitation du partenaire et consultation des réponses anonymisées |
| Partenaire | Attribution des codes animaux, consultation des consignes et collecte des réponses |

### Mesures de sécurité

L'application utilise notamment :

- Des sessions PHP.
- Des jetons CSRF pour les opérations d'écriture.
- Des vérifications des droits d'accès côté serveur.
- Des invitations temporaires à usage unique.
- Le stockage des empreintes des codes d'invitation.
- Une séparation entre les rôles du participant et du partenaire.
- Un stockage privé des correspondances entre les modèles et les codes animaux.
- Une configuration privée située hors du dossier web public.
- Une communication avec le backend via HTTPS.

Les anciens fichiers de test et les anciennes routes d'administration ont été retirés du dossier web public et conservés dans un espace de sauvegarde privé.

Les mots de passe, les clés API, les fichiers de configuration privés et les données confidentielles d'anonymisation ne doivent pas être publiés sur GitHub.

Les méthodes d'authentification CAS, GitHub et Google ne sont pas encore implémentées.

## 10. Publication sur GitHub Pages et Alwaysdata

### Interface publique

Le point d'entrée public de l'application est accessible à l'adresse suivante :

https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html

### Backend PHP

L'application PHP est hébergée sur Alwaysdata.

Accès direct au tableau de bord :

https://maroua-artinq8.alwaysdata.net/api-v2/dashboard.php

Accès direct au formulaire de connexion :

https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php

### Architecture de publication

```mermaid
flowchart TD
    A[Utilisateur] --> B[GitHub Pages - response.html]
    B --> C[Application PHP - Alwaysdata]
    C --> D[API REST Omeka S]
    D --> E[Instance Omeka S commune]
    C --> F[SQLite - Données privées]
```

GitHub Pages héberge la page d'accès à l'application, tandis qu'Alwaysdata assure l'exécution du backend PHP.

Cette architecture permet de dépasser les limitations de l'hébergement statique de GitHub Pages et de réaliser des opérations distantes sur Omeka S.

Contrairement à la première version, l'application actuelle utilise directement les données de l'instance Omeka S commune.

Le fichier `responses.json` est conservé comme trace de la première version de démonstration. Il ne constitue plus la source principale des réponses.

### État de la publication

L'application est déployée sur Alwaysdata et accessible publiquement depuis GitHub Pages depuis le 30 novembre 2026.

La protection temporaire utilisée pendant le développement a été retirée.

Les vérifications suivantes ont été effectuées après la publication :

- Accessibilité de la page publique GitHub Pages.
- Redirection vers l'application hébergée sur Alwaysdata.
- Affichage du formulaire de connexion Omeka S.
- Authentification avec les clés API personnelles du compte de développement.
- Accès au tableau de bord.
- Conservation de l'enquête existante.
- Déconnexion.
- Vérification syntaxique des 14 fichiers PHP déployés.

L'accès à la page publique ne nécessite aucun mot de passe supplémentaire. Les fonctionnalités de gestion restent soumises à l'authentification Omeka S et aux permissions de l'utilisateur.

## 11. Exécution locale et utilisation en ligne

### Utilisation en ligne

Aucune installation locale n'est nécessaire pour accéder à l'application publiée.

1. Accéder à la page GitHub Pages de l'Exercice 08.
2. Cliquer sur « Accéder à l'application ».
3. Se connecter avec ses identifiants API personnels Omeka S.
4. Créer ou sélectionner une enquête.
5. Sélectionner les quatre modèles.
6. Sélectionner les quatre tâches.
7. Inviter un partenaire.
8. Attribuer les codes animaux depuis l'espace partenaire.
9. Collecter les réponses.
10. Consulter les résultats anonymisés et suivre la progression de l'enquête.

### Environnement de développement local

Le projet a initialement été développé et testé avec XAMPP et Omeka S.

Pour utiliser l'environnement local initial :

1. Démarrer Apache et MySQL/MariaDB dans XAMPP.
2. Vérifier que l'installation Omeka S fonctionne.
3. Configurer le vocabulaire et les modèles de ressources.
4. Configurer le backend PHP et les accès à l'API.
5. Ouvrir l'interface locale.

L'adresse utilisée lors du développement initial était :

`http://localhost/omeka-s/artificial-inquiries/response.html`

L'exécution locale de l'application actuelle nécessite également PHP, les extensions cURL et PDO SQLite, ainsi qu'une configuration privée adaptée à l'environnement utilisé.

## 12. Formulaire de l'exercice

Une copie d'écran du formulaire papier correspondant à l'Exercice 08 — Gathering Evidence est disponible ci-dessous.

![Formulaire de l'Exercice 8](exercice8-formulaire.png)

## 13. Fichiers principaux du projet

### Fichiers du dépôt GitHub

| Fichier | Description |
|---|---|
| `README.md` | Présentation et documentation du projet |
| `response.html` | Page publique d'accès à l'application |
| `responses.json` | Export des réponses de la première version de démonstration |
| `artificial_inquiries.ttl` | Ontologie RDF initiale |
| `diagram_class.md` | Diagramme de classes |
| `exercice8-formulaire.png` | Capture du formulaire papier |
| `omk.sql` | Export SQL de l'environnement initial |
| `resource-template/` | Ressources de modélisation Omeka S |

### Fichiers du backend PHP hébergé sur Alwaysdata

| Fichier | Description |
|---|---|
| `login-omeka.php` | Authentification Omeka S |
| `dashboard.php` | Tableau de bord principal |
| `logout.php` | Déconnexion |
| `omeka.php` | Communication avec l'API Omeka S |
| `enquetes.php` | Gestion des participants et des enquêtes |
| `modeles.php` | Consultation et création des modèles |
| `selection-modeles.php` | Sélection des quatre modèles |
| `partenaire.php` | Gestion de l'espace partenaire |
| `anonymisation.php` | Invitations et correspondances confidentielles |
| `codes-anonymes.php` | Gestion des ressources CodeAnonyme |
| `taches.php` | Gestion des tâches et des consignes |
| `collecte.php` | Collecte et gestion des réponses |
| `passations.php` | Enregistrement et synchronisation des passations |
| `suivi-exercices.php` | Suivi des exercices de l'enquête commune |

Les fichiers de configuration privés et la base SQLite contenant les correspondances confidentielles sont exclus de la publication publique.

## 14. État d'avancement, limites et perspectives

### Fonctionnalités réalisées

- Modélisation RDF initiale.
- Création des modèles de ressources Omeka S.
- Intégration à l'instance Omeka S commune.
- Déploiement du backend PHP sur Alwaysdata.
- Publication de la page d'accès sur GitHub Pages.
- Ouverture publique de l'application.
- Authentification avec les clés API personnelles Omeka S.
- Identification et gestion des participants.
- Création et sélection des enquêtes.
- Consultation et sélection des quatre modèles.
- Création et sélection des quatre tâches.
- Gestion des consignes et des documents.
- Génération des invitations partenaires.
- Développement du mécanisme d'anonymisation.
- Développement des opérations CRUD pour la collecte.
- Suivi de la progression sur 16 réponses.
- Gestion des passations.
- Relations RDF avec les exercices associés.
- Suivi des exercices de l'enquête commune.
- Transmission de l'enquête et de la langue dans les URL.
- Interface bilingue français et anglais.
- Adaptation responsive des interfaces.
- Retrait des anciennes routes de test du dossier web public.

### Vérifications effectuées

- Installation et configuration locale d'Omeka S.
- Importation du vocabulaire RDF.
- Création et consultation des ressources.
- Tests CRUD dans l'environnement initial.
- Connexion à l'instance Omeka S commune.
- Tests CRUD depuis le compte de développement lors de la précédente phase.
- Création et sélection d'une enquête.
- Enregistrement et conservation des quatre modèles sélectionnés.
- Création et enregistrement des quatre tâches de test.
- Génération d'une invitation partenaire.
- Affichage des exercices de la base commune.
- Enregistrement des relations RDF entre les exercices.
- Vérification syntaxique des 14 fichiers PHP.
- Déploiement et vérification visuelle des principales interfaces.
- Accessibilité publique de l'application.
- Redirection depuis GitHub Pages vers Alwaysdata.
- Affichage du formulaire d'authentification après déconnexion.
- Authentification Omeka S après la publication.
- Accès au tableau de bord et conservation de l'enquête existante.

### Prise en compte des retours

Les retours formulés sur le dépôt GitHub ont permis d'identifier plusieurs axes d'amélioration, notamment :

- L'accessibilité de l'authentification.
- L'utilisation des comptes personnels Omeka S.
- L'accès aux opérations CRUD.
- L'intégration à l'instance commune.
- La gestion des droits des utilisateurs.

L'application a évolué afin de répondre à ces problématiques et d'intégrer les nouvelles fonctionnalités relatives à l'enquête commune.

La publication permet désormais aux étudiants et aux enseignants d'accéder à l'application et de tester les fonctionnalités selon les permissions de leur compte.

### Limites actuelles et perspectives

- Valider le scénario complet avec deux comptes Omeka S distincts.
- Vérifier l'attribution des codes animaux et la confidentialité des correspondances en situation réelle.
- Valider le CRUD complet pendant une collecte en binôme.
- Collecter les 16 réponses originales dans une enquête complète.
- Vérifier la synchronisation finale des passations après une collecte complète.
- Intégrer la relation `artinq:produitePar` sans compromettre l'anonymat.
- Vérifier les échanges effectifs avec les applications des autres exercices.
- Confirmer le référencement de l'Exercice 07a.
- Harmoniser les identités des participants entre les différentes méthodes d'authentification.
- Étendre les méthodes d'authentification à CAS, GitHub et Google.

L'objectif est de proposer une application numérique fidèle au déroulement de l'Exercice 08, tout en assurant son intégration dans l'enquête commune Artificial Inquiries.

## 15. Références

- Artificial Inquiries — Vademecum, Exercice 08 — Gathering Evidence, page 54.
- Université Paris 8 — Master Technologies de l'Hypermédia.
- Documentation Omeka S : https://omeka.org/s/docs/
- API REST Omeka S : https://omeka.org/s/docs/developer/api/
- Instance Omeka S commune : https://humanum-p8.fr/omk_artificialinquiries/
- Documentation PHP : https://www.php.net/docs.php
- Documentation SQLite : https://www.sqlite.org/docs.html
- Alwaysdata : https://www.alwaysdata.com/
- Dépôt GitHub : https://github.com/MarouaBenjelloun/ArtificialInquiries_8
- Application publique : https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html
