<?php

namespace App\Data;

final readonly class RateQuote
{
    public function __construct(
        public string $rate,
        public ?int $updatedAt = null,
    ) {}
}
