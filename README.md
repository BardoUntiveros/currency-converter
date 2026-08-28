# Currency Conversion API

A small Laravel API that converts a USD installment amount to a requested ISO 4217 currency. It is designed to be called from a Landbot Webhook block.

## Requirements

- PHP 8.4
- Composer 2
- An [ExchangeRate-API](https://www.exchangerate-api.com/) key

Docker can be used instead of a local PHP installation.

## Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
```

Set `EXCHANGE_RATE_API_KEY` in `.env`, then start the API:

```bash
php artisan serve
```

The API is available at `http://localhost:8000` and its health endpoint is `http://localhost:8000/up`.

## Docker

Prepare the application files once:

```bash
cp .env.example .env
docker run --rm --volume "$PWD:/app" --workdir /app composer:2 install
docker run --rm --volume "$PWD:/app" --workdir /app --entrypoint php composer:2 artisan key:generate
```

Add the exchange-rate key to `.env`, then run:

```bash
docker compose up --build
```

## API

```http
GET /convert?amount=149.99&currency=PEN
Accept: application/json
```

Successful response:

```json
{
  "data": {
    "amount": "149.99",
    "base_currency": "USD",
    "target_currency": "PEN",
    "exchange_rate": "3.75",
    "converted_amount": "562.46",
    "rate_updated_at": 1788153600
  }
}
```

Error response:

```json
{
  "error": {
    "code": "validation_error",
    "message": "The amount must be greater than zero."
  }
}
```

The endpoint accepts positive amounts up to `1000000`. Currency codes are normalized to uppercase and must contain exactly three letters. The Philippine peso code is `PHP`, not `PHL`.

The full contract is in [`docs/openapi.yaml`](docs/openapi.yaml).

## Landbot flow

1. Ask for the USD installment amount and save it as `amount`.
2. Ask for the target currency and save its ISO code as `currency`.
3. Add a Webhook block with method `GET` and the public `/convert` URL.
4. Add `amount` and `currency` as query parameters using the two Landbot variables.
5. Save `data.converted_amount`, `data.target_currency`, and `data.exchange_rate` from the response.
6. Show the converted amount and rate in the final message.
7. Route non-success responses to a short retry message.

A public HTTPS deployment is required before Landbot can call the API. No Landbot API key is needed for this flow.

## Design

- The request object owns input normalization and validation.
- The converter owns decimal-safe calculation and output formatting.
- The provider contract keeps external API details outside business logic.
- The provider client applies short connection and request timeouts.
- Controllers only coordinate the use case and HTTP response.
- Errors use one predictable JSON shape for Landbot branches.

The application has no database, authentication, queue, or cache because none is required for the assessment. For production use, the next additions would be request authentication, rate limiting, short-lived exchange-rate caching, structured request IDs, provider latency and failure metrics, and secrets management.

## Tests

```bash
composer check
```

The suite covers conversion and rounding, input normalization, invalid input, unsupported currencies, upstream failures, and connection failures. External requests are faked.
