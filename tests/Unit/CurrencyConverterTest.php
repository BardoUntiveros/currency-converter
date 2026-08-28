<?php

namespace Tests\Unit;

use App\Contracts\ExchangeRateProvider;
use App\Data\RateQuote;
use App\Services\CurrencyConverter;
use PHPUnit\Framework\TestCase;

class CurrencyConverterTest extends TestCase
{
    public function test_it_rounds_currency_values_to_two_decimal_places(): void
    {
        $provider = new class implements ExchangeRateProvider
        {
            public function quote(string $baseCurrency, string $targetCurrency): RateQuote
            {
                return new RateQuote('1');
            }
        };

        $result = (new CurrencyConverter($provider))->convert('10.005', 'EUR');

        $this->assertSame('10.01', $result['amount']);
        $this->assertSame('10.01', $result['converted_amount']);
        $this->assertSame('USD', $result['base_currency']);
        $this->assertSame('EUR', $result['target_currency']);
    }
}
