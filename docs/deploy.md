# Deploying

The demo is hosted on **[Laravel Cloud](#laravel-cloud)** (Starter plan). The rest of this guide applies to any Laravel host that gives you PHP 8.4, PostgreSQL, a queue worker and the scheduler.

## What runs

| Process      | Command                                              | Why                                                                                                   |
| ------------ | ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Web          | PHP-FPM or the host's web runtime, serving `public/` | The app and the API                                                                                   |
| Queue worker | `php artisan queue:work --tries=3 --max-time=3600`   | Emails, filling places from the waitlist, refunds when a class is cancelled, generating the timetable |
| Scheduler    | `php artisan schedule:run` every minute              | See below                                                                                             |

Scheduled tasks (`routes/console.php`):

| Task                                                                           | When         |
| ------------------------------------------------------------------------------ | ------------ |
| `timetable:generate`: keep four weeks of classes on every timetable            | Daily, 02:00 |
| `bookings:send-reminders`: email people booked on a class in the next 24 hours | Hourly       |
| `queue:report-failed`: log jobs that failed in the last hour as errors         | Hourly       |
| `queue:prune-failed`: delete failed jobs older than a week                     | Daily        |

Every task runs on the hour, so a host that hibernates idle apps wakes at most 24 times a day. Keep new tasks on the hour too: `tests/Feature/Deploy/ScheduleWakeUpsTest.php` fails otherwise.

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

## Laravel Cloud

The Starter plan is enough for the demo: one app replica that hibernates when idle, so a quiet demo costs little. Check Postgres pricing on [the pricing page](https://laravel.com/cloud/pricing) before creating the database.

1. **Create the app** from the GitHub repository. Deploy from `main`; optionally add a `staging` environment from `staging`.
2. **Attach a Serverless Postgres database.** Cloud injects `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. Don't set them yourself.
3. **Set the PHP version to 8.4 and Node to 24** in the environment settings.
4. **Build commands.** Composer installs first, because the Vite build runs `php artisan wayfinder:generate`:

    ```bash
    composer install --no-dev --optimize-autoloader
    npm ci
    npm run build
    php artisan optimize
    ```

5. **Deploy command:** `php artisan migrate --force`. Migrations go here, not in the build commands, so they run just before the new release goes live.
6. **Queue:** add a background process on the app cluster running `php artisan queue:work --tries=3 --max-time=3600`, with `QUEUE_CONNECTION=database`. It hibernates with the app and costs no extra compute. Cloud restarts it on each deploy.
7. **Scheduler:** turn on the **Scheduler** toggle on the app cluster. Cloud runs `schedule:run` every minute and wakes a hibernating environment to do it.
8. **Environment variables:** as in [Environment](#environment), leaving out the `DB_*` ones. The app is only reachable through Cloud's edge, so `TRUSTED_PROXIES=*`. Set `APP_URL` to the Cloud URL (or a custom domain, if your plan allows one).
9. **Deploy**, then seed the demo once from the environment's **Commands** tab: `php artisan db:seed --force`.
10. **Stripe:** add the webhook at `https://<cloud-url>/stripe/webhook`, as in [Stripe](#stripe).
11. **Check:** try each one-click login, buy a pack with the test card, and confirm the credits arrive and the webhook delivery succeeded.

### Keeping the bill capped

The plan is $5 a month with $5 of usage included. Everything beyond that is usage, so cap it:

| Setting                                   | Value                                                                  | Why                                                                                                                                                            |
| ----------------------------------------- | ---------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Spending limit** (organisation billing) | The most you'll pay in a month, e.g. $10                               | A hard cap. At the limit Cloud pauses compute, so the demo goes offline until you raise it or the next billing month starts. Usage alerts go out on the way up |
| **Hibernation**                           | On, with the shortest sleep timeout                                    | Compute is only billed while the app is awake                                                                                                                  |
| **Compute**                               | Smallest Flex size, 1 replica, autoscaling off                         | Traffic can't scale it up                                                                                                                                      |
| **Postgres**                              | Serverless Postgres with hibernation on and the smallest compute size  | The database sleeps too when nothing queries it                                                                                                                |
| **Queue**                                 | A background process on the app cluster, not a separate worker cluster | No extra compute                                                                                                                                               |
| **Cache, KV, object storage**             | None                                                                   | The app uses the database for cache, sessions and queue                                                                                                        |

Other usage the app can't create:

- **Stripe is in test mode**, so nothing is charged.
- **`MAIL_MAILER=log`**, so no mail provider is involved.
- **Scheduled tasks run only on the hour.** That's 24 wake-ups a day at most, enforced by a test.

**Checking it:**

1. Before the first deploy, set the spending limit and confirm the usage alerts in billing.
2. After a day, open the environment's metrics: the app should show as hibernating between the hourly tasks and visits. If it never sleeps, look for something waking it, such as an uptime monitor pinging it or a task not on the hour.
3. After a day and again after a week, check the usage page and project the month. Lower the spending limit or the sizes if it's heading over the plan.

## When something goes wrong

- **Failed jobs** are logged as errors every hour, each with the command to retry it. List them with `php artisan queue:failed` and retry with `php artisan queue:retry <uuid>`. The refund, waitlist and timetable jobs are safe to retry: each checks whether its work is already done. A retried email job sends that email again.
- **Stripe** shows each webhook delivery and its response. A failed delivery is retried by Stripe, and a repeated event is ignored.
