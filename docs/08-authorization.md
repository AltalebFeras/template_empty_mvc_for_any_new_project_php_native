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
#[Route('/dashboard', methods: ['GET'], access: 'login')]
public function index(): void { /* ... */ }

#[Route('/dashboard/admin', methods: ['GET'], access: 'admin')]
public function admin(): void { /* ... */ }
```

An array in `access` is an allow-list: the current role must match one of the listed names. The check runs in `src/Services/Route.php` after CSRF and the auth guard.

## Code Checks

```php
use App\Services\Authorization;

$role = Authorization::currentRole();              // 'admin', 'editor', 'user' or 'guest'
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

Add the role in a migration and map its ID in [UserController::processLogin()](../src/Controllers/UserController.php). Login maps 3 to `admin`, 2 to `editor` and all other IDs to `user`. Use the mapped name in route `access` and sign in again to refresh the session.

For fine-grained per-action permissions, use Symfony. Permission tables were removed from this template.
