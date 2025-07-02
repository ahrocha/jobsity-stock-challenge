<?php

declare(strict_types=1);

namespace App;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Illuminate\Database\Capsule\Manager as Capsule;

class HealthController
{
    public function check(Request $request, Response $response): Response
    {
        try {
            Capsule::connection()->getPdo();
            $data = ['status' => 'ok', 'db' => 'connected'];
            $code = 200;
        } catch (\Throwable $e) {
            $data = ['status' => 'error', 'db' => 'unreachable', 'message' => $e->getMessage()];
            $code = 500;
        }

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($code);
    }
}
