<?php

declare(strict_types=1);

namespace Tests;

/**
 * Class HelloTest
 * @package Tests
 */
class HelloTest extends BaseTestCase
{
    /**
     * @var \Slim\App
     */
    protected $app;

    /**
     * @var string
     */
    private string $token;

    /**
     * @throws \Exception
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->app = $this->getAppInstance();
        $this->token = $this->getJwtToken();
    }

    public function testHelloEndpoint()
    {
        $request = $this->createRequest('GET', '/hello/Test');

        $response = $this->app->handle($request);
        $body = (string) $response->getBody();

        $this->assertEquals("Hello, Test", $body);
    }

    public function testByeEndpointFailsUnauthorized()
    {
        $request = $this->createRequest('GET', '/bye/MyName');

        $response = $this->app->handle($request);

        $body = json_decode((string) $response->getBody(), true);
        $statusCode = $response->getStatusCode();
        $this->assertEquals(401, $statusCode, "Should return 401 Unauthorized for missing token.");
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('401 Unauthorized', $body['message']);
    }

    public function testByeEndpointWithJwt()
    {
        $headers = ['Authorization' => "Bearer {$this->token}"];
        $request = $this->createRequest('GET', '/bye/TestMe', $headers);

        $response = $this->app->handle($request);
        $body = (string) $response->getBody();

        $this->assertEquals("Bye, TestMe", $body);
    }
}
