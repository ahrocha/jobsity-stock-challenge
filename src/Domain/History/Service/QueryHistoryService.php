<?php

declare(strict_types=1);

namespace App\Domain\History\Service;

use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Model\User;

final class QueryHistoryService
{
    private StockQuoteLogRepository $stockQuoteLogRepository;

    public function __construct(StockQuoteLogRepository $stockQuoteLogRepository)
    {
        $this->stockQuoteLogRepository = $stockQuoteLogRepository;
    }

    /**
     * @param User $user
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function getPaginatedHistoryForUser(User $user, int $page, int $limit): array
    {
        $offset = ($page - 1) * $limit;

        $logs = $this->stockQuoteLogRepository->findLogsByUserIdOrderedByDate($user->id, $limit, $offset);

        $totalItems = $this->stockQuoteLogRepository->countLogsByUserId($user->id);
        $totalPages = (int) ceil($totalItems / $limit);

        $formatPrice = function (?float $price): string {
            return $price !== null ? number_format($price, 2, '.', '') : 'N/A';
        };
        $formattedHistory = [];
        foreach ($logs as $log) {
            $formattedHistory[] = [
                'date' => $log->created_at->format('Y-m-d\TH:i:s\Z'),
                'name' => $log->stock_name ?? 'N/A',
                'symbol' => $log->stock_symbol,
                'open' => $formatPrice($log->open_price),
                'high' => $formatPrice($log->high_price),
                'low' => $formatPrice($log->low_price),
                'close' => $formatPrice($log->close_price),
            ];
        }

        return [
            'data' => $formattedHistory,
            'pagination' => [
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
                'current_page' => $page,
                'items_per_page' => $limit,
                'has_next_page' => ($page < $totalPages),
                'has_previous_page' => ($page > 1),
            ],
        ];
    }
}
