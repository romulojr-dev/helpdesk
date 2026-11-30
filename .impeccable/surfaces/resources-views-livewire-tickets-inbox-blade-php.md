---
version: 1
slug: "resources-views-livewire-tickets-inbox-blade-php"
primary_target: "resources/views/livewire/tickets/inbox.blade.php"
related_targets: ["resources/views/livewire/tickets/show.blade.php","resources/views/layouts/app.blade.php"]
---

# Staff inbox and ticket controls

Confirmed 2026-11-30. Mode: Operate. Code-led, inside the established transit-signage system.

## Job

An agent, or a first-time visitor on the agent demo login, finds the tickets that need a reply, narrows them down and moves them on.

## Scope

- Agents land on the inbox. Admins land on the dashboard and have an Inbox link.
- Views: Unresolved (default), Assigned to me, Unassigned, All.
- Filters: status, priority, department, handler. Search: subject, requester, number. Filters stay in the address.
- Sort: Needs reply (default: open first, then priority, then oldest), newest, oldest, priority, recently updated.
- Compact rows: department bar, subject and details, priority, handler, status select, reply timing. Stacked on phones.
- 20 per page, refresh every 30 seconds, toasts for saves and arrivals.
- Keys: `/` search, `j` and `k` move, Enter opens, `?` help. They can be turned off.
- Ticket page: staff change status, priority and handler in the details column. Staff may reopen a closed ticket.

## States

- No match: say so and offer Clear filters.
- Empty view: say why it is empty in that view's words.
- A row whose status was just changed stays listed until the filters change.

## Constraints

- No yellow for staff, no status pills; state and priority are words.
- WCAG 2.2 AA, full keyboard use, visible focus.
