<?php

declare(strict_types=1);

namespace App\Domain\Health\Service;

use Illuminate\Database\Capsule\Manager as Capsule; // Para acesso ao banco de dados

final class HealthCheckService
{
    /**
     * Check the application status by verifying the database connection.
     *
     * @return array Array containing the status of the application and database connection.
     */
    public function checkApplicationStatus(): array
    {
        try {
            Capsule::connection()->getPdo();
            return ['status' => 'ok', 'db' => 'connected'];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'db' => 'unreachable', 'message' => $e->getMessage()];
        }
    }
}
