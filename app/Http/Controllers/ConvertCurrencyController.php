<?php

namespace App\Http\Controllers;

use App\Exceptions\ExchangeRateUnavailableException;
use App\Exceptions\UnsupportedCurrencyException;
use App\Http\Requests\ConvertCurrencyRequest;
use App\Services\CurrencyConverter;
use Illuminate\Http\JsonResponse;

class ConvertCurrencyController extends Controller
{
    public function __invoke(ConvertCurrencyRequest $request, CurrencyConverter $converter): JsonResponse
    {
        try {
            $result = $converter->convert(
                (string) $request->validated('amount'),
                $request->validated('currency'),
            );
        } catch (UnsupportedCurrencyException $exception) {
            return $this->error('unsupported_currency', $exception->getMessage(), 422);
        } catch (ExchangeRateUnavailableException $exception) {
            return $this->error('exchange_rate_unavailable', $exception->getMessage(), 503);
        }

        return response()->json(['data' => $result]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }
}
