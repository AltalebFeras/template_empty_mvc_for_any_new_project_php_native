# Authorization

Authorization is intentionally simple: one role per user and an exact role check.

## Roles

Roles live in the `roles` table (seeded by migration `2024_002`):

| Role | Meaning |
|------|---------|
| `user` | Standard authenticated user (default) |
| `editor` | Content editor |
| `admin` | Full administrator |

Each user has one `role_id` (`users.role_id` → `roles.role_id`).

## Route Checks

```php
#[Route('/profile', authRequired: true)]                              // any logged-in user
#[Route('/admin', authRequired: true, roles: ['admin'])]              // admin only
#[Route('/posts', methods: ['POST'], authRequired: true, roles: ['admin', 'editor'])]
```

`roles` is an allow-list: the current role must match one of the listed names. The check runs in `src/Services/router.php` after CSRF and the auth guard.

## Code Checks

```php
use App\Services\Authorization;

$role = Authorization::currentRole();              // 'admin', 'editor', 'user' or null
if (Authorization::hasAnyRole(['admin', 'editor'])) {
    // ...
}
```

Comparisons are exact. There is no role hierarchy.

## Ownership (IDOR)

The template does not provide an ownership helper. Check ownership in your controller before acting on a record:

```php
if ($post->getUserId() !== (int) $_SESSION['user_id'] && !Authorization::hasAnyRole(['admin'])) {
    // respond with 403
}
```

## Adding Roles

Insert the row into `roles` (through a migration or SQL), then use its name in `roles: [...]`.

For fine-grained per-action permissions, use Symfony. Permission tables were removed from this template.
