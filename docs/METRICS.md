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

## CSV export: built during the request, or queued

Measured 2026-11-30 at commit `0b395d4`, on the 50,032 ticket data set described below.

**Method**

- An admin presses Export CSV on the dashboard in headless Edge. The time is the browser's duration for that Livewire update request.
- Two ranges: 30 days (4,508 rows) and one year (50,028 rows, a file of about 7.9 MB).
- Each run is warm-up requests, then measured ones: 5 and 20 for 30 days, 3 and 10 for one year. Runs alternated: queued, sync, queued, sync.
- Only `QUEUE_CONNECTION` differed (`sync` or `database`). `APP_DEBUG` off, Debugbar off, Xdebug off, no config or route cache.
- No worker ran during the queued runs. Afterwards `queue:work` built all 76 waiting files with no failures.

**Median request time, milliseconds (minimum to maximum)**

| Range | Sync, run 1 | Sync, run 2 | Queued, run 1 | Queued, run 2 |
|---|---|---|---|---|
| 30 days | 1048 (704 to 1392) | 548 (525 to 587) | 113 (51 to 1206) | 67 (50 to 110) |
| 1 year | 7826 (4991 to 12425) | 4988 (4964 to 5017) | 119 (109 to 137) | 110 (88 to 128) |

The first sync run was slower and less steady than the second; the cause was not investigated.

**Time the worker spent on each file**

- 30 days: median 505 ms (492 to 552), 50 jobs.
- One year: 5 s for each of 26 jobs (`queue:work` reports whole seconds at this length).

## Pages on about 50,000 tickets: before and after tuning

Measured 2026-11-30.

- **Before**, commit `7a780b4`: the first straightforward version. It already eager loaded relations. It had only primary key, unique and foreign key indexes, and its name search ran a subquery once for every ticket.
- **After**, commit `8f29f35`: indexes on status, created time, updated time and the dashboard's columns; two computed columns with an index for the inbox's default order; and a name search that looks the names up once.

**Data**, from `php artisan db:seed --class=PerformanceSeeder`: 50,032 tickets, 187,995 comments and 2,015 users, spread over a year. The tickets table with its indexes took 17.1 MB before and 25.6 MB after.

### Response time

**Method**

- Each page was fetched from headless Edge in the signed-in session: 5 warm-up requests, then 20 timed ones, from request to the last byte.
- Each figure is the median of those 20. Three rounds alternated between the two commits, adding or removing the migration each time.
- `APP_DEBUG` off, Debugbar off, Xdebug off, no config or route cache.
- The run was stopped for low memory before its last reading, so one "after" figure is missing.

**Median milliseconds in rounds 1, 2 and 3**

| Page | Before | After |
|---|---|---|
| Inbox, unresolved, needs reply | 83, 90, 80 | 68, 62, 59 |
| Inbox, all, newest | 90, 90, 78 | 72, 62, 62 |
| Inbox, all, recently updated | 92, 89, 87 | 60, 69, 62 |
| Inbox, urgent only | 81, 82, 80 | 72, 64, 69 |
| Inbox, searching "printer" | 172, 175, 185 | 67, 67, 69 |
| API ticket list | 74, 67, 72 | 58, 61, 59 |
| Dashboard, 30 days | 52, 61, 61 | 37, 38, 47 |
| Dashboard, 1 year | 82, 91, 86 | 88, 78, 77 |
| Ticket page | 53, 45, 59 | 54, 44, 47 |
| Customer ticket list (517 tickets) | 60, 44, 55 | 45, 58, not measured |

The first seven pages were faster in every round after tuning. The last three show no clear change: their ranges overlap.

- The one-year dashboard reads 46,466 of the 50,032 tickets, so an index saves little. `EXPLAIN ANALYZE` on a simplified copy of its main query gave 25.9 and 25.7 ms with the covering index, against 28.1 ms twice when told to ignore it.
- The ticket page and the customer list already used foreign key indexes, and their queries were not changed.

### Queries per request

From Debugbar, one request each. Tuning changed no counts: the first version already loaded relations in bulk. `tests/Feature/QueryCountTest.php` fails if a list starts querying row by row.

| Page | Before | After |
|---|---|---|
| Inbox (each of the five variants) | 12 | 12 |
| Ticket page | 11 | 11 |
| API ticket list | 15 | 15 |
| Dashboard (both ranges) | 6 | 6 |
| Customer ticket list | 9 | 9 |

The counts include the session, sign-in, cache and rate limiter queries.

### Query plans

From `EXPLAIN`. "Rows" is MySQL's estimate.

| Query | Before: type, key, rows, extra | After: type, key, rows, extra |
|---|---|---|
| Inbox rows, needs reply | `ALL`, none, 49,465, filesort | `index`, `tickets_needs_reply_index`, 276, where |
| Inbox count, unresolved | `ALL`, none, 49,465, where | `range`, `tickets_status_index`, 3,566, index only |
| Newest first | `ALL`, none, 49,465, filesort | `index`, `tickets_created_at_index`, 20, backward scan |
| Recently updated | `ALL`, none, 49,465, filesort | `index`, `tickets_updated_at_index`, 20, backward scan |
| Dashboard, created in 30 days | `ALL`, none, 49,465, where | `range`, `tickets_created_at_index`, 4,157, index only |
| Dashboard, resolved in 30 days | `ALL`, none, 49,465, where | `range`, `tickets_dashboard_index`, 3,176, index only |
| Search count, tickets | `ALL`, none, 49,465, where | `ALL`, none, 49,363, where |
| Search count, users | `DEPENDENT SUBQUERY`, `PRIMARY`, 1 per ticket | `SUBQUERY`, none, 2,006, run once |

A search for part of a word cannot use an ordinary index, so tickets are still scanned. The gain comes from the names: `EXPLAIN ANALYZE` of the search count took 71.8 and 64.1 ms with the subquery per ticket (41,617 loops), and 14.5 and 13.9 ms with one lookup.
