# Helpdesk

[![CI](https://github.com/romulojr-dev/helpdesk/actions/workflows/ci.yml/badge.svg)](https://github.com/romulojr-dev/helpdesk/actions/workflows/ci.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20)
![Livewire 4](https://img.shields.io/badge/Livewire-4-4E56A6)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1)

A helpdesk where customers file tickets, agents answer them and admins review support figures. Built with Laravel, Livewire, Alpine.js and Tailwind CSS, with a REST API.

**Live demo: https://helpdesk-dfru.onrender.com**

One click signs you in as a customer, agent or admin. The free host sleeps when idle, so the first load can take about a minute. The tickets are sample data and reset daily.

## What each role can do

| | Customer | Agent | Admin |
|---|---|---|---|
| Create a ticket | yes | | |
| View and reply | own tickets | all | all |
| Inbox: views, filters, search, sorting | | yes | yes |
| Change status, priority and assignee | | yes | yes |
| Dashboard and CSV export | | | yes |

- New tickets are assigned automatically, to the least busy agent or in turn.
- Statuses move by themselves on replies: a staff reply makes an open ticket pending, a customer reply reopens it. Closed tickets take no replies.
- Reply and resolution targets depend on priority, and the dashboard reports how often both were met.
- Email is queued: ticket received, staff reply, customer reply and assignment.
- Staff making a ticket urgent can alert a Discord or Slack channel through a webhook.

## Try the demo

With `DEMO_MODE=true` (the default in `.env.example`) the front and sign-in pages offer one-click logins for a customer, an agent and an admin. Demo accounts cannot change their name, email, password or two-factor settings, add passkeys or be deleted.

The same accounts work with the API: `customer@demo.test`, `agent@demo.test` and `admin@demo.test`, password `password`. Never turn demo mode on for an installation that holds real data.

`php artisan demo:reset` puts the demo tickets back and removes exports, keeping accounts. In demo mode this also happens by itself once a day.

## Run it locally

Needs PHP 8.4, Composer, Node 24 and Docker.

```bash
docker compose up -d        # MySQL and Mailpit
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
composer run dev            # server, queue worker and Vite
```

The app runs at http://localhost:8000 and caught mail at http://localhost:8025.

## Tests and checks

```bash
./vendor/bin/pint --test                          # formatting
./vendor/bin/phpstan analyse --memory-limit=1G    # Larastan, level 7
./vendor/bin/pest                                 # tests, on MySQL
./vendor/bin/pest --coverage --min=80             # needs Xdebug (XDEBUG_MODE=coverage) or PCOV
```

CI runs Pint, Larastan and Pest on every pull request.

## API

Version 1 lives under `/api/v1` and uses the same policies and business rules as the web app: tokens, listing and showing tickets, opening a ticket, changing one, and replying. Requests are limited to 60 a minute per user. Tokens last 30 days, and changing or resetting the password revokes them. Accounts with two-factor authentication cannot get a token.

```bash
curl -X POST https://helpdesk-dfru.onrender.com/api/v1/tokens \
  -H "Accept: application/json" \
  -d "email=agent@demo.test" -d "password=password" -d "device_name=laptop"

curl "https://helpdesk-dfru.onrender.com/api/v1/tickets?status=open" \
  -H "Accept: application/json" -H "Authorization: Bearer YOUR_TOKEN"
```

Full reference: [API documentation](https://helpdesk-dfru.onrender.com/docs), also at `/docs` on any running app. Scribe generates it into [`public/docs`](public/docs), with an [OpenAPI file](public/docs/openapi.yaml). Regenerate it with `php artisan scribe:generate`.

## Data model

```mermaid
erDiagram
    DEPARTMENT ||--o{ CATEGORY : has
    CATEGORY ||--o{ TICKET : files
    USER ||--o{ TICKET : requests
    USER |o--o{ TICKET : "is assigned"
    TICKET ||--o{ COMMENT : has
    USER ||--o{ COMMENT : writes
    USER ||--o{ EXPORT : "asks for"

    USER {
        bigint id
        string name
        string email
        string role "customer, agent, admin"
        bool is_active
        bool is_demo
    }
    DEPARTMENT {
        bigint id
        string name
    }
    CATEGORY {
        bigint id
        bigint department_id
        string name
    }
    TICKET {
        bigint id
        bigint requester_id
        bigint assignee_id "optional"
        bigint category_id
        string subject
        text description
        string status "open, pending, resolved, closed"
        string priority "low, medium, high, urgent"
        datetime first_responded_at
        datetime resolved_at
    }
    COMMENT {
        bigint id
        bigint ticket_id
        bigint user_id
        text body
    }
    EXPORT {
        bigint id
        bigint user_id
        date from_date
        date to_date
        string status
        string path
    }
```

## How it is put together

- **Writes go through actions** (`app/Actions`). The web screens and the API call the same classes, so status rules, assignment and notifications behave the same on both. Actions authorize the acting user themselves, and replies and changes lock the ticket row first.
- **Authorization is layered.** `TicketPolicy` and `ExportPolicy` decide, and deny everything to inactive users. They are checked on routes, again in each Livewire action and form request, and in the actions.
- **Assignment** is a `TicketAssigner` interface with a least busy and a round robin implementation, chosen by `HELPDESK_ASSIGNER`.
- **Slow work is queued** on the database driver: email, webhook alerts, and the CSV export, which reads tickets 500 at a time and quotes cells a spreadsheet would run as formulas.
- **Dashboard figures** are computed by the database (`app/Services/Metrics`).
- **Operations:** `/health` returns 503 when the database is unreachable or queued jobs are not being picked up, and unhandled errors go to Sentry when a DSN is set. One container runs the web server, queue worker and scheduler.

Design decisions for the screens are in [DESIGN.md](DESIGN.md), and product rules in [PRODUCT.md](PRODUCT.md).

## Measured results

All local, on one machine, with the method and raw figures in [docs/METRICS.md](docs/METRICS.md).

**On about 50,000 tickets**, median response time across three rounds, before and after adding indexes and fixing the name search:

| Page | Before | After |
|---|---|---|
| Inbox search | 172 to 185 ms | 67 to 69 ms |
| Inbox, recently updated | 87 to 92 ms | 60 to 69 ms |
| Inbox, needs reply | 80 to 90 ms | 59 to 68 ms |
| Dashboard, 30 days | 52 to 61 ms | 37 to 47 ms |

Query counts per page stayed the same, because relations were eager loaded from the start. The ticket page, the one-year dashboard and the customer list showed no clear change.

**Queued email**, median request time over two runs:

| Request | Sent during the request | Queued |
|---|---|---|
| New ticket (2 emails) | 108 and 117 ms | 73 and 69 ms |
| Staff reply (1 email) | 99 and 108 ms | 72 and 82 ms |

**CSV export** of one year (50,028 rows), median request time over two runs: 7.8 and 5.0 s when built during the request, 119 and 110 ms when queued. The worker then needs about 5 s to build the file.

**Test coverage:** 89.4% of lines, 402 tests (Xdebug, 2026-11-30).

## A debugging note: the container that wanted a read-only database

The first time the production image ran locally, `/up` answered 200 but the home page returned 500. The log said:

```
SQLSTATE[HY000]: General error: 8 attempt to write a readonly database
(Connection: sqlite, Database: helpdesk_image, SQL: update "sessions" ...)
```

The app targets MySQL, yet the error named **SQLite**, with the MySQL database name used as a file name. The container had every `DB_*` setting except `DB_CONNECTION`. Laravel's default connection is SQLite, so it quietly used that.

Nothing complained earlier. The entrypoint runs as root, so it created a SQLite file called `helpdesk_image`, then migrated and seeded it. The web server runs as `www-data`, which could read that root-owned file but not write to it. The health check passed because `/up` never touches the database.

The fix was one setting in the `Dockerfile`, `DB_CONNECTION=mysql`, so leaving it out can no longer switch databases. Two lessons carried over: `/health` queries the database, and checking the image means signing in and creating a ticket, not only seeing that it answers.
