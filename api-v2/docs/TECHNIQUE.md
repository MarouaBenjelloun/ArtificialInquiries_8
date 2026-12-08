# Documentation technique — Gathering Evidence

Master 2 THYP — Université Paris 8
Dernière mise à jour : 8 décembre 2026

## 1. Objectif

L'exercice 8 permet de collecter les réponses
de quatre modèles à quatre tâches en préservant
l'anonymat des modèles pendant l'évaluation.

## 2. Architecture

GitHub Pages héberge le point d'entrée response.html.

Alwaysdata héberge le backend PHP et les interfaces.

Le backend communique avec l'API REST Omeka S.

SQLite conserve les données privées nécessaires
aux sélections, partenariats, associations anonymes
et contrôles de propriété.

## 3. Technologies

- HTML5, CSS3 et JavaScript.
- PHP 8.4.28 dans l'environnement CLI vérifié.
- API REST Omeka S.
- SQLite et PDO.
- OAuth 2.0 pour GitHub et Google.
- CAS Paris 8.
- HTTPS.
- GitHub Pages et Alwaysdata.

## 4. Organisation du backend

| Fichier | Responsabilité |
|---|---|
| login-omeka.php | Interface de connexion |
| github-login.php | Initialisation OAuth GitHub |
| github-callback.php | Retour OAuth GitHub |
| google-login.php | Initialisation OAuth Google |
| google-callback.php | Retour OAuth Google |
| cas-login.php | Authentification CAS |
| direct-auth.php | Initialisation des sessions externes |
| logout.php | Déconnexion |
| dashboard.php | Tableau de bord |
| enquetes.php | Participants et enquêtes |
| suivi-exercices.php | Navigation et progression |
| omeka.php | Communication API |
| ownership.php | Contrôle de propriété |
| modeles.php | Gestion des LLM |
| selection-modeles.php | Sélection des modèles |
| taches.php | Gestion des tâches |
| partenaire.php | Espace partenaire |
| anonymisation.php | Invitations et correspondances |
| codes-anonymes.php | Ressources anonymes |
| collecte.php | CRUD des réponses |
| passations.php | Synchronisation de la passation |
| enhancements.js | Améliorations ergonomiques |
| design.css | Styles généraux |
| login-premium.css | Styles de connexion |

## 5. Authentification

L'application propose Omeka S, GitHub, Google et CAS.

Pour les connexions externes, l'identité est
vérifiée avant la recherche du participant.

La recherche repose sur le compte et son service
d'authentification.

Les enquêtes sont recherchées à partir de leur
relation avec le participant.

Les identités de fournisseurs différents ne sont
pas automatiquement fusionnées.

Les opérations API des connexions directes utilisent
une configuration serveur privée.

## 6. Modélisation RDF

L'application utilise le vocabulaire partagé
de l'instance Omeka S commune.

Ressources principales :

- Participant
- Enquete
- Exercice
- LLM
- Tache
- Document
- CodeAnonyme
- ReponseLLM
- Passation

Relations principales :

| Propriété | Utilisation |
|---|---|
| foaf:account | Identifiant du compte |
| foaf:accountServiceHomepage | Service de connexion |
| artinq:hasParticipant | Participant de l'enquête |
| dcterms:isPartOf | Appartenance à l'enquête |
| artinq:porteSur | Relation avec l'exercice |
| artinq:aPourTache | Tâche associée |
| artinq:codeAnonyme | Code animal |
| artinq:aPourReponse | Réponses de la passation |
| artinq:realiseePar | Participant de la passation |
| artinq:statut | État de réalisation |
| dcterms:relation | Relations entre exercices |

La référence Omeka S de l'exercice 8 est l'item 24.
Les réponses utilisent la classe 147 et le
modèle de ressource 69.

## 7. Gestion des ressources

Les modèles et tâches sont recherchés dans
le catalogue commun Omeka S.

L'autocomplétion favorise la réutilisation des
ressources existantes.

La création est proposée pour les ressources
manquantes.

Les opérations de modification et suppression
sont soumises aux contrôles de propriété et
aux contraintes d'utilisation des ressources.

## 8. Anonymisation

Les invitations temporaires sont enregistrées
sous forme d'empreinte.

Les associations entre modèles et animaux
sont conservées dans une base SQLite privée.

Les réponses publiques sont associées à la tâche,
à l'enquête, à l'exercice et au code animal.

La relation artinq:produitePar reste à finaliser
sans compromettre la confidentialité des modèles.

## 9. Sécurité

Les mécanismes implémentés comprennent :

- Sessions PHP.
- Vérification des identités externes.
- Jetons CSRF.
- Contrôles d'accès selon le rôle.
- Contrôles de propriété côté serveur.
- Invitations temporaires.
- Stockage des secrets hors du dossier public.
- Stockage privé des associations anonymes.

La base resource-owners.sqlite conserve les
associations entre ressources et acteurs.

Les droits du compte API serveur doivent être
limités et validés avec l'administration.

Les contrôles entre deux utilisateurs distincts
restent à vérifier en conditions réelles.

## 10. Ergonomie

Le fichier enhancements.js apporte notamment :

- Autocomplétion et réutilisation.
- Dictée vocale.
- Modals de traitement.
- Liens documentaires.

L'application propose une interface française
et anglaise.

## 11. Interopérabilité

Les liens entre exercices transmettent les
paramètres enquete et lang.

La récupération des enquêtes communes a été
testée avec GitHub, Google et CAS.

Les exercices sont présentés dans leur ordre naturel.

Le mécanisme de passation associe la réalisation
à l'enquête et à l'exercice 8.

La synchronisation finale après 16 réponses
reste à valider avec les exercices liés.

## 12. État des tests

Testés :

- Connexions Omeka S, GitHub, Google et CAS.
- Récupération des participants.
- Sélection des enquêtes.
- Sélection de quatre modèles et quatre tâches.
- CRUD de ressources de test.
- Autocomplétion.
- Dictée vocale.
- Interface bilingue.
- Modal de traitement.
- Génération d'une invitation.

Restent à valider :

- Acceptation de l'invitation par un autre compte.
- Anonymisation complète avec deux participants.
- CRUD des 16 réponses.
- Protection des ressources entre comptes.
- Synchronisation finale de la passation.
- Relation produitePar.
- Validation complète des exercices liés.

## 13. Références

https://omeka.org/s/docs/developer/api/

https://humanum-p8.fr/omk_artificialinquiries/

https://github.com/MarouaBenjelloun/ArtificialInquiries_8
