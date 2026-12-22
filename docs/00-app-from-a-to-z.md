# From an empty checkout to a working page

This is a tutorial, not an installed module. Work in a **new local project**. All paths are relative to its root. The example adds a private page at `/notes` where users can save and read their own notes. For a page without a database, stop after step 2.

## 1. Install locally

Start with a fresh checkout of the tracked template. Do not copy private config, uploads, logs, vendor or reference projects. Use PHP 8.4 with Composer 2 and MySQL 8. Use the same PHP version in your terminal and web server. Enable pdo_mysql, mbstring, openssl, curl, fileinfo and session; tests also use pdo_sqlite. From the project root:

```sh
php -v
composer install
composer check-platform-reqs
php bin/install.php local
```

Composer installs libraries and the development Git hook. The installer generates `config.local.php` with a unique APP_KEY. If it already exists, it is not overwritten. **Do not replace an existing key.**

Create an empty database and dedicated account in your local MySQL console or phpMyAdmin SQL tab. See [the exact SQL](01-getting-started.md). Replace the example password. Edit the existing lines in `config.local.php`; do not paste a second set of definitions:

```php
define('APP_URL', 'http://localhost:8000');
define('APP_TIMEZONE', 'Europe/Paris');
define('APP_DEBUG', true); // Local development only
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'myapp');
define('DB_USER', 'myapp');
define('DB_PASS', 'replace-with-your-local-password');
```

Leave both Turnstile keys empty for local testing. Leave MAIL_HOST empty if you do not send mail. Otherwise set the SMTP host, username, password, sender address and name; use port 587 with tls or 465 with ssl. See [email examples](17-email.md). Neither the installer nor this tutorial sends email.

```sh
php bin/install.php local --finish
php bin/migrate.php status
php bin/create_admin.php you@example.org
php -S localhost:8000 -t public
```

