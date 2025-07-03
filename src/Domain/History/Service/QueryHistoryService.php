<?php

declare(strict_types=1);

namespace App\Domain\History\Service;

use App\Model\User;
use App\Domain\Stock\Repository\StockQuoteLogRepository;

final class QueryHistoryService
{
    private StockQuoteLogRepository $stockQuoteLogRepository;

    public function __construct(StockQuoteLogRepository $stockQuoteLogRepository)
    {
        $this->stockQuoteLogRepository = $stockQuoteLogRepository;
    }

    /**
     * @param User $user The user for whom to retrieve the history.
     * @return array Array list of stock quote history for the user.
     */
    public function getHistoryForUser(User $user): array
    {
        $logs = $this->stockQuoteLogRepository->findLogsByUserIdOrderedByDate($user->id);

        $formattedHistory = [];
        foreach ($logs as $log) {
            $formattedHistory[] = [
                'date' => $log->created_at->format('Y-m-d\TH:i:s\Z'),
                'name' => $log->stock_name ?? 'N/A',
                'symbol' => $log->stock_symbol,
                'open' => (string)($log->open_price ?? 'N/A'),
                'high' => (string)($log->high_price ?? 'N/A'),
                'low' => (string)($log->low_price ?? 'N/A'),
                'close' => (string)($log->close_price ?? 'N/A'),
            ];
        }

        return $formattedHistory;
    }
}
