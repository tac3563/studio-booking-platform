# Deploying

The app runs on any Laravel host that gives you PHP 8.4, PostgreSQL, a queue worker and the scheduler, such as Laravel Cloud or Forge. These steps don't depend on the host.

## What runs

| Process      | Command                                              | Why                                                                                                   |
| ------------ | ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Web          | PHP-FPM or the host's web runtime, serving `public/` | The app and the API                                                                                   |
| Queue worker | `php artisan queue:work --tries=3 --max-time=3600`   | Emails, filling places from the waitlist, refunds when a class is cancelled, generating the timetable |
| Scheduler    | `php artisan schedule:run` every minute              | See below                                                                                             |

Scheduled tasks (`routes/console.php`):

| Task                                                                           | When             |
| ------------------------------------------------------------------------------ | ---------------- |
| `timetable:generate`: keep four weeks of classes on every timetable            | Daily, 02:00     |
| `bookings:send-reminders`: email people booked on a class in the next 24 hours | Every 15 minutes |
| `queue:report-failed`: log jobs that failed in the last hour as errors         | Hourly           |
| `queue:prune-failed`: delete failed jobs older than a week                     | Daily            |

The queue uses the database (`QUEUE_CONNECTION=database`), so it needs no Redis. Restart the worker on each deploy (`php artisan queue:restart`), or it keeps running the old code.

## Environment

Start from `.env.example`. For production, change these:

| Variable                | Value                                                                                                                                                        |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `APP_ENV`               | `production`                                                                                                                                                 |
| `APP_DEBUG`             | `false`                                                                                                                                                      |
| `APP_KEY`               | `php artisan key:generate --show`                                                                                                                            |
| `APP_URL`               | The public URL, with `https://`                                                                                                                              |
| `DB_*`                  | The PostgreSQL database                                                                                                                                      |
| `TRUSTED_PROXIES`       | `*` if the app is only reachable through the host's load balancer, otherwise its addresses. Without it, the API's per-IP rate limit sees one IP for everyone |
| `STRIPE_SECRET`         | A test-mode secret key (`sk_test_…`) for the demo                                                                                                            |
| `STRIPE_WEBHOOK_SECRET` | The signing secret of the webhook below (`whsec_…`)                                                                                                          |
| `MAIL_MAILER`           | `log` for the demo, since seeded emails are undeliverable; a real mailer otherwise                                                                           |
| `DEMO_LOGINS`           | `true` only for the public demo. Anyone can then sign in as the demo accounts                                                                                |

`APP_ENV=production` also turns off the lazy-loading check, so a missed N+1 costs a query rather than an error page.

## Each deploy

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

## Stripe

1. In the Stripe dashboard, in test mode, add a webhook endpoint at `https://<your-domain>/stripe/webhook`.
2. Send it `checkout.session.completed` and `checkout.session.expired`.
3. Put its signing secret in `STRIPE_WEBHOOK_SECRET`.

Credits are only added by the webhook, so check it shows deliveries succeeding. Pay with Stripe's test card `4242 4242 4242 4242`, any future date and any CVC.

## The demo

Seed two fictional studios, Harbour Yoga and Copper Street Pilates, once:

```bash
php artisan db:seed --force
```

With `DEMO_LOGINS=true`, the login page offers one-click logins as Harbour Yoga's owner, an instructor and a member. Visitors change the demo's data as they use it. To reset it, run `php artisan migrate:fresh --seed --force`, which **deletes everything** in the database.

## When something goes wrong

- **Failed jobs** are logged as errors every hour, each with the command to retry it. List them with `php artisan queue:failed` and retry with `php artisan queue:retry <uuid>`. The refund, waitlist and timetable jobs are safe to retry: each checks whether its work is already done. A retried email job sends that email again.
- **Stripe** shows each webhook delivery and its response. A failed delivery is retried by Stripe, and a repeated event is ignored.
