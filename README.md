# API EcoGarden & co

API REST en JSON pour EcoGarden & co. Elle fournit :

- des conseils de jardinage selon le mois de l'année ;
- la météo d'une ville, à partir de l'API [OpenWeatherMap](https://openweathermap.org/).

Les utilisateurs créent leur compte eux-mêmes. Des administrateurs gèrent les conseils et les comptes.

## État du projet

| Fonctionnalité                         | Routes                                                      | État       |
| -------------------------------------- | ----------------------------------------------------------- | ---------- |
| Création de compte                     | `POST /user`                                                | Disponible |
| Authentification (token JWT)           | `POST /auth`                                                | Disponible |
| Conseils du mois                       | `GET /advice`, `GET /advice/{month}`                        | Disponible |
| Météo                                  | `GET /weather`, `GET /weather/{city}`                       | Disponible |
| Gestion des conseils (administrateurs) | `POST /advice`, `PATCH /advice/{id}`, `DELETE /advice/{id}` | Disponible |
| Gestion des comptes (administrateurs)  | `GET /user`, `PATCH /user/{id}`, `DELETE /user/{id}`        | Disponible |

## Technologies

| Élément    | Version |
| ---------- | ------- |
| PHP        | 8.5     |
| Symfony    | 8.2     |
| PostgreSQL | 16      |
| FrankenPHP | 1       |

Le projet part du modèle [dunglas/symfony-docker](https://github.com/dunglas/symfony-docker/). L'application tourne dans Docker : PHP et Composer ne sont pas nécessaires sur la machine hôte.

Principaux paquets :

- Doctrine ORM et Doctrine Migrations, pour la base de données ;
- LexikJWTAuthenticationBundle, pour les tokens JWT ;
- NelmioApiDocBundle, pour la documentation OpenAPI ;
- Symfony HttpClient, pour appeler l'API OpenWeatherMap ;
- Symfony RateLimiter, pour limiter le nombre de requêtes sur `/auth`, `/user` et `/weather`.

## Prérequis

- [Docker Compose](https://docs.docker.com/compose/install/) 2.10 ou plus récent ;
- les ports 80 et 443 libres sur la machine hôte ;
- une clé API [OpenWeatherMap](https://home.openweathermap.org/api_keys), obtenue en créant un compte gratuit.

## Installation

1. Cloner le dépôt :

   ```console
   git clone git@github.com:loicpiller/oc-p12-ecogarden-api-new.git
   cd oc-p12-ecogarden-api-new
   ```

2. Construire les images et démarrer les conteneurs :

   ```console
   docker compose build --pull --no-cache
   docker compose up --wait
   ```

3. Créer le fichier `.env.local`, qui n'est pas commité, avec une passphrase pour la clé privée JWT et la clé API OpenWeatherMap :

   ```dotenv
   JWT_PASSPHRASE=une-passphrase-a-choisir
   OPENWEATHERMAP_API_KEY=votre-cle-api
   ```

   Les workers FrankenPHP lisent `.env.local` à leur démarrage. Après une modification de ce fichier, redémarrer le conteneur `php` :

   ```console
   docker compose restart php
   ```

4. Créer les clés JWT. La commande chiffre la clé privée avec la valeur de `JWT_PASSPHRASE` :

   ```console
   docker compose exec php bin/console lexik:jwt:generate-keypair
   ```

5. Créer le schéma de la base de données :

   ```console
   docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
   ```

6. Charger les données de démonstration (facultatif) :

   ```console
   docker compose exec php bin/console doctrine:fixtures:load --no-interaction
   ```

L'API répond sur <https://localhost>. Le certificat HTTPS est généré automatiquement : pour que le navigateur l'accepte, voir [docs/tls.md](docs/tls.md).

Arrêter les conteneurs :

```console
docker compose down --remove-orphans
```

## Données de démonstration

Les fixtures créent des villes, des conseils pour chaque mois et les comptes suivants. Tous les comptes ont le mot de passe `password`.

| Login                                                         | Rôle         |
| ------------------------------------------------------------- | ------------ |
| `admin`                                                       | `ROLE_ADMIN` |
| `user`, `camille`, `nathan`, `ines`, `hugo`, `chloe`, `louis` | `ROLE_USER`  |

## Utilisation

### Documentation de l'API

L'interface Swagger UI liste les routes, leurs paramètres et leurs réponses :

- interface : <https://localhost/doc> ;
- description OpenAPI au format JSON : <https://localhost/doc.json>.

### Exemple

Obtenir un token :

```console
curl -k https://localhost/auth \
  -H 'Content-Type: application/json' \
  -d '{"login": "user", "password": "password"}'
```

Réponse :

```json
{ "token": "<token JWT>" }
```

Envoyer le token dans l'en-tête `Authorization` des autres requêtes :

```console
curl -k https://localhost/advice/3 \
  -H 'Authorization: Bearer <token>'
```

Le token est valable une heure.

### Gestion des conseils

Les routes `POST /advice`, `PATCH /advice/{id}` et `DELETE /advice/{id}` demandent le rôle `ROLE_ADMIN`. Avec un autre rôle, l'API renvoie 403.

Un conseil a un texte (`content`, 1000 caractères au plus) et une liste de mois (`months`, des nombres de 1 à 12, sans doublon) :

```console
curl -k https://localhost/advice \
  -H 'Authorization: Bearer <token>' \
  -H 'Content-Type: application/json' \
  -d '{"content": "Paillez le pied des tomates.", "months": [6, 7]}'
```

`PATCH /advice/{id}` modifie seulement les champs envoyés. Par exemple, `{"months": [5, 6]}` change les mois et garde le texte. Un champ à `null` est traité comme un champ absent.

Le cahier des charges prévoit `PUT /conseil/{id}` pour cette modification partielle. L'API utilise `PATCH`, la méthode HTTP prévue pour une modification partielle ([RFC 5789](https://www.rfc-editor.org/rfc/rfc5789)). Une requête `PUT` renvoie 405.

`DELETE /advice/{id}` renvoie 204, sans corps.

### Gestion des comptes

Les routes `GET /user`, `PATCH /user/{id}` et `DELETE /user/{id}` demandent le rôle `ROLE_ADMIN`.

- `GET /user?page=1&limit=20` liste les comptes, par page.
- `PATCH /user/{id}` modifie seulement les champs envoyés : `login`, `password`, `city`, `role`. Comme pour les conseils, l'API utilise `PATCH` au lieu du `PUT` du cahier des charges.
- Un administrateur ne peut ni supprimer son propre compte, ni changer son propre rôle (409). L'API garde ainsi au moins un administrateur.

### Erreurs

Les erreurs sont au format « problem details » ([RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)), avec le type de contenu `application/problem+json` :

```json
{
  "type": "https://tools.ietf.org/html/rfc2616#section-10",
  "title": "An error occurred",
  "status": 401,
  "detail": "JWT Token not found"
}
```

Codes HTTP renvoyés par l'API :

| Code | Signification                                                         |
| ---- | --------------------------------------------------------------------- |
| 200  | Réussite                                                              |
| 201  | Ressource créée                                                       |
| 204  | Réussite, sans contenu (suppression)                                  |
| 400  | Corps de la requête illisible, ou paramètre de l'URL invalide         |
| 401  | Token absent, invalide ou expiré, ou login et mot de passe faux       |
| 403  | Accès refusé                                                          |
| 404  | Ressource ou route non trouvée                                        |
| 409  | Conflit : login déjà utilisé, ou action sur son propre compte         |
| 415  | Le corps de la requête n'est pas au format JSON                       |
| 422  | Le corps est du JSON valide, mais un champ manque ou n'est pas valide |
| 429  | Trop de requêtes : l'en-tête `Retry-After` donne le délai d'attente   |
| 500  | Erreur serveur                                                        |
| 502  | OpenWeatherMap est indisponible ou a renvoyé une erreur               |

Swagger UI donne les codes possibles de chaque route.

## Qualité du code

Commandes à lancer dans le conteneur `php` :

| Action            | Commande                                                                 |
| ----------------- | ------------------------------------------------------------------------ |
| Vérifier le style | `docker compose exec php vendor/bin/phpcs`                               |
| Corriger le style | `docker compose exec php vendor/bin/phpcbf`                              |
| Analyser le code  | `docker compose exec php vendor/bin/phpstan analyse --memory-limit=512M` |

PHP_CodeSniffer suit le standard Symfony. PHPStan tourne au niveau 10. Il a besoin de plus de 128 Mo, la limite de mémoire PHP de l'image : sans l'option `--memory-limit`, il peut s'arrêter avec l'erreur « PHPStan process crashed because it reached configured PHP memory limit ».

La CI GitHub Actions (`.github/workflows/ci.yaml`) lance PHPStan et Super-Linter sur chaque pull request.

## Contribuer

Le projet suit [git flow](https://github.com/petervanderdoes/gitflow-avh) :

- `main` contient les versions livrées ;
- `develop` intègre les fonctionnalités terminées ;
- chaque fonctionnalité a sa branche `feature/<nom>`, créée depuis `develop`.

Les messages de commit sont en anglais, au format [Conventional Commits](https://www.conventionalcommits.org/), avec un scope obligatoire. Exemple : `feat(advice): list the advice of a month on get /advice`.

Les règles de code et de configuration Symfony sont dans [AGENTS.md](AGENTS.md).

## Attribution

Les données météo viennent d'[OpenWeatherMap](https://openweathermap.org/), sous licence [ODbL](https://opendatacommons.org/licenses/odbl/).
