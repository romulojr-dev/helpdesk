# Measurements

Only measured numbers appear here, each with its method.

## Machine

- Intel Core i5-13500HX (14 cores, 20 threads), 15.7 GB RAM, Windows 11
- PHP 8.4.21, served by `php artisan serve` (one request at a time)
- MySQL 8.4.13 and Mailpit 1.34.0 in Docker Desktop

## Email notifications: sent during the request, or queued

Measured 2026-11-30 at commit `f7e4498` (branch `feat/notifications`).

**Method**

- The same two actions in headless Edge: a customer sends a new ticket (two emails: the customer's confirmation and the agent's assignment), and an agent replies (one email).
- The time is the browser's duration for the Livewire update request.
- Each run is 5 warm-up requests, then 20 measured ones. Runs alternated: sync, queued, sync, queued.
- Both modes used the same Mailpit SMTP server. Only `QUEUE_CONNECTION` differed (`sync` or `database`).
- `APP_DEBUG` off, Debugbar off, Xdebug off, no config or route cache. Demo data plus the tickets the runs created.
- No queue worker ran during the queued runs. Afterwards `queue:work` delivered all 150 waiting emails with no failures. Each sync run delivered its 75 emails during the requests.

**Median request time, milliseconds (minimum to maximum)**

| Request | Sync, run 1 | Sync, run 2 | Queued, run 1 | Queued, run 2 |
|---|---|---|---|---|
| New ticket, 2 emails | 108 (73 to 159) | 117 (70 to 179) | 73 (42 to 107) | 69 (47 to 92) |
| Staff reply, 1 email | 99 (80 to 166) | 108 (76 to 168) | 72 (57 to 117) | 82 (54 to 106) |

Mailpit runs on the same machine, so these figures say nothing about the delay of a remote mail provider.
