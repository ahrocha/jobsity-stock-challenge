<?php

declare(strict_types=1);

namespace Tests;

use App\Model\StockQuoteLog;
use App\Model\User;
use Illuminate\Database\Capsule\Manager as Capsule;
use Carbon\Carbon;

/**
 * Class QueryHistoryTest
 * @package Tests
 */
class QueryHistoryTest extends BaseTestCase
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

    /**
     * @param int $userId
     * @param array $logsData
     */
    private function createStockQuoteLogs(int $userId, array $logsData): void
    {
        foreach ($logsData as $data) {
            StockQuoteLog::create(array_merge([
                'user_id' => $userId,
                'stock_symbol' => 'TEST.US',
                'stock_name' => 'TEST COMPANY',
                'open_price' => 100.00,
                'high_price' => 101.00,
                'low_price' => 99.00,
                'close_price' => 100.50,
                'created_at' => Carbon::now(), // `queried_at` é `created_at` no modelo agora
                'updated_at' => Carbon::now(),
            ], $data));
        }
    }

    public function testGetHistorySuccessWithData(): void
    {
        // --- ARRANGE ---

        /** @var User $user */
        $user = User::where('email', $this->testUserEmail)->first();
        $this->assertNotNull($user, "Test user should exist in database.");

        $this->createStockQuoteLogs($user->id, [
            [ // newer
                'stock_symbol' => 'GOOG.US',
                'stock_name' => 'ALPHABET',
                'close_price' => 150.45,
                'created_at' => Carbon::now()->addSeconds(2),
            ],
            [ // Log do meio
                'stock_symbol' => 'AAPL.US',
                'stock_name' => 'APPLE',
                'close_price' => 123.45,
                'created_at' => Carbon::now()->addSecond(1),
            ],
            [ // older
                'stock_symbol' => 'AMZN.US',
                'stock_name' => 'AMAZON',
                'close_price' => 3000.00,
                'created_at' => Carbon::now(),
            ],
        ]);

        $jwtToken = $this->getJwtToken();
        $this->assertNotEmpty($jwtToken, "Should have received a JWT token.");

        $request = $this->createRequest('GET', '/history');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        // --- ACT ---

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        // --- ASSERT ---

        $this->assertEquals(200, $response->getStatusCode(), "Should return 200 OK.");
        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'), "Content-Type should be application/json.");

        $this->assertIsArray($body);
        $this->assertCount(3, $body);

        $this->assertEquals('GOOG.US', $body[0]['symbol']);
        $this->assertEquals('ALPHABET', $body[0]['name']);
        $this->assertEquals('150.45', $body[0]['close']);

        $this->assertEquals('AAPL.US', $body[1]['symbol']);
        $this->assertEquals('APPLE', $body[1]['name']);
        $this->assertEquals('123.45', $body[1]['close']);

        $this->assertEquals('AMZN.US', $body[2]['symbol']);
        $this->assertEquals('AMAZON', $body[2]['name']);
        $this->assertEquals('3000', $body[2]['close']);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $body[0]['date']);
    }

    public function testGetHistoryFailsWithoutToken(): void
    {
        // --- ARRANGE ---
        $request = $this->createRequest('GET', '/history');

        $this->expectException(\Slim\Exception\HttpUnauthorizedException::class);

        // --- ACT ---
        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        // --- ASSERT ---
        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized without a token.");
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Missing token', $body['error']);
    }

    public function testGetHistoryFailsWithInvalidToken(): void
    {
        // --- ARRANGE ---
        $invalidToken = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IkpvaG4gRG9lIiwiaWF0IjoxNTE2MjM5MDIyfQ.invalid_signature_here';
        $request = $this->createRequest('GET', '/history');
        $request = $request->withHeader('Authorization', 'Bearer ' . $invalidToken);

        $this->expectException(\Slim\Exception\HttpUnauthorizedException::class);

        // --- ACT ---
        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        // --- ASSERT ---
        $this->assertEquals(401, $response->getStatusCode(), "Should return 401 Unauthorized with an invalid token.");
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Invalid token.', $body['error']);
    }
}