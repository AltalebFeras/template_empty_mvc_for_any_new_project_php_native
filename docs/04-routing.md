# Routes on controller methods

Create a file named `SomethingController.php` directly inside [Controllers](../src/Controllers). Match the class name to the file and import the attribute. There is no separate route list.

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;
use App\Services\Route;

final class SomethingController extends AbstractController
{
    #[Route('/about', methods: ['GET'], access: 'public')]
    public function about(): void
    {
        $this->render('home/about');
    }

    #[Route('/reports', methods: ['GET'], access: 'admin')]
    public function reports(): void
    {
        $this->render('dashboard/reports');
    }
}
```

Create the corresponding views, then visit the declared URL. [DashboardController](../src/Controllers/DashboardController.php) shows protected pages, and [UserController](../src/Controllers/UserController.php) shows separate GET and POST actions for the same URL.

- `#[Route('/about')]` defaults to public GET. An unannotated method is not routable.
- `access: 'login'` requires any signed-in user. `access: 'admin'` requires an administrator. Use `access: ['admin', 'editor']` for multiple allowed roles.
- Use `methods: ['POST']` for writes. Include `Csrf::inputField()` in the form. Check record ownership in the action or repository.
- Paths are literal, not Symfony placeholders. Each path and method pair must be unique. Multiple attributes on one action can provide aliases.

[Route.php](../src/Services/Route.php) defines the attribute, discovers controller actions and dispatches requests. Composer loads the file automatically. Run `composer dump-autoload` once after upgrading an existing checkout. Normal route edits need no cache rebuild.

Guests are redirected to login. Wrong roles and invalid CSRF tokens get 403. Unknown paths get 404, unsupported methods get 405. HEAD can use GET. POST can override only PUT, PATCH or DELETE.
