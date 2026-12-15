# Symfony DDD E-commerce Platform

> **Work in progress**

A production-oriented e-commerce modular monolith built with Symfony 8, Doctrine ORM, and PostgreSQL. The application is structured around business domains and follows Domain-Driven Design (DDD) and Clean Architecture principles, with Twig for the storefront and EasyAdmin for back-office operations.



## About the project

This project demonstrates how to build a domain-oriented e-commerce application with explicit business boundaries, application use cases, and infrastructure adapters. Its goal is to provide a technically substantial example of a production-oriented Symfony modular monolith rather than a collection of basic CRUD features.

The storefront is assembled from existing frontend markup and styles, which are being adapted into Twig templates and connected to application data and use cases.

## Local Docker environment

The project includes a Docker Compose setup for PHP 8.5-FPM, Nginx, PostgreSQL, Redis, RabbitMQ, Prometheus, and Grafana.

Start the services from the project root:

```bash
docker compose up --build
```

The storefront is available at [http://localhost:8080](http://localhost:8080). PostgreSQL, Redis, and RabbitMQ ports are exposed on their standard ports; the RabbitMQ management UI is available at [http://localhost:15672](http://localhost:15672) with the default local `hv_store` credentials. Prometheus is at [http://localhost:9090](http://localhost:9090), and Grafana is at [http://localhost:3000](http://localhost:3000) with the default local `admin` / `admin` login. Grafana already uses Prometheus as its data source.

PHP-FPM workers increment `hv_http_requests_total` and `hv_http_request_duration_seconds` in Redis. The storefront exposes the current values at [http://localhost:8080/metrics](http://localhost:8080/metrics). Prometheus scrapes that page every 15 seconds and stores the time series in the `prometheus_data` volume. Query `hv_http_requests_total` in Grafana.

The same Redis instance also backs Symfony's application cache. The storefront caches active root site menus, the contact and content settings rendered in the layout, and the active root catalog categories used by the menu. Those entries live for one hour and are deleted when an administrator creates, updates, or deletes the corresponding menu, category, or contact/content settings. Carts, favorites, checkout, stock, and the prices used to place an order are not cached. Cache keys use Symfony's own namespace. Clearing that cache does not flush the database, so the Prometheus counters stored under the `HV_` prefix stay in place.

The PostgreSQL database and RabbitMQ default to local-only `hv_store` credentials. Override the defaults with environment variables such as `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`, `POSTGRES_PORT`, `REDIS_PORT`, `RABBITMQ_DEFAULT_USER`, `RABBITMQ_DEFAULT_PASS`, `RABBITMQ_PORT`, `RABBITMQ_MANAGEMENT_PORT`, `NGINX_PORT`, `PROMETHEUS_PORT`, `GRAFANA_PORT`, `GRAFANA_ADMIN_USER`, and `GRAFANA_ADMIN_PASSWORD`. Change `APP_SECRET` and service credentials before using the setup outside local development. The RabbitMQ credentials are interpolated into the Messenger DSN, so overridden `RABBITMQ_DEFAULT_USER` and `RABBITMQ_DEFAULT_PASS` values must be URL-safe (letters, digits, `-`, `_`, `.`, `~`); percent-encode anything else.

### Load the provided database dump

The project root contains `database.sql`, a PostgreSQL dump with the schema, data, and migration-version records. Start the Docker services, then import the dump into the Compose database:

```bash
docker compose up -d
docker compose exec -T postgres psql -U hv_store -d hv_store < database.sql
```

This dump drops and recreates existing tables, so import it only into a database whose contents you are willing to replace. The command uses the default Compose database credentials; if you override `POSTGRES_USER` or `POSTGRES_DB`, use those values in the import command too. Since the dump includes the Doctrine migration-version records, do not run the migrations immediately after importing it.

Optionally create an administrator after the import:

```bash
docker compose exec php php bin/console app:create-admin-user
```

Order notification messages are queued on RabbitMQ. Set `MAILER_DSN` to your SMTP provider, configure a sender address accepted by that provider with `MAILER_FROM`, and configure the callback recipient(s) in Backoffice → Settings → Contacts (`email_callback`, comma-separated). Run a Messenger worker to consume the RabbitMQ async transport:

```bash
docker compose exec php php bin/console messenger:consume async -vv
```

Messages that still fail after retries are stored in the Doctrine `failed` queue, not in RabbitMQ. That queue uses the `messenger_messages` table created by migrations.

### Upgrading from the Doctrine async transport

The `async` transport moved from Doctrine to RabbitMQ. Messages still pending in the Doctrine `default` queue are not read from RabbitMQ and would be stranded. Before deploying this change, drain them with the old DSN (`MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0`):

```bash
docker compose exec php php bin/console messenger:consume async --stop-when-empty -vv
```

After the first start with the new DSN, create the RabbitMQ exchange and queues explicitly:

```bash
docker compose exec php php bin/console messenger:setup-transports
```

The local `.env` uses Symfony's null mailer transport, so it does not deliver email until `MAILER_DSN` is configured.
