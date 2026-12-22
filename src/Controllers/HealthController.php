<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ApiResponse;
use App\Services\Database;
use App\Services\Route;

/**
 * Health & Readiness Endpoints.
 *
 * GET /health — health check including the database.
 * GET /ready  — readiness probe (checks the database).
 */
class HealthController
{
    #[Route('/health', methods: ['GET'], access: 'public')]
    public function health(): void
    {
        $dbOk = Database::isHealthy();

        ApiResponse::success([
            'status' => $dbOk ? 'healthy' : 'degraded',
            'checks' => ['database' => $dbOk],
            'timestamp' => date('c'),
        ], null, $dbOk ? 200 : 503);
    }

    #[Route('/ready', methods: ['GET'], access: 'public')]
    public function ready(): void
    {
        $dbOk = Database::isHealthy();

        if ($dbOk) {
            ApiResponse::success(['status' => 'ready']);
        } else {
            ApiResponse::error(['Service not ready'], 503);
        }
    }
}
