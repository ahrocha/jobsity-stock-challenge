<?php

declare(strict_types=1);

namespace App\Domain\Health\Service;

use Illuminate\Database\Capsule\Manager as Capsule;

use Psr\Log\LoggerInterface;

final class HealthCheckService
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * @return array
     */
    public function checkApplicationStatus(): array
    {
        try {
            Capsule::connection()->getPdo();
            return ['status' => 'ok', 'db' => 'connected'];
        } catch (\Throwable $e) {
            $this->logger->error('Database connection failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return ['status' => 'error', 'db' => 'unreachable', 'message' => $e->getMessage()];
        }
    }
}
