<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConvertCurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.exchange_rate.base_url' => 'https://rates.test/v6',
            'services.exchange_rate.key' => 'test-key',
        ]);
    }

    public function test_it_converts_usd_to_the_requested_currency(): void
    {
        Http::fake([
            'https://rates.test/v6/test-key/latest/USD' => Http::response([
                'result' => 'success',
                'time_last_update_unix' => 1_788_153_600,
                'conversion_rates' => ['PEN' => 3.75],
            ]),
        ]);

        $this->getJson('/convert?amount=12.50&currency=pen')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'amount' => '12.50',
                    'base_currency' => 'USD',
                    'target_currency' => 'PEN',
                    'exchange_rate' => '3.75',
                    'converted_amount' => '46.88',
                    'rate_updated_at' => 1_788_153_600,
                ],
            ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://rates.test/v6/test-key/latest/USD');
    }

    #[DataProvider('invalidRequests')]
    public function test_it_rejects_invalid_input(array $query): void
    {
        Http::fake();

        $this->getJson('/convert?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_error');

        Http::assertNothingSent();
    }

    public static function invalidRequests(): array
    {
        return [
            'missing amount' => [['currency' => 'PEN']],
            'non-numeric amount' => [['amount' => 'ten', 'currency' => 'PEN']],
            'zero amount' => [['amount' => '0', 'currency' => 'PEN']],
            'negative amount' => [['amount' => '-1', 'currency' => 'PEN']],
            'amount over limit' => [['amount' => '1000001', 'currency' => 'PEN']],
            'missing currency' => [['amount' => '10']],
            'invalid currency length' => [['amount' => '10', 'currency' => 'PESO']],
            'invalid currency characters' => [['amount' => '10', 'currency' => 'P3N']],
        ];
    }

    public function test_it_rejects_an_unsupported_currency(): void
    {
        Http::fake([
            '*' => Http::response([
                'result' => 'success',
                'conversion_rates' => ['PHP' => 57.18],
            ]),
        ]);

        $this->getJson('/convert?amount=10&currency=PHL')
            ->assertUnprocessable()
            ->assertExactJson([
                'error' => [
                    'code' => 'unsupported_currency',
                    'message' => 'The currency PHL is not supported.',
                ],
            ]);
    }

    public function test_it_returns_a_service_error_when_the_provider_rejects_the_request(): void
    {
        Http::fake([
            '*' => Http::response(['result' => 'error', 'error-type' => 'quota-reached'], 403),
        ]);

        $this->getJson('/convert?amount=10&currency=PEN')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'exchange_rate_unavailable');
    }

    public function test_it_returns_a_service_error_when_the_provider_cannot_be_reached(): void
    {
        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        $this->getJson('/convert?amount=10&currency=PEN')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'exchange_rate_unavailable');
    }
}
