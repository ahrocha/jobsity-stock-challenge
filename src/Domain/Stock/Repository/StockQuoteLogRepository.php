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
        $normalize = fn ($value) => ($value === 'N/A' || $value === null) ? null : $value;

        return StockQuoteLog::create([
            'user_id' => $user->id,
            'stock_symbol' => $quoteData['symbol'],
            'stock_name' => $quoteData['name'] ?? null,
            'open_price' => $normalize($quoteData['open'] ?? null),
            'high_price' => $normalize($quoteData['high'] ?? null),
            'low_price' => $normalize($quoteData['low'] ?? null),
            'close_price' => $normalize($quoteData['close'] ?? null),
            'queried_at' => Carbon::now(),
        ]);
    }

    public function findLogsByUserIdOrderedByDate(int $userId, int $limit, int $offset = 0): Collection
    {
        return StockQuoteLog::where('user_id', $userId)
                            ->orderBy('created_at', 'desc')
                            ->limit($limit)
                            ->offset($offset)
                            ->get();
    }

    /**
     * @param int $userId
     * @return int
     */
    public function countLogsByUserId(int $userId): int
    {
        return StockQuoteLog::where('user_id', $userId)->count();
    }
}
