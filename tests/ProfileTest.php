<?php

declare(strict_types=1);

namespace Tests;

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

    private string $testUserEmail = 'test@example.com';

    public function setUp(): void
    {
        parent::setUp();
        $this->app = $this->getAppInstance();
    }

    public function testProfileEndpointReturnsAuthenticatedUserData(): void
    {
        $jwtToken = $this->getJwtToken();

        $this->assertNotEmpty($jwtToken, "Should have received a JWT token from getJwtToken().");

        $profileRequest = $this->createRequest('GET', '/profile');
        $profileRequest = $profileRequest->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $profileResponse = $this->app->handle($profileRequest);
        $profileBody = json_decode((string) $profileResponse->getBody(), true);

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
        $request = $this->createRequest('GET', '/profile');

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized for missing token.");
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('401 Unauthorized', $body['message'], "Error message should be 'Missing token'.");
    }

    public function testProfileEndpointFailsWithInvalidToken(): void
    {
        $invalidToken = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IkpvaG4gRG9lIiwiaWF0IjoxNTE2MjM5MDIyfQ.invalid_signature_here';
        $request = $this->createRequest('GET', '/profile');
        $request = $request->withHeader('Authorization', 'Bearer ' . $invalidToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized for invalid token.");
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('401 Unauthorized', $body['message'], "Error for 'Invalid token.' should be '401 Unauthorized'.");
    }
}
