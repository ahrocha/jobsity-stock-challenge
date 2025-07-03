<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

if (!Capsule::schema()->hasTable('stock_quote_logs')) {
    Capsule::schema()->create('stock_quote_logs', function (Blueprint $table) {
        $table->increments('id');
        $table->unsignedInteger('user_id');
        $table->string('stock_symbol', 10);
        $table->string('stock_name')->nullable();
        $table->decimal('open_price', 10, 2)->nullable();
        $table->decimal('high_price', 10, 2)->nullable();
        $table->decimal('low_price', 10, 2)->nullable();
        $table->decimal('close_price', 10, 2)->nullable();

        $table->timestamp('queried_at')->useCurrent();

        $table->timestamps();

        $table->foreign('user_id')
              ->references('id')
              ->on('users')
              ->onDelete('cascade');
    });
}
