# Copilot Instructions for ServiceLa

These instructions guide AI coding agents to work productively in this Symfony 8 project.

## Architecture Overview
- Symfony 8 app using Doctrine ORM 3 and PostgreSQL.
- Controllers use PHP 8 attributes for routes; see `config/routes.yaml` with `type: attribute` and controllers under `src/Controller/`.
- Business domain modeled via entities in `src/Entity/` (e.g. `Provider`, `Client`, `Booking`, `Zone`, `Category`). Enums like `BookingStatus` live in `src/Enum/`.
- Repositories in `src/Repository/` encapsulate queries and custom search (e.g. `ProviderRepository::searchProviders()` and `findByCategoryAndZone()` referenced by `HomeController`).
- Services in `src/Service/` include messaging integrations (`MetaWhatsAppService`, `WhatsAppService`) and domain helpers (`SearchService`).
- Templating via Twig in `templates/`; public assets built with Webpack Encore from `assets/` to `public/build/`.

## Security & Users
- Two providers: `client_provider` loads `App\Entity\Client` by `phone` and `user_provider` loads `App\Entity\User` by `email`. See `config/packages/security.yaml`.
- Firewalls: `admin` for `/admin` with form login routes (`AdminSecurityController`), `main` for client login with `ClientUserChecker`.

## Data & Migrations
- PostgreSQL via Docker Compose (`compose.yaml` service `database`).
- Test data SQL files in the root: `insert_test_data.sql`, `insert_test_clients.sql`, etc. Use these to seed local DB.
- Doctrine migrations live in `migrations/` and should be generated with console commands.

## Build & Run
- Dockerfile is multi-stage: Node builds assets, Composer installs PHP deps, final image runs PHP-FPM + Nginx.
- Render deployment config in `render.yaml` uses the Dockerfile and provisions a free Postgres database.
- Fixed pitfalls:
  - `.dockerignore` must NOT exclude `docker/`; nginx config is at `docker/nginx.conf`.
  - Node build uses npm; there is no `yarn.lock`. `Dockerfile` copies `package*.json` and `package-lock.json*` only.

### Local commands
- Install PHP deps: `composer install`
- Build assets: `npm ci` then `npm run build` (or `npm run dev` for development)
- Run Symfony server locally (if using symfony-cli): `symfony server:start` or via Docker (see below).
- Doctrine:
  - Generate migration: `php bin/console make:migration`
  - Run migrations: `php bin/console doctrine:migrations:migrate`

### Docker (local)
- Build: `docker build -t servicela .`
- Run (example): `docker run -p 8080:80 --env APP_ENV=prod servicela`
- Compose DB only for dev: see `compose.yaml` (`database` service).

## Patterns & Conventions
- Controllers return Twig templates; see `src/Controller/HomeController.php` and `src/Controller/BookingController.php` for patterns.
- Forms (e.g., `BookingType`) are used with `$this->createForm()` and `handleRequest()`; pass contextual options like `is_authenticated`.
- Repositories provide explicit methods consumed by controllers; prefer adding repository methods over ad-hoc queries in controllers.
- Services are autowired/autoconfigured via `config/services.yaml`; inject via constructor or action arguments.
- Env vars: `WHATSAPP_*` for Meta WhatsApp service; `DATABASE_URL`, `APP_SECRET`, `APP_ENV` configured in `render.yaml`.

## External Integrations
- WhatsApp (Meta): `MetaWhatsAppService` parameters bound from env (`config/services.yaml`).
- File uploads: `vich/uploader-bundle` configured in `config/packages/vich_uploader.yaml`.
- Twilio SDK is installed; check `src/Service/` for usage patterns.

## Gotchas
- Composer `php` requirement is `>=8.4`. The runtime image is `php:8.2-fpm-bullseye`; if upgrading runtime, also update Nginx `fastcgi_pass` socket path.
- Render logs: if build fails with missing `yarn.lock` or nginx config, verify `.dockerignore` and Dockerfile COPY sources.

---
Please review these instructions. If any workflow or integration is unclear (e.g., WhatsApp service usage or deployment specifics), tell me and I’ll refine the sections with concrete examples.
