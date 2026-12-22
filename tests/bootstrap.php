<?php

declare(strict_types=1);

/**
 * PHPUnit Bootstrap.
 *
 * Sets up the autoloader and test environment.
 */

require_once __DIR__ . '/../vendor/autoload.php';

require __DIR__ . '/../config.example.php';
require __DIR__ . '/../src/Services/router.php';

// Simulate $_SERVER for CLI tests.
$_SERVER['REMOTE_ADDR']   = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI']    = '/';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit';
