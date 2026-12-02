# Réseau des médiathèques

**PFE Challenge EMC · Sujet 4.** Application de gestion d’un réseau de deux médiathèques. Le catalogue public est accessible sans compte. Le comptoir enregistre les prêts, les retours et les transferts. L’administration gère le catalogue et les abonnements.

## Démarrage rapide

Installe Docker et Docker Compose, puis lance cette commande dans le dossier du projet.

```sh
docker compose up --build -d
```

Ouvrir [le catalogue local](http://localhost:8080). Au premier lancement, l’application applique la migration et charge 240 œuvres fictives, 300 exemplaires, deux médiathèques, des adhérents et des prêts. Voir [INSTALL.md](INSTALL.md) pour le démarrage sans Docker.

### Comptes de démonstration

| Rôle | E-mail |
|---|---|
| Adhérent | lecteur@mediatheque.test |
| Bibliothécaire | biblio@mediatheque.test |
| Administrateur | admin@mediatheque.test |

Mot de passe de la démonstration Docker locale : `Mediatheque-Demo-2026!`. Pour un lancement PHP natif, utiliser la valeur de `DEMO_PASSWORD` choisie lors du chargement des données.

## Fonctionnalités

| Niveau | Périmètre |
|---|---|
| 1 · Modéliser | Œuvres, éditions, exemplaires par site, contributions, adhérents et formules. Migration MySQL, données de démonstration et administration. |
| 2 · Règles métier | Limites et durées de prêt par formule, file de réservation, prolongations conditionnelles, pénalités, pertes, dégradations et transferts. |
| 3 · Produit | Recherche par titre, contributeur ou ISBN, disponibilité par site, trois rôles, espace adhérent et statistiques. |
| 4 · Intégration | Import Open Library par ISBN ou par lot de 25, avec un résultat par ISBN. |
| 5 · Livraison | Docker Compose lance PHP, Apache et MySQL. La migration et les données de démonstration se chargent au démarrage. |

### Parcours de démonstration

1. Dans le catalogue, filtrer sur Livre, BD ou DVD et consulter la disponibilité d’une édition par site.
2. Se connecter en tant qu’adhérent, réserver une édition et choisir le site de retrait. Consulter la demande dans **Mon espace**.
3. Se connecter en tant que bibliothécaire et ouvrir **Comptoir**. Enregistrer ou clôturer un prêt. Pour une réservation nécessitant un transfert, confirmer la réception.
4. Utiliser le compte administrateur pour gérer les comptes et les formules. Les statistiques donnent le classement des œuvres et les prêts par exemplaire.
5. Tester l’import avec l’ISBN `9780140328721`. La réponse dépend des notices et de l’accès à Open Library.

### Inscriptions

Le catalogue et la page Connexion donnent accès au formulaire **Inscription**. Un adhérent reçoit la formule Découverte dans la base de démonstration. Une demande de bibliothécaire ou d’administrateur s’affiche dans **Inscriptions à valider** dans l’administration. Le rôle devient disponible après validation et la demande reste consultable avec le compte créé.

## Tests et documentation

Les tests de circulation utilisent une base MySQL séparée. L’intégration ISBN est testée avec des réponses HTTP simulées. Les commandes sont dans [le guide d’installation](INSTALL.md#tests-automatisés).

- [Modèle de données et diagramme](docs/MODELE.md)
- [Journal des décisions](docs/DECISIONS.md)
- [Configuration locale type](.env.example)

## Périmètre de cette version

Les pénalités sont calculées et affichées en MAD. Leur encaissement et les notifications restent à ajouter. Les expirations sont actualisées lors des opérations de circulation, à la consultation de l’espace adhérent et via l’action du comptoir. Les statistiques portent sur l’ensemble de l’historique.
