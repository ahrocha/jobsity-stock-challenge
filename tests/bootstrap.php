<?php

use Illuminate\Database\Capsule\Manager as Capsule;

require __DIR__ . '/../vendor/autoload.php';

$capsule = new Capsule;

$capsule->addConnection([
    'driver' => 'sqlite',
    'database' => ':memory:',
    'prefix' => '',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();

foreach (glob(__DIR__ . '/../database/migrations/*.php') as $file) {
    require $file;
    echo "Migration executed: " . basename($file) . PHP_EOL;
}