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

The host needs PHP 8.2+ only; Composer and `vendor/` are not needed. Set the document root to the repository root so its `index.php` and `.htaccess` are used. Enable Apache/LiteSpeed rewrite rules and `.htaccess` overrides so API paths reach the front controller. For Nginx or another server, configure equivalent routing and deny rules.

## API

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/` | Recommended production health check; returns API health and the current UTC timestamp |
| `GET` | `/api/v1/health` | Versioned health endpoint; returns the same response when allowed by the host |

### Production URLs

Use the domain root for the health check. This shared host may forbid direct requests to the versioned health path, but the root URL runs the same health check:

- **Recommended health check:** `https://snellum-api.last-minute-mw.online/`
- **Versioned health endpoint:** `https://snellum-api.last-minute-mw.online/api/v1/health` (use only if the host allows it)

Both successful URLs return:
```json
{
  "status": "ok",
  "timestamp": "2026-12-27T14:00:00+00:00"
}
```

For local development, both `http://127.0.0.1:8080/` and `http://127.0.0.1:8080/api/v1/health` return the health response.

## Project layout

```text
public/          Local development document root and front controller
index.php        Hosted document-root front controller
```
