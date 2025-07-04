<?php

declare(strict_types=1);
echo dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/autoload.php';

use DI\ContainerBuilder;
use App\Domain\MessageBroker\Consumer\StockQuoteEmailConsumer;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Symfony\Component\Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/../.env');

$containerBuilder = new ContainerBuilder();

// Import configurations
$settings = require __DIR__ . '/../config/settings.php';

$capsule = new Capsule;
$capsule->addConnection($settings['db']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

$dependencies = require dirname(__DIR__) . '/app/services.php';
$dependencies($containerBuilder);
$container = $containerBuilder->build();

/** @var AMQPStreamConnection $connection */
$connection = null;
try {
    /** @var StockQuoteEmailConsumer $consumer */
    $consumer = $container->get(StockQuoteEmailConsumer::class);
    $consumer->startConsuming();
} catch (\Throwable $e) {
    error_log("Consumer application failed: " . $e->getMessage());
    echo "Consumer application failed. Check logs for details.\n";
    exit(1);
} finally {
    if ($container->has(AMQPStreamConnection::class)) {
        $connection = $container->get(AMQPStreamConnection::class);
        if ($connection->isConnected()) {
            $connection->close();
        }
    }
}
