# Snellum Backend

A dependency-free REST API built with native PHP 8.2+. The server's existing GitHub webhook can deploy the repository to the production document root.

## Local development

Requirement: PHP 8.2+.

```powershell
php -S 127.0.0.1:8080 -t public public/index.php
```

The local server listens on `http://127.0.0.1:8080`.

## Production deployment

Configure the existing webhook to deploy the selected branch into the site's document root (commonly `public_html`). The repository root contains the production `index.php`; do not deploy it into a nested directory unless that directory is configured as the document root.

The host needs PHP 8.2+ and the cURL extension; Composer and `vendor/` are not needed. Set the document root to the repository root so `index.php` and `.htaccess` are active. The included `.htaccess` routes API paths to `index.php` on Apache/LiteSpeed. If overrides or rewrite rules are disabled by the host, enable them in the hosting settings or ask the host to enable them.

## API

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/` | Production health check; returns API health and the current UTC timestamp |
| `GET` | `/api/v1/health` | Versioned health check; routed to the PHP front controller by `.htaccess` |
| `GET` | `/api/v1/paychangu/mobile-money` | Returns the mobile-money operators from PayChangu |
| `POST` | `/api/v1/paychangu/mobile-money/payments/initialize` | Initializes a PayChangu mobile-money charge |

### Production URLs

Use either URL after deploying the updated `.htaccess`:

- **Production health check:** `https://snellum-api.last-minute-mw.online/`
- **Versioned health check:** `https://snellum-api.last-minute-mw.online/api/v1/health`

Both return:
```json
{
  "status": "ok",
  "timestamp": "2026-12-27T14:00:00+00:00"
}
```

For local development, both `http://127.0.0.1:8080/` and `http://127.0.0.1:8080/api/v1/health` return the health response.

### PayChangu mobile-money operators

- **Production:** `https://snellum-api.last-minute-mw.online/api/v1/paychangu/mobile-money`
- **Local:** `http://127.0.0.1:8080/api/v1/paychangu/mobile-money`

Send a `GET` request. The API forwards the JSON response and HTTP status from `https://api.paychangu.com/mobile-money`. This endpoint uses PHP's cURL extension and does not require Composer packages.

The response contains a `status`, `message`, and `data` array of operators. Each operator includes PayChangu's identifiers, name, short code, and supported capabilities.

### Initialize a mobile-money payment

- **Production:** `https://snellum-api.last-minute-mw.online/api/v1/paychangu/mobile-money/payments/initialize`
- **Local:** `http://127.0.0.1:8080/api/v1/paychangu/mobile-money/payments/initialize`

Send a `POST` request with `Content-Type: application/json`. `mobile`, `mobile_money_operator_ref_id`, a positive `amount`, and a unique `charge_id` are required. Reuse the same `charge_id` when retrying the same payment; use a new one for a new payment. `email`, `first_name`, and `last_name` are optional.

Also send `Authorization: Bearer <PAYCHANGU_PAYMENT_API_TOKEN>` from your trusted backend. Requests without the configured token receive HTTP 401.

```json
{
  "mobile": "0991234567",
  "mobile_money_operator_ref_id": "20be6c20-adeb-4b5b-a7ba-0769820df4fb",
  "amount": "1000",
  "charge_id": "order_20261228_0001",
  "email": "customer@example.com",
  "first_name": "Amina",
  "last_name": "Phiri"
}
```

#### Shared-host secret file

Create a file named `.env` in the project root, beside `index.php`. You can copy `.env.example` and replace its two secret values:

```dotenv
PAYCHANGU_SECRET_KEY="your_rotated_paychangu_secret_key"
PAYCHANGU_PAYMENT_API_TOKEN="your_separate_random_token"
```

Generate a random token with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` or a trusted password generator. The `.env` file is ignored by Git and direct web access to dotfiles is blocked by `.htaccess`. Do not commit it, and do not put either secret in browser code. Send `Authorization: Bearer <PAYCHANGU_PAYMENT_API_TOKEN>` only from a trusted server.

The endpoint forwards PayChangu's response and status; a successful initialization is pending customer authorization, so verify the charge or handle PayChangu webhooks before treating an order as paid. See PayChangu's [Direct Charge](https://developer.paychangu.com/reference/charge-mobile-money.md) and [API key](https://developer.paychangu.com/docs/api-keys.md) documentation.

The bearer key in the supplied example should be revoked and replaced if it is a real key. Use a PayChangu test key for integration testing; this endpoint initiates a payment when called with valid input.

## Project layout

```text
public/          Local development document root and front controller
index.php        Hosted document-root front controller
```
