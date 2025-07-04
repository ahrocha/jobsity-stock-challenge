<?php

declare(strict_types=1);

namespace Tests;

use DI\ContainerBuilder;
use Exception;
use PHPUnit\Framework\TestCase as PHPUnit_TestCase;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Psr7\Headers;
use Slim\Psr7\Request as SlimRequest;
use Slim\Psr7\Uri;
use Symfony\Component\Dotenv\Dotenv;
use Slim\Middleware\ErrorMiddleware;
use Psr\Log\NullLogger;

class BaseTestCase extends PHPUnit_TestCase
{
    /**
     * @return App
     * @throws Exception
     */
    protected function getAppInstance(): App
    {
        parent::setUp();

        require_once __DIR__ . '/bootstrap.php';

        $containerBuilder = new ContainerBuilder();

        $dotenv = new Dotenv();
        $dotenv->load(__DIR__ . '/../.env');

        $dependencies = require __DIR__ . '/../app/services.php';
        $dependencies($containerBuilder);

        $container = $containerBuilder->build();
        AppFactory::setContainer($container);

        $app = AppFactory::create();

        $displayErrorDetails = true;
        $logErrors = false;
        $logErrorDetails = false;

        $errorMiddleware = new ErrorMiddleware(
            $app->getCallableResolver(),
            $app->getResponseFactory(),
            $displayErrorDetails,
            $logErrors,
            $logErrorDetails,
            new NullLogger()
        );
        $app->add($errorMiddleware);

        $app->addBodyParsingMiddleware();

        $routes = require __DIR__ . '/../app/routes.php';
        $routes($app);

        $this->createTestUser();

        return $app;
    }

    /**
     * @return String
     */
    protected function getAuthorizationHeader(): String
    {
        $adminTestingUsername = $_ENV["ADMIN_USERNAME"];
        $adminTestingPassword = $_ENV["ADMIN_PASSWORD"];

        return 'Basic ' . base64_encode("$adminTestingUsername:$adminTestingPassword");
    }

    /**
     * @param string $method
     * @param string $path
     * @param array  $headers
     * @param array  $cookies
     * @param array  $serverParams
     * @param mixed  $body
     * @return Request
     */
    protected function createRequest(
        string $method,
        string $uriWithQuery = '',
        array $headers = ['HTTP_ACCEPT' => 'application/json'],
        array $cookies = [],
        array $serverParams = [],
        $body = null
    ): Request {
        $parsedUri = parse_url($uriWithQuery);
        $path = $parsedUri['path'] ?? '/';
        $query = $parsedUri['query'] ?? '';

        $uri = new \Slim\Psr7\Uri('', '', 80, $path, $query);
        $streamFactory = new StreamFactory();

        if (is_array($body)) {
            $stream = $streamFactory->createStream(json_encode($body));
            $headers['Content-Type'] = 'application/json';
        } elseif (is_string($body)) {
            $stream = $streamFactory->createStream($body);
        } else {
            $stream = $streamFactory->createStream('');
        }

        $h = new Headers();
        foreach ($headers as $name => $value) {
            $h->addHeader($name, $value);
        }

        return new SlimRequest($method, $uri, $h, $cookies, $serverParams, $stream);
    }

    protected function createTestUser(string $email = 'test@example.com', string $rawPassword = '123456'): void
    {
        $password = password_hash($rawPassword, PASSWORD_DEFAULT);

        $exists = \Illuminate\Database\Capsule\Manager::table('users')
            ->where('email', $email)
            ->exists();

        if (!$exists) {
            \Illuminate\Database\Capsule\Manager::table('users')->insert([
                'email' => $email,
                'password' => $password,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function getJwtToken(array $payload = [ 'email' => 'test@example.com', 'password' => '123456' ]): string
    {
        $request = $this->createRequest('POST', '/login', [], [], [], $payload);
        $response = $this->getAppInstance()->handle($request);
        $data = json_decode((string) $response->getBody(), true);

        return $data['token'] ?? '';
    }
}
