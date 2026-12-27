# Snellum Backend

A lightweight REST API starter built with PHP 8.2+, Slim 4, and Composer.

## Requirements

- PHP 8.2 or newer
- Composer 2

## Getting started

From the project directory:

```powershell
Copy-Item .env.example .env
composer install
composer serve
```

The local server listens on `http://127.0.0.1:8080`.

## API

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Returns API health and the current UTC timestamp |

## Configuration

Copy `.env.example` to `.env` and set values for the current environment. Keep `.env` out of version control. Error details are hidden unless `APP_DEBUG=true`.

## Project layout

```text
bootstrap/       Application bootstrap and middleware
config/          Environment-backed configuration
public/          Web server document root and front controller
src/Controller/  HTTP controllers
storage/logs/    Runtime log directory
```

For deployment, point the web server document root at `public/`; do not expose the project root.
