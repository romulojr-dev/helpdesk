# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

The primary audience is a first-time visitor trying the public demo. They have a few minutes, arrive with no account and no instructions, and may open any of the three roles. When a design choice favors one audience over another, this visitor wins. The product must still behave and read as a believable helpdesk.

The roles inside the product:

| Role | Job | Can do |
|---|---|---|
| Customer | Report a problem and follow it to an answer | Create tickets; view and reply to their own |
| Agent | Work through incoming tickets | View and reply to all; filter, search and sort the inbox; assign; change status and priority |
| Admin | See how support is performing | Everything an agent does except creating tickets, plus the dashboard and CSV export |

## Product Purpose

A helpdesk where customers file tickets, agents answer them and admins review support metrics. It is a live, free-to-host application with a public source repository, built to be tried in one click and to show measured engineering work.

Success means a visitor can enter as any role, understand what that role does, and complete its core task without help.

## Positioning

All three roles are open to anyone in one click, with no sign-up, on a working application whose source is public. Any performance figure it publishes is measured, not estimated.

## Operating Context

- Entry is a one-click demo login (customer, agent or admin), available when demo mode is on.
- Core flow: a customer submits subject, category and description; the ticket is assigned automatically to an agent; staff and customer reply in a thread until it is resolved or closed.
- A ticket belongs to a requester and a category; a category belongs to a department; the assignee is optional.
- Departments and categories: IT Support (Hardware, Software, Network, Account access), Billing (Invoices, Payments, Refunds), Facilities (Maintenance, Office supplies).
- The free hosting tier sleeps after 15 idle minutes and takes about a minute to wake, so a visitor's first load can be slow.
- The live demo logs email instead of sending it.

## Capabilities and Constraints

Built: authentication, the three roles and their authorization rules, one-click demo logins, the data model and demo data, the customer ticket list, the new-ticket form, the ticket page with replies and staff controls, automatic assignment, the agent inbox (views, filters, search, sorting, pagination, quick status changes, refresh, notices and keyboard shortcuts), queued email notifications, Discord or Slack alerts for urgent tickets, the admin dashboard with queued CSV export, a REST API with generated docs, a health endpoint and error tracking.

Deployed at https://helpdesk-dfru.onrender.com.

Terminology and rules:

- Status: `open`, `pending`, `resolved`, `closed`. A staff reply moves `open` to `pending`. A customer reply moves `pending` or `resolved` back to `open`. A closed ticket accepts no replies.
- Priority: `low`, `medium`, `high`, `urgent`. Staff set it; new tickets start at `medium`.
- The ticket form has subject, category and description, nothing else.
- Staff may set any status, including reopening a closed ticket. Resolving or closing records the resolved time; reopening clears it.
- Only active agents can be assigned.
- When a chat webhook is set, making an unfinished ticket urgent alerts that channel, at most once an hour for each ticket.
- Customers read statuses as "Waiting for support" (open), "Waiting for you" (pending), "Resolved" and "Closed". Staff read the stored words.
- Customers see who handles their ticket, its priority and, until staff first reply, when that reply is due. Once the time passes, the ticket says support is running late.
- The interface has a light theme only.
- SLA targets in calendar hours (first response / resolution): urgent 1 / 8, high 4 / 24, medium 8 / 72, low 24 / 120. A ticket is compliant when it met both, judged by its current priority. A ticket resolved without a staff reply is not.
- Dashboard metrics cover a date range: tickets created, tickets resolved, average first response, average resolution and SLA compliance.
- Demo accounts cannot change their password or email, or delete themselves.
- In demo mode, tickets and exports return to the seeded data once a day. Accounts are kept.

Stack: Laravel 13, Livewire 4, Alpine.js, Tailwind CSS, MySQL 8.

Out of scope: SLA timers and alerts, canned replies, knowledge base, AI auto-tagging, audit log, user management screens. Attachments are an optional extra after the core is finished.

## Brand Commitments

The name is "Helpdesk". Nothing else is fixed: the current starter-kit appearance, its component library, colors, type, layout and theme may all change.

## Evidence on Hand

- Seeded demo data: named demo users and tickets across every category (`database/seeders/DemoSeeder.php`, `database/seeders/CatalogSeeder.php`). Figures derived from it are demo data and are labeled as such, never presented as real support results.
- Public source: https://github.com/romulojr-dev/helpdesk
- There are no customers, pilot users, testimonials or real support results, and none may be implied.
- Measured figures and their methods are in `docs/METRICS.md`. Only measured numbers may be shown.

## Product Principles

1. Every screen explains itself to someone seeing it for the first time.
2. Each role sees only what it can do, and the difference between roles is plain.
3. Ask for no more than the task needs.
4. Show real behavior and honest data; label demo data and never invent results.
5. Behave like a working helpdesk, not a mock-up of one: states, permissions and edge cases hold up when explored.

## Accessibility & Inclusion

WCAG 2.2 AA: sufficient contrast, full keyboard use, labeled controls, visible focus and reduced-motion support.
