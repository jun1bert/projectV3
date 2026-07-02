# ProjectV3 GPT Handoff Prompt

You are continuing development of **ProjectV3**, a Laravel/MySQL salon appointment and business-management system for **Martinis & Manicures**. Work directly in the repository and preserve existing behavior. Before editing, inspect the relevant controllers, models, migrations, routes, Blade views, and tests. Use `apply_patch` for manual edits. Never remove unrelated user changes or use destructive Git commands.

## Product goals

- Elegant, warm, client-facing design: cream, tan, brown, restrained gold accents.
- Strong visual depth and readable contrast; cards must not disappear into the background.
- Responsive on phones, tablets, laptops, and desktops.
- Reception workflows should be simple, guided, and difficult to misuse.
- Historical financial, service, consent, and appointment data must remain immutable and auditable.

## Roles

- `admin`, `management`: full management access.
- `reception`: appointment, service workflow, consent, and payment operations.
- `staff`: assigned appointment/service operations.
- `customer`: private booking portal and personal appointment/package history.

## Core architecture

- Public booking and presentation: `resources/views/welcome.blade.php`, `WelcomeController`.
- Appointments/reception: `AppointmentController`, `resources/views/appointments/index.blade.php`.
- Customer portal: `CustomerBookingController`, `resources/views/customer/bookings/index.blade.php`.
- Services and consent templates: `ServiceController`, `resources/views/services/index.blade.php`.
- Payments: `AppointmentPaymentController`, invoices, invoice payments, and invoice add-ons.
- Reports: `ReportController`, `resources/views/reports/*`.
- Shared dashboard styling/navigation: `resources/views/layouts/dashboard.blade.php` and sidebar partial.

## Appointment behavior

- One appointment may contain multiple services.
- Group appointments use `appointment_participants`; each participant may have different services.
- Service delivery is tracked per participant/service line through `appointment_participant_service`.
- Staff assignment is also per participant/service.
- Service states include scheduled, in-progress, completed, not-completed, and rescheduled history.
- Rescheduling moves unfinished work to a linked appointment and locks the original rescheduled line.
- Overall appointment status is derived from service progress where applicable.

## Multi-session packages

- `Service.session_count > 1` creates a treatment plan/package.
- Package sessions are linked through `service_packages`.
- Reception schedules later sessions sequentially.
- Sessions are consumed only when completed; follow-up sessions must not create duplicate charges.
- Customer portal displays package progress and its session timeline.

## Consent system

- Consent wording is database-driven through `consent_templates`.
- Services select a consent template; related services may share one template.
- Consent requirements are per appointment participant and template.
- A group client signs independently from other group clients.
- Signed consent stores an immutable text snapshot plus signature, template name, participant, and service relationship.
- Existing signed records must never change when a template is edited.
- Templates with signed history cannot be deleted; mark them inactive instead.
- Reception UI presents a pending checklist and signs one participant/template requirement at a time.

## Payments

- Payments support full, partial, and selected-participant settlement.
- Invoice totals use booked price snapshots, not current service prices.
- Checkout add-on products are stored in `invoice_add_ons` without inventory tracking.
- Add-ons store name, quantity, and unit price as historical snapshots.
- Receipts include services, add-ons, payments, totals, and balance.

## Reports

- Reports support preset and custom date ranges, sales, customers, customer services, and PDF downloads.
- Revenue includes both full and partial payments (`amount_paid`).
- “Confirmed” operational filtering includes `in_progress`.
- Reversed custom dates are normalized instead of crashing.
- Secondary group participants count as independent customers.
- Customer and sales report layouts include responsive mobile cards.

## Data integrity principles

- Preserve booked prices, signed consent wording, invoice lines, and completed/rescheduled service history.
- Prefer transactions for multi-table writes and row locking for payment/concurrency-sensitive operations.
- Do not delete services that have history; services use soft deletes.
- Validate role authorization server-side, not only in Blade or JavaScript.

## Current visual direction

- Dashboard canvas is a darker warm sandstone gradient.
- Cards are brighter and elevated with stronger brown borders and shadows.
- Inputs are near-white with high-contrast borders and visible focus rings.
- Avoid excessive glass/low-opacity surfaces that blend together.
- Maintain mobile card alternatives for dense tables.

## Verification required after changes

Run, at minimum:

```powershell
php artisan view:clear
php artisan view:cache
php artisan migrate:status
php artisan test
git diff --check
```

Also add a regression test for every repaired backend bug. Verify PDFs when changing reports, receipts, or invoice data. Current known-good baseline is **61 passing tests** (assertion count may increase as tests are added).

## Scaling caveats to address before high-volume deployment

- Dashboard currently loads all matching appointments with `get()`; constrain its time window or paginate.
- Report pages load all appointments in a selected range; paginate interactive tables and stream/chunk exports.
- Customer booking history currently loads the full customer history; paginate long histories.
- Add or review indexes for frequent filters and joins as data grows, especially appointment status/date/client, invoices, participants, service-line schedules, and payment timestamps.
- Move signature/media storage to managed object storage for multi-server deployments.
- Add scheduled backups, retention rules, queue workers, monitoring, and database slow-query logging.
- Protect booking capacity checks against simultaneous-request race conditions.

## How to continue

1. Read the latest user request and inspect the affected implementation.
2. Check `git diff` before editing because the worktree may contain intentional user changes.
3. Implement the complete request with responsive UI and server-side validation.
4. Run focused tests, then the full suite.
5. Report exactly what changed, what was verified, and any remaining scaling or operational caveat.
