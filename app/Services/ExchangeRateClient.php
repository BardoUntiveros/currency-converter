<?php

namespace App\Services;

use App\Contracts\ExchangeRateProvider;
use App\Data\RateQuote;
use App\Exceptions\ExchangeRateUnavailableException;
use App\Exceptions\UnsupportedCurrencyException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ExchangeRateClient implements ExchangeRateProvider
{
    public function quote(string $baseCurrency, string $targetCurrency): RateQuote
    {
        $baseUrl = rtrim((string) config('services.exchange_rate.base_url'), '/');
        $apiKey = (string) config('services.exchange_rate.key');

        if ($apiKey === '') {
            throw new ExchangeRateUnavailableException('The exchange rate service is not configured.');
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->get("{$baseUrl}/{$apiKey}/latest/{$baseCurrency}");
        } catch (ConnectionException $exception) {
            throw new ExchangeRateUnavailableException('The exchange rate service is unavailable.', previous: $exception);
        }

        if (! $response->successful() || $response->json('result') !== 'success') {
            throw new ExchangeRateUnavailableException('The exchange rate service is unavailable.');
        }

        $rate = $response->json("conversion_rates.{$targetCurrency}");

        if ($rate === null) {
            throw new UnsupportedCurrencyException("The currency {$targetCurrency} is not supported.");
        }

        if (! is_numeric($rate)) {
            throw new ExchangeRateUnavailableException('The exchange rate service returned an invalid rate.');
        }

        return new RateQuote(
            rate: (string) $rate,
            updatedAt: $this->integerOrNull($response->json('time_last_update_unix')),
        );
    }

    private function integerOrNull(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
