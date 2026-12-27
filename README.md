# Snellum Backend

A REST API starter built with PHP 8.2+, Slim 4, and Composer. The server's existing GitHub webhook can deploy the repository to the production document root.

## Local development

Requirements: PHP 8.2+ and Composer 2.

```powershell
Copy-Item .env.example .env
composer install
composer serve
```

The local server listens on `http://127.0.0.1:8080`.

## Production deployment

Configure the existing webhook to deploy the selected branch into the site's document root (commonly `public_html`). The repository root contains the production `index.php`; do not deploy it into a nested directory unless that directory is configured as the document root.

Production requirements:

- PHP 8.2+ and Composer 2 available on the server.
- After each webhook checkout/update, run this post-deploy command from the project root so `vendor/` matches the checked-out code:

  ```sh
  composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
  ```

- Create a server-side `.env` in the project root (do not commit it), and set production values:

  ```dotenv
  APP_NAME="Snellum API"
  APP_ENV=production
  APP_DEBUG=false
  APP_URL=https://your-domain.com
  ```

- Use HTTPS and Apache with `mod_rewrite` and `.htaccess` overrides enabled. The included `.htaccess` routes API requests and blocks direct access to source/configuration directories. For Nginx or another server, configure equivalent routing and deny rules.

The app loads `.env` at startup, and Git ignores it. Confirm your webhook does not remove server-managed files such as `.env` when synchronizing the repository.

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

For local development, the health check is `http://127.0.0.1:8080/api/v1/health`.

## Configuration

Copy `.env.example` to `.env` for local configuration. On production, create `.env` directly on the server and keep `APP_DEBUG=false`.

## Project layout

```text
bootstrap/       Application bootstrap and middleware
config/          Environment-backed configuration
public/          Local development document root and front controller
src/Controller/  HTTP controllers
storage/logs/    Runtime log directory
index.php        Hosted document-root front controller
```