Use your own email. Save the generated password privately. Leave the last command running; use a second terminal for other commands. Open [home](http://localhost:8000/), [database readiness](http://localhost:8000/ready) and [login](http://localhost:8000/login). After login, visit [/dashboard](http://localhost:8000/dashboard). The built-in server is for local use only. With WAMP/Apache, point the virtual host at `public/`, enable rewrite rules and match APP_URL to the virtual host.

## 2. Create and access a simple public page

A URL is **not** a PHP file path. The browser requests `/about`. [public/index.php](../public/index.php) starts [init.php](../src/init.php), which loads settings, sessions, security headers and the [router](../src/Services/Route.php). The router calls a controller method, which renders HTML.

**Controller:** add this method to the existing HomeController class in `src/Controllers/HomeController.php`. It already imports `App\Services\Route`. No changes to the router are needed.

```php
#[Route('/about', methods: ['GET'], access: 'public')]
public function about(): void
{
    $this->render('home/about', ['heading' => 'About our team']);
}
```

**View:** create `src/Views/home/about.php`. The render path omits `src/Views/` and `.php`. The array key `heading` becomes `$heading` in the view. Pass known keys, not raw request arrays. The render helper ends the request.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<main id="main-content" class="container">
    <h1><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h1>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

Visit [localhost:8000/about](http://localhost:8000/about). To link to it, add this inside the navigation list in `src/Views/includes/navbar.php`:

```html
<li><a href="<?= htmlspecialchars(APP_URL . '/about', ENT_QUOTES, 'UTF-8') ?>">About</a></li>
```

For a custom browser title and description, add `'/about' => ['title' => 'About', 'desc' => 'Meet our team.'],` to `$pageMetaMap` in [header.php](../src/Views/includes/header.php). Do not use a URL like `/src/Views/home/about.php`.

## 3. Add a table with a migration

Create `src/Migrations/2026_001_create_notes_table.php`. Choose a unique filename that sorts after the existing migrations. The migration returns SQL; it is not a controller. The foreign key matches the existing unsigned users.user_id.

```php
<?php

declare(strict_types=1);

return [
    'up' => 'CREATE TABLE notes (
        note_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        body VARCHAR(500) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notes_owner (user_id, note_id),
        FOREIGN KEY (user_id) REFERENCES users(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    'down' => 'DROP TABLE notes',
];
```

On the local development database:

```sh
php bin/migrate.php status
php bin/migrate.php up
php bin/migrate.php status
```

The last status should show the migration as applied. The migrator tracks filenames in `_migrations`. For later changes, add a new migration rather than editing one already applied. The down operation rolls back the last migration; here it would **delete the notes table and its data**.

## 4. Read and write data in a repository

Create `src/Repositories/NoteRepository.php`. The base repository provides `$this->DB`, the shared PDO connection. These methods use explicit SQL and associative rows, so no Note entity is needed. The SQL is fixed; values are bound separately.

```php
<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Abstracts\AbstractRepository;
use PDO;

final class NoteRepository extends AbstractRepository
{
    public function add(int $userId, string $body): void
    {
        $query = $this->DB->prepare('INSERT INTO notes (user_id, body) VALUES (?, ?)');
        $query->execute([$userId, $body]);
    }

    /** @return list<array{note_id: int, body: string, created_at: string}> */
    public function forUser(int $userId): array
    {
        $query = $this->DB->prepare(
            'SELECT note_id, body, created_at FROM notes
             WHERE user_id = ? ORDER BY note_id DESC LIMIT 50'
        );
        $query->execute([$userId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
```

The owner comes from the signed-in session. Do not accept a user ID from a hidden form field. For a future edit or delete, filter by **both** `note_id` and `user_id` in the SQL.

## 5. Connect the repository to a controller

Create `src/Controllers/NoteController.php`. GET reads data. POST checks the input, saves it and redirects. Refreshing after the redirect does not insert a duplicate.

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;
use App\Repositories\NoteRepository;
use App\Services\Route;

final class NoteController extends AbstractController
{
    #[Route('/notes', methods: ['GET'], access: 'login')]
    public function index(): void
    {
        $notes = (new NoteRepository())->forUser((int) $_SESSION['user_id']);
        $this->render('notes/index', ['notes' => $notes]);
    }

    #[Route('/notes', methods: ['POST'], access: 'login')]
    public function store(): void
    {
        $input = $_POST['body'] ?? '';
        $body = is_string($input) ? trim($input) : '';
        if ($body === '' || !mb_check_encoding($body, 'UTF-8') || mb_strlen($body, 'UTF-8') > 500) {
            $this->redirect('notes', [], ['Enter a note of 1 to 500 characters.']);
        }

        (new NoteRepository())->add((int) $_SESSION['user_id'], $body);
        $_SESSION['success'] = 'Note saved.';
        $this->redirect('notes');
    }
}
```

## 6. Check the two route attributes

GET /notes calls index; POST /notes calls store. The router discovers both without a separate registration step. The access argument controls permissions: `'public'` allows guests, `'login'` requires sign-in, and `['admin']` restricts the route to admins. Protect each method separately. A hidden menu link alone is not protection. See [routing](04-routing.md).

## 7. Build the form and display database rows

Create the directory `src/Views/notes/` and the file `index.php` inside it:

```php
<?php

declare(strict_types=1);

use App\Services\Csrf;

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<main id="main-content" class="container section-sm notes-page">
    <h1>My notes</h1>
    <form method="post" action="<?= htmlspecialchars(APP_URL . '/notes', ENT_QUOTES, 'UTF-8') ?>">
        <?= Csrf::inputField() ?>
        <label for="note-body">New note</label>
        <textarea class="form-control" id="note-body" name="body" maxlength="500" required></textarea>
        <button class="btn btn-primary" type="submit">Save note</button>
    </form>

    <h2>Latest notes</h2>
    <?php if (!$notes): ?>
        <p>No notes yet. Save your first one above.</p>
    <?php endif; ?>
    <?php foreach ($notes as $note): ?>
        <article class="card p-4">
            <small><?= htmlspecialchars($note['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
            <p class="note-text"><?= htmlspecialchars($note['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </article>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

The shared header shows flash messages. The CSRF helper generates the hidden token checked by the router. Escape database text when displaying it, not before saving it. The form works with JavaScript disabled.

Add a link inside the signed-in section of the navbar or inside `src/Views/dashboard/navigation.php`:

```html
<a href="<?= htmlspecialchars(APP_URL . '/notes', ENT_QUOTES, 'UTF-8') ?>">My notes</a>
```

## 8. Add CSS, JavaScript and images

The shared header already loads local icons, [root.css](../public/assets/css/root.css) for design tokens, [global.css](../public/assets/css/global.css) for reusable components and [app.css](../public/assets/css/app.css) for project styles. Add these rules to **app.css**. No import or build step is needed.

```css
.notes-page { max-width: 46rem; }
.notes-page form { display: grid; gap: 1rem; margin-bottom: 2rem; }
.notes-page textarea { min-height: 7rem; }
.notes-page article { margin-top: 1rem; }
.notes-page .note-text { white-space: pre-wrap; overflow-wrap: anywhere; }
```

For a small enhancement, create `public/assets/js/notes.js`:

```js
const field = document.querySelector('#note-body');
if (field) {
    const counter = document.createElement('small');
    field.after(counter);
    const update = () => {
        counter.textContent = field.value.length + ' / ' + field.maxLength;
    };
    field.addEventListener('input', update);
    update();
}
```

Insert this line in the notes view **before** the footer include, not after it:

```html
<script src="<?= asset_url('assets/js/notes.js') ?>" defer></script>
```

Shared behavior belongs in [main.js](../public/assets/js/main.js). For a larger page stylesheet, create `public/assets/css/notes.css` and add a conditional link after app.css inside the shared header:

```php
<?php if ($currentPath === '/notes'): ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/notes.css') ?>">
<?php endif; ?>
```

That condition assumes a domain-root installation. If mounted under a prefix, compare the normalized path using `\App\Services\requestPath($_SERVER['REQUEST_URI'], APP_URL)` instead. Put images in `public/assets/imgs/` and reference them with `asset_url('assets/imgs/logo.svg')`. The helper adds a cache version. Use external files, not inline scripts, onclick attributes or style blocks: the security policy restricts them.

## 9. Try the complete flow

1. Visit [/notes](http://localhost:8000/notes) while signed out. Expect a redirect to login. Sign in, then open /notes again.
2. Enter `Buy milk` and save. POST inserts one row, redirects to GET and displays the note. Refresh; the count should not change.
3. Save `<b>hello</b>`. Expect literal angle brackets, not bold HTML. Submit spaces only; expect a validation message. A request missing its CSRF token should return 403.
4. Sign in with a second local account. It should not see the first account's notes.
5. In your local SQL client, inspect the latest rows if needed:

```sql
SELECT note_id, user_id, body, created_at FROM notes ORDER BY note_id DESC LIMIT 10;
```

Before committing, use `composer format`, then `composer check`. The pre-commit hook formats fully staged PHP and runs GrumPHP. PHPStan and PHPUnit failures require a real code fix. See [testing](19-testing.md).

## 10. Move to production

Use a **separate checkout** and database. Only `public/` should be accessible by HTTP. Enable HTTPS and front-controller rewrites. Keep private configuration outside the web root and out of Git. Do not upload local credentials, development logs, or the reference project.

1. Provision the production database and account. Deploy the application and lockfile, then run `composer install --no-dev --optimize-autoloader`.
2. For a new installation run `php bin/install.php prod`. Edit `config.prod.php` **before serving traffic**. Set APP_URL to your HTTPS domain with no trailing slash, APP_DEBUG to false, a nonempty DB_PASS, and both production Turnstile keys for that domain. Configure real SMTP credentials if sending mail. Ensure the web user can write logs and storage.
3. Back up the database. On the new installation run `php bin/install.php prod --finish` and create the first administrator in a private terminal. Use migration privileges for setup and a least-privilege application account afterwards.
4. Open `/ready`, `/login` and `/notes` on the production domain. Verify access without inserting test records into production.
5. For later releases, preserve the production key, config and uploads. Review new migrations, back up and apply pending changes with `php bin/migrate.php up`. Never recreate the database as an upgrade step.

[config.php](../config.php) prefers `config.prod.php` if present, otherwise `config.local.php`. It does not inspect the browser hostname. Never put a production profile in the local checkout. See [configuration](03-configuration.md) and [deployment](22-shared-hosting-deployment.md).

## Troubleshooting

| Symptom | First check |
|---|---|
| 404 | Exact route path, public web root and rewrite rules. Never browse a view directly. |
| 405 | GET and POST must be under the same path entry. |
| 403 | Check CSRF input, session cookie and permitted roles. Reload the form after login. |
| Configuration unavailable | Check the selected profile, APP_URL, required keys and server error log. |
| Table missing | Check DB_NAME and migration status in the intended environment. |
| Undefined variable in a view | The render array key must match the PHP variable name. |
| CSS or JS missing | Check the browser Network tab, the asset path and the shared header. |
