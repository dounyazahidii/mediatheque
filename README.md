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

Docker génère le mot de passe de ces comptes au premier lancement. Pour l’afficher dans ton terminal, lance `docker compose exec -T app cat var/.demo-password`. Pour un lancement PHP natif, utilise le mot de passe choisi dans `DEMO_PASSWORD`.

## Fonctionnalités

| Niveau | Périmètre |
|---|---|
| 1 · Modéliser | Œuvres, éditions, exemplaires par site, contributions, adhérents et formules. Migration MySQL, données de démonstration et administration. |
| 2 · Règles métier | Limites et durées de prêt par formule, file de réservation, prolongations conditionnelles, pénalités, pertes, dégradations et transferts. |
| 3 · Produit | Recherche par titre, contributeur ou ISBN, disponibilité par site, trois rôles, espace adhérent et statistiques. |
| 4 · Intégration | Import Open Library par ISBN ou par lot de 25, avec un résultat par ISBN. |
| 5 · Livraison | Docker Compose lance PHP, Apache et MySQL. La migration et les données de démonstration se chargent au démarrage. |

### Parcours de démonstration

1. Se connecter en tant qu’adhérent. Dans le catalogue, chercher **Au fil du Souss**. Sur une démonstration neuve, l’exemplaire `MED-0001-A` est disponible à Talborjt.
2. Réserver l’édition pour un retrait à la **Médiathèque du Centre**. Dans **Mon espace**, la réservation apparaît **En transfert**.
3. Se connecter en tant que bibliothécaire. Dans **Comptoir → Transferts en cours**, confirmer la réception de `MED-0001-A`. La réservation apparaît **Prête au retrait** dans l’espace adhérent.
4. Au comptoir, chercher `MED-0001-A`, enregistrer le prêt au nom de **Nadia Amrani**, puis le clôturer pour tester le retour.
5. Avec le compte administrateur, consulter les formules d’abonnement et les inscriptions à valider. Pour essayer Open Library, saisir l’ISBN `9780140328721` dans **Importer des ISBN**.

### Inscriptions

Le catalogue et la page Connexion donnent accès au formulaire **Inscription** pour les adhérents et les bibliothécaires. Un adhérent reçoit la formule Découverte dans la base de démonstration. Un administrateur valide les demandes de bibliothécaire depuis **Inscriptions à valider** et crée les comptes administrateurs depuis **Comptes et rôles**.

## Tests et documentation

Les tests de circulation utilisent une base MySQL séparée. L’intégration ISBN est testée avec des réponses HTTP simulées. Les commandes sont dans [le guide d’installation](INSTALL.md#tests-automatisés).

- [Modèle de données et diagramme](docs/MODELE.md)
- [Journal des décisions](docs/DECISIONS.md)
- [Configuration locale type](.env.example)

## Périmètre de cette version

Les pénalités sont calculées et affichées en MAD. Leur encaissement et les notifications restent à ajouter. Les expirations sont actualisées lors des opérations de circulation, à la consultation de l’espace adhérent et via l’action du comptoir. Les statistiques portent sur l’ensemble de l’historique.
