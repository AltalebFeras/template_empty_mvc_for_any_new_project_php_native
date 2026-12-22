# API Development

This document covers building JSON endpoints: response format and rate limiting.

**Source files:** `src/Services/ApiResponse.php`, `src/Middleware/RateLimiter.php`

---

## ApiResponse

JSON responses use this structure. The HTTP code is independent of `status`, as the [health endpoints](05-controllers.md#healthcontroller) illustrate.

```json
{
    "status": "success",
    "data": {"status": "ready"},
    "errors": null,
    "meta": null
}
```

### Success

```php
use App\Services\ApiResponse;

ApiResponse::success(['user' => $userData]);          // 200
ApiResponse::success($items, ['total' => 150]);       // 200 with meta
ApiResponse::created(['id' => $newId]);               // 201
ApiResponse::noContent();                             // 204
```

### Errors

```php
ApiResponse::error(['Invalid input.']);                                  // 400 (default)
ApiResponse::error(['email' => 'Email is required.'], 422);              // validation errors
ApiResponse::error(['Resource not found.'], 404);
```

### Pagination

```php
ApiResponse::paginated($items, $total, $page, $perPage);
```

`meta.pagination` contains `total`, `per_page`, `current_page`, and `last_page`.

All `ApiResponse` methods send `Content-Type: application/json; charset=utf-8` and `Cache-Control: no-store, no-cache, must-revalidate`. Each method ends the request.

---

## Rate Limiting

Limits are stored in the `rate_limits` table, so they work on any shared host with no extra services.

```php
use App\Middleware\RateLimiter;

// Returns false when the limit is exceeded
if (!RateLimiter::check('api', 60, 60)) {
    ApiResponse::error(['Too many requests.'], 429);
}

// Or send 429 and stop automatically
RateLimiter::enforce('login', 5, 60);   // 5 attempts per 60 seconds
```

Arguments: `action`, `maxAttempts` (default 60), `windowSeconds` (default 60), and an optional `identifier`. The identifier defaults to the client IP from `REMOTE_ADDR`.

Per-user limit:

```php
RateLimiter::enforce('api', 100, 60, 'user:' . $_SESSION['user_id']);
```

Every request counts, including rejected ones. Rate-limit responses include `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and `Retry-After`.

---

## Example: JSON Endpoint

```php
namespace App\Controllers;

use App\Abstracts\AbstractController;
use App\Middleware\RateLimiter;
use App\Services\ApiResponse;
use App\Services\Validator;

class ProductApiController extends AbstractController
{

    #[\App\Services\Route('/api/products', methods: ['POST'], access: 'admin')]
    public function store(): void
    {
        RateLimiter::enforce('api', 30, 60);

        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        $errors = Validator::validate($input, [
            'name'  => ['required', 'min:2', 'max:255'],
            'price' => ['required', 'positiveInt'],
        ]);

        if (!empty($errors)) {
            ApiResponse::error($errors, 422);
        }

        // Save the record, then:
        ApiResponse::created(['name' => $input['name']]);
    }
}
```

### JavaScript Requests

POST requests need the CSRF token. Send it in the `X-CSRF-Token` header:

```javascript
const csrfToken = document.querySelector('input[name="_csrf_token"]')?.value;

fetch('/api/products', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify({ name: 'New Product', price: 1999 }),
});
```

Check the CSRF validation in `src/Services/Route.php` for the exact header names it accepts before relying on this.

---

## Cross-Origin Requests

This template does not include a CORS middleware. If a separate frontend needs to call the API from another origin, add the headers in your own controller, or use Symfony for API-heavy projects.
