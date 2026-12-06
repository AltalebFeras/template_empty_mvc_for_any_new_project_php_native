# Template MVC vide (PHP natif)

Un template MVC petit, sécurisé et peu de dépendances, pour des applications PHP simples.
Pour les projets complexes, utilisez Symfony.

## Fonctionnalités

- Routage par attributs `#[Route]` sur les méthodes des contrôleurs (découverte par Reflection)
- Singleton PDO en mode d'erreur strict, et un `AbstractRepository` simple
- Migrations (`up` / `down` / `status`) suivies dans la table `_migrations`
- Connexion par session, hachage Argon2id avec rehash transparent
- Jetons CSRF, en-têtes de sécurité (CSP, HSTS, frame, referrer), limitation de débit (en base de données)
- Vérification de rôle (`currentRole()` / `hasAnyRole()`) et Cloudflare Turnstile optionnel
- Helper de chiffrement AES-256-GCM
- Journalisation structurée (Monolog), e-mails SMTP (PHPMailer), validation des entrées

## Prérequis

| Prérequis | Version |
|-----------|---------|
| PHP | >= 8.4 |
| Composer | >= 2.0 |
| MySQL / MariaDB | 8.0+ / 10.6+ |

Extensions requises : `pdo_mysql`, `openssl`, `mbstring`, `curl`, `json`, `session`, `fileinfo`.

## Installation

```bash
composer install
cp .env.example .env        # puis renseignez DB_*, APP_KEY et les paramètres mail
php bin/migrate.php up
php bin/create_admin.php    # optionnel : créer un utilisateur admin
```

Pointez la racine de votre serveur web vers `public/`.

## Commandes

```bash
composer test               # PHPUnit
composer stan               # PHPStan
php bin/migrate.php up      # appliquer les migrations
php bin/migrate.php down    # annuler la dernière migration
php bin/migrate.php status  # état des migrations
```

## Parcours d'une requête

1. `public/index.php` charge `src/init.php` (configuration, gestion des erreurs, session, en-têtes de sécurité).
2. `src/Services/router.php` trouve la méthode `#[Route]` correspondante.
3. Le CSRF est vérifié sur les méthodes non sûres.
4. Si `authRequired: true`, l'utilisateur doit être connecté.
5. Si `roles: [...]` est défini, le rôle courant doit figurer dans la liste.
6. La méthode du contrôleur s'exécute et renvoie une vue ou du JSON.

## Autorisation

Les rôles sont stockés sur l'utilisateur (`users.role_id` → `roles`). `App\Services\Authorization` fournit :

```php
use App\Services\Authorization;

Authorization::currentRole();                 // ex. 'admin' ou null
Authorization::hasAnyRole(['admin', 'editor']);
```

La comparaison de rôle est exacte. Il n'y a ni hiérarchie de rôles ni table de permissions.

## Notes de sécurité

- Définissez `APP_DEBUG=false` en production.
- L'IP client vient de `REMOTE_ADDR`. Derrière un reverse proxy, faites en sorte que le proxy renseigne `REMOTE_ADDR` (par exemple avec `mod_remoteip` ou `realip` pour nginx). `X-Forwarded-For` est volontairement ignoré.
- Changez `APP_KEY`, les mots de passe de base de données et les clés Turnstile s'ils ont déjà été exposés.
- Le hachage utilise Argon2id avec les paramètres minimaux OWASP (19 MiB, 2 itérations, 1 voie). Les hachages existants sont mis à jour à la prochaine connexion réussie.

Voir [docs/README.md](docs/README.md) pour la documentation détaillée.

## Structure du projet

```
bin/            CLI : migrate.php, create_admin.php
public/         Racine web (index.php, assets, .htaccess)
src/
  Controllers/  HomeController, UserController, HealthController, FileController
  Entities/     User
  Repositories/ UserRepository
  Abstracts/    AbstractController, AbstractRepository
  Middleware/   SecurityHeaders, RateLimiter, RequestLogger, ThreatLogger
  Migrations/   Fichiers de migration et dumps SQL
  Services/     Router, Route, Authorization, Csrf, Database, Config, Mail, ...
  Views/        Modèles PHP
tests/          Tests PHPUnit
docs/           Documentation
```
