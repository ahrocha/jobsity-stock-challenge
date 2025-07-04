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
            $log->updated_at = $data['updated_at'] ?? $data['created_at'];

            $log->save();
        }
    }

    public function testGetHistorySuccessWithData(): void
    {
        $email = 'user_for_history_test@example.com';
        $password = 'history123';
        $this->createTestUser($email, $password);
        /** @var User $user */
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user, "Test user should exist in database.");

        $this->createStockQuoteLogs($user->id, [
            [
                'stock_symbol' => 'GOOG.US',
                'stock_name' => 'ALPHABET',
                'close_price' => 150.45,
                'created_at' => Carbon::now()->addSeconds(2),
            ],
            [
                'stock_symbol' => 'AAPL.US',
                'stock_name' => 'APPLE',
                'close_price' => 123.45,
                'created_at' => Carbon::now()->addSecond(1),
            ],
            [
                'stock_symbol' => 'AMZN.US',
                'stock_name' => 'AMAZON',
                'close_price' => 3000.00,
                'created_at' => Carbon::now(),
            ],
        ]);

        $jwtToken = $this->getJwtToken([
            'email' => $email,
            'password' => $password
        ]);
        $this->assertNotEmpty($jwtToken, "Should have received a JWT token.");

        $request = $this->createRequest('GET', '/history');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode(), "Should return 200 OK.");
        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'), "Content-Type should be application/json.");

        $this->assertIsArray($body);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('pagination', $body);

        $this->assertCount(3, $body['data'], "Should return 3 stock quote logs in 'data'.");

        $this->assertEquals('GOOG.US', $body['data'][0]['symbol']);
        $this->assertEquals('ALPHABET', $body['data'][0]['name']);
        $this->assertEquals('150.45', $body['data'][0]['close']);

        $this->assertEquals('AAPL.US', $body['data'][1]['symbol']);
        $this->assertEquals('APPLE', $body['data'][1]['name']);
        $this->assertEquals('123.45', $body['data'][1]['close']);

        $this->assertEquals('AMZN.US', $body['data'][2]['symbol']);
        $this->assertEquals('AMAZON', $body['data'][2]['name']);
        $this->assertEquals('3000.00', $body['data'][2]['close']);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $body['data'][0]['date']);

        $this->assertEquals(3, $body['pagination']['total_items']);
        $this->assertEquals(1, $body['pagination']['total_pages']);
        $this->assertEquals(1, $body['pagination']['current_page']);
        $this->assertEquals(10, $body['pagination']['items_per_page']);
    }

    public function testGetHistorySuccessWithNoData(): void
    {
        $email = 'user_without_history@example.com';
        $password = 'nohistory123';
        $this->createTestUser($email, $password);

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken, "Should have received a JWT token.");

        $request = $this->createRequest('GET', '/history');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode(), "Should return 200 OK.");
        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'), "Content-Type should be application/json.");
        $this->assertIsArray($body['data']);
        $this->assertEmpty($body['data']);

        $this->assertArrayHasKey('pagination', $body);
        $this->assertEquals(0, $body['pagination']['total_items']);
        $this->assertEquals(0, $body['pagination']['total_pages']);
        $this->assertEquals(1, $body['pagination']['current_page']);
        $this->assertEquals(10, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryFailsWithoutToken()
    {
        $request = $this->createRequest('GET', '/history');

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('401 Unauthorized', $body['message']);
    }

    public function testGetHistoryFailsWithInvalidToken()
    {
        $headers = ['HTTP_ACCEPT' => 'application/json', 'Authorization' => 'Bearer invalid_token'];
        $request = $this->createRequest('GET', '/history', $headers);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('401 Unauthorized', $body['message']);
    }

    public function testGetHistoryPaginationFirstPage(): void
    {
        $email = 'user_for_first_page@example.com';
        $password = 'firstpage123';
        $this->createTestUser($email, $password);
        /** @var User $user */
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        for ($i = 1; $i <= 15; $i++) {
            $this->createStockQuoteLogs($user->id, [
                [
                    'stock_symbol' => 'STOCK' . $i . '.US',
                    'close_price' => 100.00 + $i,
                    'created_at' => Carbon::now()->addMinutes($i),
                ],
            ]);
        }

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=5&page=1');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(5, $body['data']);
        // 12 items / 5 per page = 2 full pages + 2 in the last
        // Pagina 1: STOCK12, STOCK11, STOCK10, STOCK9, STOCK8
        // Pagina 2: STOCK7, STOCK6, STOCK5, STOCK4, STOCK3
        // Pagina 3: STOCK2, STOCK1
        $this->assertEquals('STOCK15.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOCK11.US', $body['data'][4]['symbol']);

        $this->assertEquals(15, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(1, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryPaginationMiddlePage(): void
    {
        $email = 'user_for_middle_page@example.com';
        $password = 'middlepage123';
        $this->createTestUser($email, $password);
        /** @var User $user */
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        for ($i = 1; $i <= 15; $i++) {
            $this->createStockQuoteLogs($user->id, [
                ['stock_symbol' => 'STOCK' . $i . '.US', 'created_at' => Carbon::now()->addMinutes($i)],
            ]);
        }

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=5&page=2');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(5, $body['data']);
        // 12 items / 5 per page = 2 full pages + 2 in the last
        // Pagina 1: STOCK12, STOCK11, STOCK10, STOCK9, STOCK8
        // Pagina 2: STOCK7, STOCK6, STOCK5, STOCK4, STOCK3
        // Pagina 3: STOCK2, STOCK1
        $this->assertEquals('STOCK10.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOCK6.US', $body['data'][4]['symbol']);

        $this->assertEquals(15, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(2, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }


    public function testGetHistoryPaginationLastPage(): void
    {
        $email = 'user_for_last_page@example.com';
        $password = 'lastpage123';
        $this->createTestUser($email, $password);
        /** @var User $user */
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        for ($i = 1; $i <= 12; $i++) {
            $this->createStockQuoteLogs($user->id, [
                ['stock_symbol' => 'STOCK' . $i . '.US', 'created_at' => Carbon::now()->addMinutes($i)],
            ]);
        }

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=5&page=3');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(2, $body['data']);
        // 12 items / 5 per page = 2 full pages + 2 in the last
        // Pagina 1: STOCK12, STOCK11, STOCK10, STOCK9, STOCK8
        // Pagina 2: STOCK7, STOCK6, STOCK5, STOCK4, STOCK3
        // Pagina 3: STOCK2, STOCK1
        $this->assertEquals('STOCK2.US', $body['data'][0]['symbol']);
        $this->assertEquals('STOCK1.US', $body['data'][1]['symbol']);

        $this->assertEquals(12, $body['pagination']['total_items']);
        $this->assertEquals(3, $body['pagination']['total_pages']);
        $this->assertEquals(3, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryPaginationNonExistentPage(): void
    {
        $email = 'user_for_nonexistent_page@example.com';
        $password = 'nonexistent123';
        $this->createTestUser($email, $password);
        /** @var User $user */
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        for ($i = 1; $i <= 5; $i++) {
            $this->createStockQuoteLogs($user->id, [
                ['stock_symbol' => 'ITEM' . $i . '.US', 'created_at' => Carbon::now()->addMinutes($i)],
            ]);
        }

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=5&page=20');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEmpty($body['data']);

        $this->assertEquals(5, $body['pagination']['total_items']);
        $this->assertEquals(1, $body['pagination']['total_pages']);
        $this->assertEquals(20, $body['pagination']['current_page']);
        $this->assertEquals(5, $body['pagination']['items_per_page']);
    }

    public function testGetHistoryFailsWithInvalidLimit(): void
    {
        $email = 'user_invalid_limit@example.com';
        $password = 'invalid123';
        $this->createTestUser($email, $password);

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=0&page=1');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('400 Bad Request', $body['message']);
    }

    public function testGetHistoryFailsWithInvalidPage(): void
    {
        $email = 'user_invalid_page@example.com';
        $password = 'invalid123';
        $this->createTestUser($email, $password);

        $jwtToken = $this->getJwtToken(['email' => $email, 'password' => $password]);
        $this->assertNotEmpty($jwtToken);

        $request = $this->createRequest('GET', '/history?limit=10&page=0');
        $request = $request->withHeader('Authorization', 'Bearer ' . $jwtToken);

        $response = $this->app->handle($request);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertArrayHasKey('message', $body);
        $this->assertEquals('400 Bad Request', $body['message']);
    }
}