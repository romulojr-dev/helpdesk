---
version: 1
slug: "resources-views-livewire-admin-dashboard-blade-php"
primary_target: "resources/views/livewire/admin/dashboard.blade.php"
related_targets: ["resources/views/dashboard.blade.php"]
---

# Admin dashboard and export

Confirmed 2026-11-30. Mode: Operate. Code-led, inside the established transit-signage system.

## Job

An admin, or a first-time visitor on the admin demo login, sees how support performed over a range of days and takes the tickets away as CSV.

## Scope

- First and last day, with presets (7 days, 30 days, this month). Default: last 30 days. Kept in the address. Days are UTC and labelled so.
- Five figures only, each with the number of tickets behind it: created, resolved, average first reply, average resolution, met both targets.
- Figures are rows between ink rules, not cards or charts.
- Targets by priority are stated under the figures.
- Export CSV: says it is preparing, then offers the download. The file holds tickets created or resolved in the range.

## States

- Demo mode: say the figures are demo data.
- Empty range: zero counts, and words instead of averages.
- Unusable range: the problem beside the field, no figures.
