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
| `GET` | `/api/v1/health` | Returns API health and the current UTC timestamp |

### Endpoint URLs

Replace `your-domain.com` with the domain configured for your server:

- **API base URL:** `https://your-domain.com/api/v1`
- **Health check:** `https://your-domain.com/api/v1/health`

The health endpoint responds with JSON similar to:

```json
{
  "status": "ok",
  "timestamp": "2026-12-27T14:00:00+00:00"
}
```

The site root returns a small JSON status response. For local development, the health check is `http://127.0.0.1:8080/api/v1/health`.

## Project layout

```text
public/          Local development document root and front controller
index.php        Hosted document-root front controller
```
