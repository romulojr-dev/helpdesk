---
version: 1
slug: "resources-views-livewire-tickets-index-blade-php"
primary_target: "resources/views/livewire/tickets/index.blade.php"
related_targets: ["resources/views/livewire/tickets/create.blade.php","resources/views/livewire/tickets/show.blade.php","resources/views/layouts/app.blade.php"]
---

# Customer ticket screens

Confirmed 2026-11-30. Mode: Operate. Code-led.

## Job

A first-time visitor on the Customer demo login, or a new customer, wants to know where each ticket stands and to report a problem, with no instructions.

## Scope

- My tickets (customer home): waiting for you, then waiting for support, then finished; newest first in each; paginated; New ticket action. Each row is one link.
- New ticket: subject, category grouped by department, description.
- Ticket: line diagram, status, conversation, reply box; side column with number, category, department, priority, handler.
- Staff can open and reply to a ticket and see the stored status words. Inbox and assignment controls come later.
- A top bar replaces the sidebar and keeps settings, log out, source code link and a demo-account label.
- Light theme only; the Appearance settings page and forced dark mode are removed.
- Customers land on My tickets after login; staff keep the placeholder dashboard.
- Excluded: attachments, polling, customer-side closing, read tracking.

## States

- No tickets: explain the three stops, offer New ticket.
- Just submitted: ticket page with confirmation, handler and reply target.
- No staff reply, target ahead: "First reply expected by [time]". Passed: "First reply was due [time]. We're running late."
- Staff replied (pending): "Waiting for you". Open: "Waiting for support".
- Resolved: replying reopens. Closed: no reply box, say why, offer New ticket.
- Closed without any staff reply: Answered stop shows as skipped.
- No assignee: handler reads "Support team".
- Another customer's ticket: refused.
- Errors beside the field; buttons disabled while sending; long text wraps.

## Constraints

- Restyle free Flux controls; do not replace them.
- First-reply targets in config, calendar hours: urgent 1, high 4, medium 8, low 24.
- Times shown in the visitor's local time zone; stored in UTC.
- Demo data includes recent unanswered tickets.
- WCAG 2.2 AA, keyboard use, visible focus, reduced motion. On phones the line diagram sits under the subject and ticket details stack above the conversation.

## Direction contract

THESIS: A ticket is a journey with visible stops; the screen says where it is and whose turn it is. Refuses the sidebar-plus-table-with-status-pills helpdesk.

OWN-WORLD: Transit signage. White ground, near-black (#111111) sign band, three-colour stripe, department line colours (IT Support #0a54c2, Billing #0b7a4b, Facilities #b94a00), yellow #ffd23f only for "your turn". Overpass 400/600/800. Heavy 2px black row rules, circular stops on thick lines, small 4-6px corners, flat, no shadows.

STORY: The visitor sees which tickets need them, when support should answer, and files a new one.

FIRST VIEWPORT: Black header band with "Helpdesk" and nav, stripe beneath. "My tickets" large at left, black New ticket button at right. Department legend. Full-width rows: line-colour bar, subject and meta, three-stop diagram (Sent, Answered, Resolved) in the middle, state at right. Reference: `.impeccable/mocks/decision/model-pick.html`.

FORM: Wayfinding signage, position 1 of my grounded list; chosen by the user over the rolled direction. seed:ece6f96e90fa0fd0.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
