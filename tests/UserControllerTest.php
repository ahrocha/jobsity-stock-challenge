<?php

declare(strict_types=1);

namespace Tests;

use App\Model\User;

/**
 * Class UserControllerTest
 * @package Tests
 */
class UserControllerTest extends BaseTestCase
{
    /**
     * @var \Slim\App
     */
    protected $app;

    public function setUp(): void
    {
        parent::setUp();
        $this->app = $this->getAppInstance();
    }

    public function testUserCreation()
    {
        $payload = [
            'email' => 'newuser@example.com',
            'password' => '123456'
        ];
        $request = $this->createRequest('POST', '/users', [], [], [], $payload);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(201, $response->getStatusCode());
        $this->assertArrayHasKey('id', $body);
        $this->assertEquals('newuser@example.com', $body['email']);

        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    }

    protected function assertDatabaseHas(string $table, array $data): void
    {
        $query = \Illuminate\Database\Capsule\Manager::table($table);

        foreach ($data as $column => $value) {
            $query->where($column, $value);
        }

        $this->assertTrue($query->exists(), "Expected record not found in table [$table]");
    }

    public function testUserCreationFailsWithEmptyFields()
    {
        $payload = [
            'email' => '',
            'password' => ''
        ];

        $request = $this->createRequest('POST', '/users', [], [], [], $payload);
        $response = $this->app->handle($request);

        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Email and password are required', $body['error']);
    }
}
