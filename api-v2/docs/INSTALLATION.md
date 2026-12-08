# Guide d'installation — Gathering Evidence

Master 2 THYP — Université Paris 8
Dernière mise à jour : 8 décembre 2026

## 1. Prérequis

- Serveur compatible PHP.
- PHP 8.4.28 : version CLI vérifiée.
- Extensions curl, PDO, pdo_sqlite, sqlite3,
  session, json, openssl et SimpleXML.
- Hébergement HTTPS.
- Accès autorisé à l'API Omeka S commune.
- Configuration des fournisseurs OAuth et CAS.

## 2. Récupérer le projet

git clone https://github.com/MarouaBenjelloun/ArtificialInquiries_8.git

Le dossier api-v2 contient le backend PHP.

Le fichier response.html constitue le point
d'entrée statique destiné à GitHub Pages.

## 3. Instance Omeka S

Instance commune :

https://humanum-p8.fr/omk_artificialinquiries/

API REST :

https://humanum-p8.fr/omk_artificialinquiries/api/

L'application utilise les classes, propriétés
et modèles de ressources de cette instance.

Ne pas réimporter automatiquement l'ontologie
historique dans la base commune.

## 4. Configuration privée

Sur Alwaysdata, les configurations et bases
privées sont séparées du dossier web public.

Organisation actuelle :

    ~/www/api-v2/
        Fichiers PHP, CSS et JavaScript
        docs/

    ~/private/
        omeka-config.php
        artinq8/
            github-config.php
            google-config.php
            anonymisation.sqlite
            resource-owners.sqlite

Les configurations privées doivent être créées
par l'administrateur du déploiement selon les
paramètres attendus par le code source.

Le fichier omeka-config.php doit contenir les
paramètres API autorisés pour le serveur.

Les fichiers github-config.php et google-config.php
doivent contenir les paramètres OAuth correspondants.

Ne jamais publier les clés API, secrets OAuth,
invitations ou bases SQLite privées sur GitHub.

Appliquer des permissions restrictives aux fichiers
de configuration.

## 5. Authentification externe

Configurer les applications OAuth GitHub et Google
avec les URL de retour correspondant au déploiement.

URL de retour GitHub :

https://maroua-artinq8.alwaysdata.net/api-v2/github-callback.php

URL de retour Google :

https://maroua-artinq8.alwaysdata.net/api-v2/google-callback.php

URL de service CAS :

https://maroua-artinq8.alwaysdata.net/api-v2/cas-login.php

Pour un autre hébergement, adapter les URL et
les paramètres des fournisseurs.

L'accès CAS dépend du service universitaire.

## 6. Déploiement Alwaysdata

Déposer les fichiers sources du backend dans :

    ~/www/api-v2/

Configurer le site Alwaysdata pour exécuter PHP
et servir les fichiers en HTTPS.

Conserver les configurations privées en dehors
du dossier accessible publiquement.

Vérifier que PHP dispose des extensions nécessaires
et des permissions d'accès au stockage SQLite.

## 7. Vérification PHP

Exécuter :

    php -v
    php -m

Puis vérifier la syntaxe des fichiers :

    for f in *.php; do php -l "$f"; done

## 8. Publication GitHub Pages

Publier response.html sur GitHub Pages.

Vérifier que le point d'entrée dirige vers
l'adresse correcte du backend Alwaysdata.

GitHub Pages ne peut pas exécuter PHP.

Application :

https://marouabenjelloun.github.io/ArtificialInquiries_8/response.html

Backend :

https://maroua-artinq8.alwaysdata.net/api-v2/login-omeka.php

## 9. Tests après installation

- Vérifier l'accès HTTPS.
- Tester les quatre méthodes de connexion.
- Vérifier la récupération du participant.
- Vérifier la sélection d'une enquête.
- Tester les modèles et les tâches.
- Vérifier les contrôles de propriété.
- Tester les invitations et les codes anonymes.
- Tester la collecte et la passation.
- Vérifier les liens documentaires.

## 10. Maintenance

Sauvegarder le code et les bases privées avant
chaque mise à jour.

Ne jamais remplacer une base SQLite existante
sans sauvegarde préalable.

Synchroniser les fichiers sources publics entre
Alwaysdata et GitHub.

Les données historiques du prototype local ne
doivent pas être importées comme résultats réels.

## 11. Limites

Ce guide décrit le déploiement actuel.

Une nouvelle installation indépendante nécessite
des identifiants API autorisés, les configurations
OAuth et l'accès au service CAS.

La reproductibilité complète sur un autre serveur
reste à vérifier.

## 12. Assistance

https://github.com/MarouaBenjelloun/ArtificialInquiries_8/issues
