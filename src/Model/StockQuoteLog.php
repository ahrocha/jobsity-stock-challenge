<?php

declare(strict_types=1);

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $stock_symbol
 * @property string $stock_name
 * @property float|null $open_price
 * @property float|null $high_price
 * @property float|null $low_price
 * @property float|null $close_price
 * @property \Illuminate\Support\Carbon|null $queried_at
 */
final class StockQuoteLog extends Model
{
    protected $table = 'stock_quote_logs';

    protected $fillable = [
        'user_id',
        'stock_symbol',
        'stock_name',
        'open_price',
        'high_price',
        'low_price',
        'close_price',
        'queried_at',
    ];

    protected $casts = [
        'open_price' => 'float',
        'high_price' => 'float',
        'low_price' => 'float',
        'close_price' => 'float',
    ];

    public $timestamps = true;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
