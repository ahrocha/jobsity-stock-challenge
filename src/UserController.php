<?php

namespace App;

use App\Model\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UserController
{
    public function create(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        if (empty($data['email']) || empty($data['password'])) {
            $response->getBody()->write(json_encode([
                'error' => 'Email and password are required',
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        if (User::where('email', $data['email'])->exists()) {
            $response->getBody()->write(json_encode([
                'error' => 'User already exists',
            ]));
            return $response->withStatus(409)->withHeader('Content-Type', 'application/json');
        }

        $user = User::create([
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        $response->getBody()->write(json_encode([
            'id' => $user->id,
            'email' => $user->email,
        ]));
        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }
}
