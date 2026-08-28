<?php

namespace App\Services;

use App\Contracts\ExchangeRateProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class CurrencyConverter
{
    public function __construct(
        private readonly ExchangeRateProvider $provider,
    ) {}

    public function convert(string $amount, string $targetCurrency): array
    {
        $baseCurrency = 'USD';
        $quote = $this->provider->quote($baseCurrency, $targetCurrency);
        $sourceAmount = BigDecimal::of($amount);
        $normalizedAmount = $sourceAmount->toScale(2, RoundingMode::HalfUp);
        $rate = BigDecimal::of($quote->rate);
        $convertedAmount = $sourceAmount
            ->multipliedBy($rate)
            ->toScale(2, RoundingMode::HalfUp);

        return [
            'amount' => (string) $normalizedAmount,
            'base_currency' => $baseCurrency,
            'target_currency' => $targetCurrency,
            'exchange_rate' => (string) $rate,
            'converted_amount' => (string) $convertedAmount,
            'rate_updated_at' => $quote->updatedAt,
        ];
    }
}
