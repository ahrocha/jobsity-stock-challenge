<?php

declare(strict_types=1);

namespace App\Domain\Stock\Repository;

use App\Model\StockQuoteLog;
use App\Model\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

final class StockQuoteLogRepository
{
    /**
     * @param User
     * @param array
     * @return StockQuoteLog
     */
    public function saveLog(User $user, array $quoteData): StockQuoteLog
    {
        return StockQuoteLog::create([
            'user_id' => $user->id,
            'stock_symbol' => $quoteData['symbol'],
            'stock_name' => $quoteData['name'] ?? null,
            'open_price' => $quoteData['open'] ?? null,
            'high_price' => $quoteData['high'] ?? null,
            'low_price' => $quoteData['low'] ?? null,
            'close_price' => $quoteData['close'] ?? null,
            'queried_at' => Carbon::now(),
        ]);
    }

    public function findLogsByUserIdOrderedByDate(int $userId): Collection
    {
        return StockQuoteLog::where('user_id', $userId)
                            ->orderBy('created_at', 'desc')
                            ->get();
    }
}
