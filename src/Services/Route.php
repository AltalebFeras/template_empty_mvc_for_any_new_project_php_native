<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\HomeController;
use Attribute;
use LogicException;
use ReflectionClass;
use ReflectionMethod;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Route
{
    public function __construct(
        public string $path,
        public array $methods = ['GET'],
        public string|array $access = 'public',
    ) {
    }
}

// Only explicitly annotated public actions are reachable.
function routes(): array
{
    $routes = [];
    foreach (glob(__DIR__ . '/../Controllers/*Controller.php') ?: [] as $file) {
        $class = 'App\\Controllers\\' . basename($file, '.php');
        if (!class_exists($class)) {
            throw new LogicException("Missing controller $class");
        }
        $controller = new ReflectionClass($class);
        foreach ($controller->getMethods(ReflectionMethod::IS_PUBLIC) as $action) {
            foreach ($action->getAttributes(Route::class) as $attribute) {
                $route = $attribute->newInstance();
                $access = $route->access;
                if (is_string($access) && !in_array($access, ['public', 'login'], true)) {
                    $access = [$access];
                }
                foreach ($route->methods as $method) {
                    $method = strtoupper($method);
                    if (isset($routes[$route->path][$method])) {
                        throw new LogicException("Duplicate route: $method $route->path");
                    }
                    $routes[$route->path][$method] = [$class, $action->name, $access];
                }
            }
        }
    }

    return $routes;
}

function requestPath(string $uri, string $url): string
{
    $path = explode('?', $uri, 2)[0];
    $base = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base));
    }
    $path = preg_replace('~^/index\.php(?=/|$)~', '', $path);
    return '/' . trim((string) $path, '/');
}

function requestMethod(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $override = $_POST['_method'] ?? '';
    if ($method === 'POST' && is_string($override) && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
        return strtoupper($override);
    }
    return $method;
}

function dispatch(): void
{
    $path = requestPath($_SERVER['REQUEST_URI'] ?? '/', APP_URL);
    $method = requestMethod();
    $actions = routes()[$path] ?? [];
    if (!$actions) {
        (new HomeController())->page404();
        return;
    }

    if (isset($actions['GET'])) {
        $actions['HEAD'] ??= $actions['GET'];
    }
    if (!isset($actions[$method])) {
        header('Allow: ' . implode(', ', array_keys($actions)));
        http_response_code(405);
        return;
    }

    [$controller, $action, $access] = $actions[$method];
    if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $form = $_POST['_csrf_form_id'] ?? null;
        if (!is_string($token) || ($form !== null && !is_string($form)) || !Csrf::validateToken($token, $form)) {
            (new HomeController())->page403();
            return;
        }
    }

    if ($access !== 'public') {
        if (($_SESSION['connected'] ?? false) !== true
            || ($_SESSION['ip_address'] ?? null) !== ($_SERVER['REMOTE_ADDR'] ?? '')
            || ($_SESSION['user_agent'] ?? null) !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            session_unset();
            session_regenerate_id(true);
            header('Location: ' . APP_URL . '/login');
            return;
        }
        if ($access !== 'login' && (!is_array($access) || !Authorization::hasAnyRole($access))) {
            (new HomeController())->page403();
            return;
        }
    }

    (new $controller())->$action();
}
