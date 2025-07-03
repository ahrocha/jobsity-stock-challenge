<?php

declare(strict_types=1);

namespace Tests;

use App\Model\User; // Para acessar o modelo User se necessário
use Firebase\JWT\JWT; // Para decodificar o token, se precisar inspecioná-lo
use Firebase\JWT\Key; // Para a chave JWT

/**
 * Class ProfileTest
 * @package Tests
 */
class ProfileTest extends BaseTestCase
{
    /**
     * @var \Slim\App
     */
    protected $app;

    // Credenciais do usuário de teste criadas automaticamente no setup da suite
    private string $testUserEmail = 'test@example.com';

    public function setUp(): void
    {
        parent::setUp();
        // A instância da aplicação Slim é criada por getAppInstance()
        // O usuário 'test@example.com' já deve ser criado automaticamente neste ponto pelo seu teste setup.
        $this->app = $this->getAppInstance();
    }

    /**
     * Testa se a rota /profile retorna os dados do usuário autenticado.
     */
    public function testProfileEndpointReturnsAuthenticatedUserData(): void
    {
        // --- ARRANGE ---
        $jwtToken = $this->getJwtToken();

        $this->assertNotEmpty($jwtToken, "Should have received a JWT token from getJwtToken().");

        $profileRequest = $this->createRequest('GET', '/profile');
        $profileRequest = $profileRequest->withHeader('Authorization', 'Bearer ' . $jwtToken);


        // --- ACT ---

        $profileResponse = $this->app->handle($profileRequest);
        $profileBody = json_decode((string) $profileResponse->getBody(), true);


        // --- ASSERT ---

        $this->assertEquals(200, $profileResponse->getStatusCode(), "Profile endpoint should return 200 OK.");
        $this->assertEquals('application/json', $profileResponse->getHeaderLine('Content-Type'), "Content-Type should be application/json.");

        $this->assertArrayHasKey('id', $profileBody, "Profile response should contain 'id'.");
        $this->assertArrayHasKey('email', $profileBody, "Profile response should contain 'email'.");

        $this->assertEquals($this->testUserEmail, $profileBody['email'], "Profile email should match the authenticated user's email.");

        $userFromDb = \Illuminate\Database\Capsule\Manager::table('users')
                                                    ->where('email', $this->testUserEmail)
                                                    ->first();
        if ($userFromDb) {
            $this->assertEquals($userFromDb->id, $profileBody['id'], "Profile ID should match the authenticated user's ID.");
        }
    }

    public function testProfileEndpointFailsWithoutToken(): void
    {
        // --- ARRANGE ---
        $request = $this->createRequest('GET', '/profile');

        // --- ACT ---
        $this->expectException(\Slim\Exception\HttpUnauthorizedException::class);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        // --- ASSERT ---
        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized for missing token.");
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Missing token', $body['error'], "Error message should be 'Missing token'.");
    }

    public function testProfileEndpointFailsWithInvalidToken(): void
    {
        // --- ARRANGE ---
        $invalidToken = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IkpvaG4gRG9lIiwiaWF0IjoxNTE2MjM5MDIyfQ.invalid_signature_here';
        $request = $this->createRequest('GET', '/profile');
        $request = $request->withHeader('Authorization', 'Bearer ' . $invalidToken);

        // --- ACT ---
        $this->expectException(\Slim\Exception\HttpUnauthorizedException::class);
        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        // --- ASSERT ---
        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized for invalid token.");
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Invalid token.', $body['error'], "Error message should be 'Invalid token.'.");
    }
}
