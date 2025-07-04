<?php

declare(strict_types=1);

namespace App\Domain\Stock\DTO;

final class StockQuote
{
    public function __construct(
        public string $name,
        public string $symbol,
        public ?float $open,
        public ?float $high,
        public ?float $low,
        public ?float $close,
    ) {
    }

    public function toArray(): array
    {
        $formatPrice = fn (?float $price): string => $price !== null ? number_format($price, 2, '.', '') : 'N/A';

        return [
            'name' => $this->name,
            'symbol' => $this->symbol,
            'open' => $formatPrice($this->open),
            'high' => $formatPrice($this->high),
            'low' => $formatPrice($this->low),
            'close' => $formatPrice($this->close),
        ];
    }
}
