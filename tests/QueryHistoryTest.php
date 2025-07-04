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

    private array $testUser = ['email' => 'test-pagination@example.com', 'password' => '123456'];
    private array $testUserWith12Stocks = ['email' => 'user-with-15-stocks@example.com', 'password' => '123456'];

    public function setUp(): void
    {
        parent::setUp();
        $this->app = $this->getAppInstance();
        $this->createTestUser($this->testUser['email'], $this->testUser['password']);

        // Create a user with 15 stock quotes for pagination tests
        $testUser = $this->testUserWith12Stocks;
        $this->createTestUser($testUser['email'], $testUser['password']);

        /** @var User $user */
        $user = User::where('email', $testUser['email'])->first();
        $this->assertNotNull($user);

        // delete existing stock quote logs for the user
        Capsule::table('stock_quote_logs')->where('user_id', $user->id)->delete();

        // Create 12 stock quote logs for the user
        for ($i = 1; $i <= 12; $i++) {
            $this->createStockQuoteLogs($user->id, [
                [
                    'stock_symbol' => 'STOOQ' . $i . '.US',
                    'close_price' => 100.00 + $i,
                    'created_at' => Carbon::now()->addMinutes($i),
                ],
            ]);
        }
    }

    /**
     * @param int $userId
     * @param array $logsData
     */
    private function createStockQuoteLogs(int $userId, array $logsData): void
    {
        foreach ($logsData as $data) {
            $log = new StockQuoteLog();

            $log->timestamps = false;

            $log->user_id = $userId;
            $log->stock_symbol = $data['stock_symbol'] ?? 'TEST.US';
            $log->stock_name = $data['stock_name'] ?? 'TEST COMPANY';
            $log->open_price = $data['open_price'] ?? 100.00;
            $log->high_price = $data['high_price'] ?? 101.00;
            $log->low_price = $data['low_price'] ?? 99.00;
            $log->close_price = $data['close_price'] ?? 100.50;

            $log->created_at = $data['created_at'];
            $log->updated_at = $data['updated_at'] ?? $data['created_at']; // Use created_at se updated_at não for fornecido

            $log->save();
        }
    }

    public function testGetHistorySuccessWithData(): void
    {
        // --- ARRANGE ---

        /** @var User $user */
        $user = User::where('email', $this->testUser['email'])->first();
        $this->assertNotNull($user, "Test user should exist in database.");

        $this->createStockQuoteLogs($user->id, [
            [ // Newer
                'stock_symbol' => 'GOOG.US',
                'stock_name' => 'ALPHABET',
                'close_price' => 150.45,
                'created_at' => Carbon::now()->addSeconds(2),
            ],
            [ // Middle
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

        $jwtToken = $this->getJwtToken([
            'email' => $this->testUser['email'],
            'password' => $this->testUser['password']
        ]);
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
        $this->assertCount(3, $body['data'], "Should return 3 stock quote logs.");

        $this->assertEquals('GOOG.US', $body['data'][0]['symbol']);
        $this->assertEquals('ALPHABET', $body['data'][0]['name']);
        $this->assertEquals('150.45', $body['data'][0]['close']);

        $this->assertEquals('AAPL.US', $body['data'][1]['symbol']);
        $this->assertEquals('APPLE', $body['data'][1]['name']);
        $this->assertEquals('123.45', $body['data'][1]['close']);

        $this->assertEquals('AMZN.US', $body['data'][2]['symbol']);
        $this->assertEquals('AMAZON', $body['data'][2]['name']);
        $this->assertEquals('3000', $body['data'][2]['close']);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $body['data'][0]['date']);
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

    public function testGetHistoryPaginationFirstPage(): void
    {
        $testUser = $this->testUserWith12Stocks;

        $jwtToken = $this->getJwtToken($testUser);
        $request = $this->createRequest('GET', '/history?limit=5&page=1');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(5, $body['data']);

        $this->assertEquals('STOOQ12.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOOQ8.US', $body['data'][4]['symbol']);

        $this->assertEquals(12, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(1, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryPaginationMiddlePage(): void
    {
        $testUser = $this->testUserWith12Stocks;

        $jwtToken = $this->getJwtToken($testUser);
        $request = $this->createRequest('GET', '/history?limit=5&page=2');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(5, $body['data']);
        $this->assertEquals('STOOQ7.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOOQ3.US', $body['data'][4]['symbol']);

        $this->assertEquals(12, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(2, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryPaginationLastPage(): void
    {
        $testUser = $this->testUserWith12Stocks;

        $jwtToken = $this->getJwtToken($testUser);
        $request = $this->createRequest('GET', '/history?limit=5&page=3');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(2, $body['data']);
        $this->assertEquals('STOOQ2.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOOQ1.US', $body['data'][1]['symbol']);

        $this->assertEquals(12, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(3, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryPaginationNonExistentPage(): void
    {
        $testUser = $this->testUserWith12Stocks;

        $jwtToken = $this->getJwtToken($testUser);

        $request = $this->createRequest('GET', '/history?limit=5&page=20');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());

        $this->assertEmpty($body['data']);

        $this->assertEquals(12, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(20, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }
}