<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\Database;
use PDO;
use PHPUnit\Framework\TestCase;

use function App\Services\routes;
use function App\Services\requestPath;
use function App\Services\requestMethod;

final class TemplateTest extends TestCase
{
    public function testLoginHydratesDatabaseColumns(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec("CREATE TABLE users AS SELECT 1 user_id, 'Ada' first_name, 'Test' last_name,
            'ada@example.org' email, 'hash' password, 0 is_activated, 3 role_id,
            CURRENT_TIMESTAMP created_at, CURRENT_TIMESTAMP updated_at");
        Database::setInstance($db);
        try {
            $repo = new UserRepository();
            $user = $repo->findByEmail('ada@example.org');
            self::assertSame('Ada', $user->getFirstName());
            self::assertSame(1, $user->getUserId());
            self::assertSame(3, $user->getRoleId());
            self::assertFalse($user->isActivated());
            self::assertNull($repo->findByEmail('unknown@example.org'));
        } finally {
            Database::reset();
        }
    }

    public function testRoutesKeepGuardsAndSeparateMethods(): void
    {
        $map = routes();
        self::assertSame('public', $map['/']['GET'][2]);
        self::assertSame('login', $map['/logout']['POST'][2]);
        self::assertSame('login', $map['/file']['GET'][2]);
        self::assertArrayNotHasKey('GET', $map['/logout']);
        self::assertArrayNotHasKey('/render', $map);
        self::assertSame('login', $map['/dashboard']['GET'][2]);
        self::assertSame(['admin'], $map['/dashboard/admin']['GET'][2]);
        self::assertNotSame($map['/login']['POST'][1], $map['/login']['GET'][1]);
        self::assertSame('/login', requestPath('/app/index.php/login/?x=1', 'https://example.org/app'));
        self::assertSame('/apple', requestPath('/apple', 'https://example.org/app'));
    }

    public function testPostCannotOverrideToSafeMethod(): void
    {
        $server = $_SERVER;
        $post = $_POST;
        try {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            foreach (['GET', 'HEAD', 'OPTIONS', ['GET']] as $override) {
                $_POST['_method'] = $override;
                self::assertSame('POST', requestMethod());
            }
            $_POST['_method'] = 'patch';
            self::assertSame('PATCH', requestMethod());
        } finally {
            $_SERVER = $server;
            $_POST = $post;
        }
    }

    public function testAllRoutesPointToPublicActions(): void
    {
        foreach (routes() as $actions) {
            foreach ($actions as [$class, $method, $access]) {
                self::assertTrue(is_callable([new $class(), $method]));
                self::assertTrue(in_array($access, ['public', 'login'], true) || is_array($access));
            }
        }
    }
}
