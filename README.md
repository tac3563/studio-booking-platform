# Studio Booking Platform

A multi-tenant booking platform for small studios (yoga, pilates, climbing, gyms): timetables, class credits, bookings, waitlists and Stripe payments.

**Stack:** Laravel, Vue 3 + Inertia (Laravel's Vue starter kit), TypeScript, PostgreSQL, Pest, Larastan, Pint, GitHub Actions.

**Status:** in development, in small, tested pull requests. Case study: [tomcoxdev.co.uk/projects/studio-booking-platform](https://tomcoxdev.co.uk/projects/studio-booking-platform)

## Design decisions

- **One database, scoped by studio.** Every studio's data carries a `studio_id`, filtered by a global scope, with route model binding scoped to the studio and a policy on every action. Studios live in the path (`/s/{studio}`) rather than on subdomains, so deploys need no wildcard DNS or certificates.
- **Credits as a ledger, not a balance.** Every credit given, spent, refunded or expired is its own row, and a balance is a sum, so it can always be traced and audited.
- **Money only from the webhook.** Stripe's redirect back only shows a message. The `checkout.session.completed` webhook is the one place credits are added, and each event id is stored with a unique constraint, so a retried event does nothing.
- **The last spot.** Booking runs in a transaction with `lockForUpdate` on the session row, so two people can't both take the final place.
- **Timezones.** Schedules are stored in the studio's local time and each session gets a UTC start, so an 18:30 class stays at 18:30 through the clock changes.
- **A rule, a test.** Every business rule has a Pest feature test named after it, run against Postgres in CI.

## Running it locally

Needs PHP 8.4, Composer, Node 24 and Docker (for Postgres).

```bash
cp .env.example .env
docker compose up -d --wait
composer install
npm install
php artisan key:generate
php artisan migrate
composer dev
```

`docker compose` starts Postgres 17 with two databases: `studio_booking_platform` for the app and `studio_booking_testing` for the tests.

## Checks

| Check                               | Command                |
| ----------------------------------- | ---------------------- |
| Code style (Pint)                   | `composer lint:check`  |
| Static analysis (Larastan, level 7) | `composer types:check` |
| Frontend lint and format            | `npm run check`        |
| Frontend types                      | `npm run types:check`  |
| Tests (Pest, against Postgres)      | `php artisan test`     |

CI runs all of them, plus a production build, on every pull request into `staging` and `main`.

## Translations

All user-facing text is translatable. PHP uses `__('Text')`; Vue uses `trans('Text')` (or `$t('Text')` in templates) from `laravel-vue-i18n`. Both read `lang/{locale}.json`, keyed by the English text.

## Branches

Feature branches open pull requests into `staging`; `staging` is released to `main`.
