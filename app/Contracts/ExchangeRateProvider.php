<?php

namespace App\Contracts;

use App\Data\RateQuote;

interface ExchangeRateProvider
{
    public function quote(string $baseCurrency, string $targetCurrency): RateQuote;
}
