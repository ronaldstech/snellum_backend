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

## Project layout

```text
public/          Local development document root and front controller
index.php        Hosted document-root front controller
```
