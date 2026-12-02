# Guide d’installation

## Docker

Il faut Docker Engine ou Docker Desktop, Docker Compose v2 et un port local 8080 disponible.

1. Ouvrir un terminal dans le dossier du projet.
2. Lancer `docker compose up --build -d`.
3. Attendre que la migration et la démonstration se chargent. Suivre la sortie avec `docker compose logs -f app`.
4. Ouvrir [http://localhost:8080](http://localhost:8080). Le README indique les [comptes de démonstration](README.md#comptes-de-démonstration) et la commande pour lire leur mot de passe.
5. Arrêter les conteneurs avec `docker compose down`. Les données restent dans le volume Docker.

Le serveur web écoute sur la boucle locale. Compose génère le secret Symfony et les mots de passe au premier démarrage. Ils restent dans les volumes Docker lors des redémarrages. Garde ces volumes avec celui de MySQL. Si tes données viennent d’une version précédente qui utilisait un mot de passe fixe, conserve une sauvegarde et importe-la dans une nouvelle instance configurée avec ses propres identifiants.

## PHP et MySQL natifs

Installe PHP 8.4 ou plus, Composer 2 et MySQL 8. PHP doit charger `pdo_mysql`, `ctype`, `iconv` et les extensions XML utilisées par PHPUnit. ZIP ou un outil équivalent facilite l’installation avec Composer.

1. Lancer `composer install`.
2. Créer une base MySQL vide `mediatheque` et un compte avec les droits sur cette base. Copier `.env.example` vers `.env.local` et renseigner `DATABASE_URL` au format `mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/mediatheque?charset=utf8mb4`. Adapter le port à l’instance locale et encoder les caractères réservés de l’URL dans les identifiants.
3. Générer une valeur pour `APP_SECRET` avec `php -r "echo bin2hex(random_bytes(32));"`. Renseigner `DEMO_PASSWORD` avec au moins 12 caractères pour charger les comptes fictifs.
4. Exécuter les commandes suivantes.

```sh
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:demo:charger --no-interaction
php bin/console assets:install public
php -S 127.0.0.1:8000 -t public
```

Ouvrir [http://127.0.0.1:8000](http://127.0.0.1:8000). Le serveur PHP intégré est prévu pour le développement.

## Tests automatisés

Créer une base séparée `mediatheque_test` et donner au compte de test les droits sur cette base. L’environnement Symfony `test` ajoute automatiquement le suffixe `_test`. Dans `.env.test.local`, utiliser une URL avec le nom de base sans ce suffixe. Garder ce fichier local et hors de Git.

```sh
php bin/console --env=test doctrine:migrations:migrate --no-interaction
php vendor/bin/phpunit
```

Les tests Open Library peuvent être lancés seuls avec `php vendor/bin/phpunit tests/OpenLibraryTest.php`.

## Dépannage

| Message ou symptôme | Vérification |
|---|---|
| `could not find driver` | Activer `pdo_mysql` dans le fichier indiqué par `php --ini`, puis vérifier avec `php --ri pdo_mysql`. |
| Connexion MySQL refusée | Vérifier le port et le service MySQL. Avec Docker, utiliser `docker compose ps` et `docker compose logs database`. |
| Port 8080 déjà utilisé | Changer le port publié dans `compose.yaml` et relancer Compose. |
| Administration sans styles | Exécuter `php bin/console assets:install public` et actualiser la page. |
| Démonstration non chargée | Sous Docker, lire `docker compose logs app`. En installation native, renseigner `DEMO_PASSWORD`. Les données de démonstration se chargent sur une base vide. |
| Open Library indisponible | Réessayer l’import plus tard. Les fiches locales restent accessibles. |
