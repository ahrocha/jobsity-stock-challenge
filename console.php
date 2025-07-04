#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use DI\ContainerBuilder;
use Symfony\Component\Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

$containerBuilder = new ContainerBuilder();

$settings = require __DIR__ . '/config/settings.php';

$capsule = new Capsule;
$capsule->addConnection($settings['db']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

$dependencies = require __DIR__ . '/app/services.php';
$dependencies($containerBuilder);

$container = $containerBuilder->build();

// CLI commands map
$commands = [
    'consume:email' => \App\Console\StockQuoteEmailConsumerCommand::class,
];

$cmd = $argv[1] ?? null;

if (!$cmd || !isset($commands[$cmd])) {
    echo "Usage: php console.php <command>\n\nAvailable commands:\n";
    foreach (array_keys($commands) as $name) {
        echo "  - $name\n";
    }
    exit(1);
}

$handler = $container->get($commands[$cmd]);
$handler();
