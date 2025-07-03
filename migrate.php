<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

$settings = require __DIR__ . '/config/settings.php';

$capsule = new Capsule;
$capsule->addConnection($settings['db']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

foreach (glob(__DIR__ . '/database/migrations/*.php') as $file) {
    require $file;
    echo "Execute: " . basename($file) . PHP_EOL;
}
