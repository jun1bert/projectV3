# Martinis & Manicures — System Process Flow

This guide explains how each user operates the deployed system and how records move from booking to completed sale.

## End-to-end service flow

```mermaid
flowchart TD
    A[Client browses public website] --> B{Booking type}
    B -->|Online| C[Client submits solo or group booking]
    B -->|Walk-in| D[Reception creates same-day appointment]
    C --> E[Pending appointment]
    D --> F[Confirmed appointment]
    E --> G[Reception reviews schedule and confirms]
    G --> F
    F --> H[Assign staff per client and service]
    H --> I{Consent required?}
    I -->|Yes| J[Reception opens consent checklist]
    J --> K[Each affected participant reviews and signs each template]
    I -->|No| L[Service can begin]
    K --> L
    L --> M[Staff starts individual service]
    M --> N{Service result}
    N -->|Completed| O[Lock completed service line]
    N -->|Rescheduled| P[Lock original line and create linked appointment]
    N -->|Not completed| Q[Reception or staff records result]
    O --> R{All active services complete?}
    P --> R
    Q --> R
    R -->|No| H
    R -->|Yes| S[Appointment completes automatically]
    S --> T[Reception opens payment]
    T --> U[Add optional checkout products]
    U --> V{Payment method/scope}
    V -->|Full| W[Settle remaining invoice]
    V -->|Partial| X[Record installment and balance]
    V -->|Selected clients| Y[Allocate payment to group participants]
    W --> Z[Generate receipt]
    X --> Z
    Y --> Z
    Z --> AA[Reports and customer history update]
```

## Customer process

1. Browse services on the welcome page.
2. Choose solo or group booking.
3. For a group, enter each participant and select their services.
4. Choose date/time and submit.
5. Online bookings begin as **Pending**.
6. Signed-in customers use **My Bookings** to view upcoming visits, history, payment state, and treatment-plan sessions.
7. Consent is reviewed and signed in-store before affected treatments.

## Reception process

### New online appointment

1. Open **Appointments → Pending**.
2. Preview client, services, party size, and schedule.
3. Confirm the appointment if capacity is available.
4. Open **Manage** and assign staff per participant/service.

### Walk-in

1. Select **New walk-in**.
2. Search for a returning client or create a new client.
3. Select one or more services; packages must be booked alone.
4. Set party size, date/time, and optional initial staff.
5. Complete required consent and create the appointment.

### Consent

1. Select **Complete consent** on the appointment.
2. Follow the pending counter.
3. Choose the participant/template when more than one is pending.
4. Review the exact terms, confirm acceptance, and collect the signature.
5. Repeat until the appointment shows **All consent signed**.

### Payment

1. Payment becomes available after all active services finish.
2. Choose full, partial, or selected-client payment.
3. Add optional products by name, quantity, and price.
4. Select Cash or GCash and confirm.
5. Print/open the generated receipt.

## Staff process

1. Open assigned appointments.
2. Confirm the correct participant and service.
3. Start the service to mark it **In progress**.
4. Record Completed, Not completed, or Reschedule.
5. Completed and rescheduled original lines become locked to preserve history.
6. Staff cannot access or charge appointments assigned only to other staff.

## Management/Admin process

### Services

1. Create/edit services, prices, duration, availability, and session count.
2. Multi-session services create treatment plans.
3. Inactive/deleted services remain preserved in historical bookings.

### Consent templates

1. Open **Services → Consent templates**.
2. Create a form name and terms.
3. Check every service covered by the form.
4. Edit or deactivate when policies change.
5. Templates with signed records cannot be deleted because signed wording is permanent.

### Reports

1. Select a preset or custom range (maximum one year per request).
2. Review appointment status, revenue, top services, sales, and clients.
3. Use Customer Services for participant-level visit history.
4. Download authorized PDFs and store them securely.

## Multi-session treatment plan flow

```mermaid
flowchart LR
    A[Book package] --> B[Create package and first appointment]
    B --> C[Complete current session]
    C --> D[Consume one session]
    D --> E{Sessions remaining?}
    E -->|Yes| F[Reception schedules next session]
    F --> C
    E -->|No| G[Package completed]
```

- Only completed sessions consume package credits.
- Follow-up sessions do not create duplicate service charges.
- Duplicate session dates and overlapping active package sessions are blocked.

## Record ownership and history

- Appointment: overall booking and schedule.
- Participant: each person in a solo/group booking.
- Participant service line: individual work, staff, status, and rescheduling history.
- Consent form: immutable participant/template snapshot and signature.
- Invoice: booked service total plus checkout add-ons.
- Invoice payment: every full, partial, or participant payment event.
- Reports: read-only summaries based on preserved operational and financial records.

## Deployment checklist

1. Use PHP 8.2+, MySQL 8+, HTTPS, and a non-development web server.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the correct `APP_URL`, and a strong `APP_KEY`.
3. Configure MySQL, mail/SMS providers, queue workers, cache, and private/object storage.
4. Run:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan storage:link
```

5. Ensure the web server can write only to `storage` and `bootstrap/cache`.
6. Run queue workers under a process monitor and schedule `php artisan schedule:run` every minute.
7. Configure daily database and signature/media backups, retention, restore testing, HTTPS renewal, uptime monitoring, and slow-query monitoring.
8. Never run demo seeders in production unless explicitly intended.
9. Perform a smoke test: login, online booking, confirmation, consent, service completion, payment, receipt, report page, and PDF download.
