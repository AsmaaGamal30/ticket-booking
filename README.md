# Ticket Booking

A Laravel API for booking event seats. A user holds a seat for 15 minutes, pays to confirm it, and can cancel for a refund. Holds that are not paid for in time are released automatically.

Payments use a fake gateway, so no money is moved.

## Requirements

- PHP 8.3 or later and Composer
- Node.js and npm
- SQLite (the default) or PostgreSQL. The migrations use partial unique indexes, which MySQL does not support.

## Setup

```bash
composer setup
php artisan db:seed
```

Seeding creates a test user (`test@example.com`) and one event with 50 seats. When `APP_ENV=local`, it also prints an API token for that user. Seeding again replaces the token.

## Running

Run each of these in its own terminal:

```bash
php artisan serve
php artisan queue:work      # sends confirmations and refunds
php artisan schedule:work   # releases expired holds every minute
```

With the default `MAIL_MAILER=log`, confirmation emails are written to the application log.

## API

Every endpoint needs a Sanctum token. Send these headers:

```
Authorization: Bearer <token>
Accept: application/json
```

| Method | Path | Body | Description |
| --- | --- | --- | --- |
| `GET` | `/api/user` | | Get the current user |
| `POST` | `/api/events/{event}/bookings` | `seat_id` | Hold a seat |
| `POST` | `/api/bookings/{booking}/payments` | `payment_token`, `idempotency_key` | Pay for a held seat |
| `DELETE` | `/api/bookings/{booking}` | | Cancel a booking |

Users can only pay for or cancel their own bookings.

### Example

```bash
curl -X POST http://localhost:8000/api/events/1/bookings \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -d seat_id=1

curl -X POST http://localhost:8000/api/bookings/1/payments \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -d payment_token=tok_valid \
  -d idempotency_key=3f0c7a52-6a4e-4c5b-9d5e-1b2f8c7d9a10
```

### Payments

- `idempotency_key` must be a UUID. Reuse the same key to retry a request without paying twice, and use a new key to try again after a declined payment.
- The fake gateway declines the token `tok_declined` and accepts any other.

### Error responses

| Status | Meaning |
| --- | --- |
| `401` | The token is missing or invalid |
| `402` | The payment was declined |
| `403` | The booking belongs to another user |
| `404` | The event, seat or booking was not found |
| `409` | The seat is taken, the booking can no longer be paid for or cancelled, a payment is already in progress, or the idempotency key was used for another booking |
| `422` | The request body is invalid |

## Using a real payment provider

Implement `App\Services\PaymentGateway` and bind your class in `App\Providers\AppServiceProvider`.

## Tests

```bash
composer test
```
