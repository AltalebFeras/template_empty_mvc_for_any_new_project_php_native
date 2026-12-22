# One router

Open [router.php](../src/Services/router.php). The first function lists every path, HTTP method, controller, action and access rule. No controller attributes or registration elsewhere.

```php
'/about' => ['GET' => [HomeController::class, 'about', 'public']],
'/profile' => ['GET' => [UserController::class, 'profile', 'login']],
'/reports' => ['GET' => [DashboardController::class, 'reports', ['admin', 'editor']]],
```

Add the matching public method to the controller. Import the class at the top of the router if new. For example, in DashboardController:

```php
public function reports(): void
{
    $this->render('dashboard/reports', ['title' => 'Reports']);
}
```

Create src/Views/dashboard/reports.php and reuse the header, navbar, dashboard navigation and footer. Escape the title with htmlspecialchars. Add the link in dashboard/navigation.php. Hiding a link never replaces the route guard.

Use one entry per path. Group methods under it like /login. Use 'public' for guests, 'login' for any signed-in user, and an array for allowed roles. Protected routes check the session IP and browser. Guests redirect to login; wrong roles get 403. Check record ownership separately.

HEAD can use GET. Unknown paths return 404; unsupported methods return 405 with Allow. POST may override only PUT, PATCH or DELETE. Include Csrf::inputField() in forms that change data. Invalid tokens return 403 before the action runs.
