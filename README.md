# Studio Booking Platform

A multi-tenant booking platform for small studios, such as yoga, pilates or climbing studios and gyms. Studios publish a weekly timetable. Members buy credits through Stripe, book classes and join waitlists. Instructors take the register, and owners see how full their classes are.

**Stack:** Laravel 13, Vue 3 + Inertia (Laravel's Vue starter kit), TypeScript, PostgreSQL, Stripe Checkout, Pest, Larastan, Pint, GitHub Actions.

**Case study:** [tomcoxdev.co.uk/projects/studio-booking-platform](https://tomcoxdev.co.uk/projects/studio-booking-platform)

## What it does

| Who             | Can                                                                                                                                                                                                               |
| --------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Visitors**    | Browse a studio's public timetable, filtered by class or instructor, and read it from a public JSON API                                                                                                           |
| **Members**     | Join a studio, buy credit packs, book and cancel classes (credit refunded before the studio's cutoff), join a waitlist that books them automatically when a place opens, and get confirmation and reminder emails |
| **Instructors** | See the classes they teach and take each class's register: who's here, who didn't show                                                                                                                            |
| **Owners**      | Invite staff, set up class types and weekly classes, sell credit packs, grant credits, cancel a class (everyone booked is refunded and emailed), and see the week's bookings, fill, sales and new members         |

## Architecture

```mermaid
flowchart LR
    subgraph Browser
        Vue[Vue 3 pages<br/>Inertia]
    end

    subgraph Laravel
        MW[SetCurrentStudio<br/>middleware] --> C[Controllers<br/>+ policies]
        C --> A[Actions<br/>BookClassSession,<br/>CancelBooking, …]
        C --> Q[Queries<br/>PublishedSessions,<br/>CreditBalance, reports]
        A --> J[Queued jobs<br/>refunds, waitlist,<br/>timetable]
        S[Scheduler] --> J
        S --> R[Reminder emails]
        W[Stripe webhook] --> L
        A --> L[(Credit ledger)]
    end

    Vue <-->|Inertia requests| MW
    API[Public JSON API] --> Q
    Vue -->|Buy credits| Stripe[Stripe Checkout]
    Stripe -->|signed event| W
    Laravel --- PG[(PostgreSQL)]
```

- **Controllers stay thin.** Anything with rules or locking is an Action (`app/Actions`), reused by controllers and jobs. Reads that need care, such as the timetable, balances and reports, are Query classes (`app/Queries`).
- **Slow or retryable work is queued:** refunds when a class is cancelled, filling places from the waitlist, generating the timetable, and emails. The refund, waitlist and timetable jobs check whether their work is already done, so they're safe to run twice.
- **The scheduler** keeps four weeks of classes on every timetable, sends reminders, and reports failed jobs.

## Data model

```mermaid
erDiagram
    STUDIO ||--o{ STUDIO_USER : "has people"
    USER ||--o{ STUDIO_USER : "belongs to studios"
    STUDIO ||--o{ CLASS_TYPE : offers
    STUDIO ||--o{ CLASS_SCHEDULE : runs
    CLASS_TYPE ||--o{ CLASS_SCHEDULE : "is scheduled as"
    CLASS_SCHEDULE ||--o{ CLASS_SESSION : generates
    CLASS_SESSION ||--o{ BOOKING : has
    CLASS_SESSION ||--o{ WAITLIST_ENTRY : has
    STUDIO_USER ||--o{ BOOKING : makes
    STUDIO_USER ||--o{ CREDIT_LEDGER_ENTRY : "credits and debits"
    BOOKING |o--o{ CREDIT_LEDGER_ENTRY : "spent or refunded for"
    STUDIO ||--o{ CREDIT_PACK : sells
    CREDIT_PACK ||--o{ PAYMENT : "bought through"
    PAYMENT |o--o| CREDIT_LEDGER_ENTRY : "adds credits"

    STUDIO_USER {
        string role "owner, instructor or member"
    }
    CLASS_SCHEDULE {
        int weekday "ISO, in the studio's timezone"
        time starts_at "local wall-clock time"
        date ends_on "null while running"
    }
    CLASS_SESSION {
        timestamptz starts_at "UTC"
        int capacity "copied from the class type"
        timestamptz cancelled_at
    }
    BOOKING {
        string status "booked, attended, no_show or cancelled"
    }
    CREDIT_LEDGER_ENTRY {
        int amount "plus or minus"
        string reason "granted, purchased, spent, refunded or expired"
    }
    PAYMENT {
        string status "pending, paid or expired"
        int amount_pence
    }
```

`stripe_events` (one row per handled webhook event) and the staff invitations table are left out for space.

## How tenancy works

One database, with every studio's rows carrying a `studio_id`.

1. **Studios are in the path:** `/s/{studio}/…`. Unlike subdomains, this needs no wildcard DNS or certificates.
2. **`SetCurrentStudio`** runs before route model binding. It loads the studio, checks the signed-in user belongs to it, and stores the studio and the user's role in `CurrentStudio`. That's a scoped singleton, so it's fresh for every request and job.
3. **`BelongsToStudio`** adds a global scope to every studio-owned model, so `{classType}` or `{booking}` from another studio is a 404. **The scope throws if there's no current studio**, so a missing context fails loudly instead of returning every studio's rows. Jobs and the public pages name the studio explicitly.
4. **Policies on every action.** People outside a studio get a 404, so they can't tell its pages exist. People inside it with the wrong role get a 403. Instructors only see their own classes' registers.
5. **The database enforces it too.** Composite foreign keys such as `(studio_id, user_id)` → `studio_user` mean a booking, credit or payment can only belong to someone in that studio, and a class's type and instructor must be in its own studio.

Every rule above has a test, including the 404s for other studios' records.

## Decisions

- **Credits as a ledger, not a balance.** Every credit granted, bought, spent, refunded or expired is its own row, and a balance is a sum. Rows can't be updated or deleted, check constraints tie each reason to its sign, and unique indexes allow one refund per booking and one purchase per payment.
- **Money only from the webhook.** Stripe's redirect back only shows a message. The signed `checkout.session.completed` event is the one place credits are added. Its event ID is stored in the same transaction as its effect, so a repeated event does nothing and a failure rolls back for Stripe to retry.
- **The last place, safely.** Booking locks the member's membership row, then the class, always in that order. The class lock stops two people taking the final place; the membership lock stops one person spending their last credit twice. `tests/Concurrency` proves it with two PHP processes booking at once, and both tests fail with the locks removed.
- **The waitlist books people automatically.** When a place opens, the next person with a credit is booked through the same action and emailed, rather than being offered the place for a time.
- **Timezones.** Weekly classes store the studio's local time ("18:30"), and each class gets a UTC `timestamptz` built from the local date. 18:30 stays 18:30 through the clock changes, and that's tested across March and October. Laravel drops a date's offset when binding it to a query, so studio-local bounds such as "start of this week" are converted to UTC first. An Auckland test caught that.
- **Weekly classes are ended, not edited.** Changing the time or instructor means ending one weekly class and adding another, so booked classes keep the details they were booked with. Ending one cancels and refunds any classes already generated after the last day.
- **No N+1 queries.** Lazy loading throws outside production. The owner's reports are aggregate queries, with tests that the query count doesn't grow with the data.
- **Postgres in tests, not SQLite,** so locks, transactions, partial indexes and check constraints behave as in production.
- **Small pull requests.** Each feature landed as a stack of small PRs into `staging`, each with its own tests.

## Running it locally

Needs PHP 8.4, Composer, Node 24 and Docker (for Postgres).

```bash
cp .env.example .env
docker compose up -d --wait
composer install
npm install
php artisan key:generate
php artisan migrate --seed
composer dev
```

`docker compose` starts Postgres 17 with two databases: `studio_booking_platform` for the app and `studio_booking_testing` for the tests.

`--seed` creates two demo studios, Harbour Yoga (London) and Copper Street Pilates (New York), with four weeks of history and four weeks ahead. Set `DEMO_LOGINS=true` in `.env` for one-click logins on the login page as Harbour Yoga's owner, an instructor and a member. To try buying credits, add Stripe test keys and forward webhooks with `stripe listen --forward-to <your-local-url>/stripe/webhook`.

## Checks

| Check                               | Command                |
| ----------------------------------- | ---------------------- |
| Code style (Pint)                   | `composer lint:check`  |
| Static analysis (Larastan, level 7) | `composer types:check` |
| Frontend lint and format            | `npm run check`        |
| Frontend types                      | `npm run types:check`  |
| Tests (Pest, against Postgres)      | `php artisan test`     |

CI runs all of them, plus a production build, on every pull request into `staging` and `main`. The `Concurrency` suite migrates a real database, because its two processes can't see data inside a test transaction.

## Deploying

See [docs/deploy.md](docs/deploy.md): the processes to run (web, queue worker, scheduler), production environment variables, Stripe webhook setup, and seeding the demo.

## Translations

All user-facing text is translatable. PHP uses `__('Text')`. Vue uses `trans('Text')` from `laravel-vue-i18n`. Both read `lang/{locale}.json`, keyed by the English text.

## Branches

Feature branches open pull requests into `staging`, and `staging` is released to `main`.
