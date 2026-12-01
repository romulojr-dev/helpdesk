# Deployment

One free Render web service, built from the `Dockerfile`, with an Aiven free MySQL database. The container runs Apache, a queue worker and the scheduler.

## First deployment

1. **Aiven:** create a free MySQL service. Note the host, port, database, user and password, and download the CA certificate.
2. **App key:** run `php artisan key:generate --show` and keep the output.
3. **Render:** create a Blueprint from this repository. It reads `render.yaml` and asks for these values:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | the key from step 2 |
   | `APP_URL` | the service address, such as `https://helpdesk.onrender.com`. The web server's redirects go there too |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from Aiven |

4. **Certificate:** in the service's Environment page, add a secret file named `mysql-ca.pem` holding the Aiven CA certificate. The first deploy fails until it exists.

If the log says `Cannot connect to MySQL using SSL` and `no valid certs found`, the secret file does not hold a readable certificate. Paste the whole CA certificate again, from the `BEGIN CERTIFICATE` line to the `END CERTIFICATE` line.

On every start the container caches the configuration, runs migrations and seeds the catalog and, because `DEMO_MODE` is `true`, the demo data. Seeding twice changes nothing.

Render deploys `main` again once the CI checks pass.

## Demo reset

While `DEMO_MODE` is `true`, the tickets and exports return to the seeded demo data once a day: the app checks every 15 minutes and at start-up, so a sleeping service catches up when it wakes. Accounts are kept. To reset by hand:

```bash
php artisan demo:reset
```

It refuses to run when demo mode is off.

## Health and error reporting

- `/health` returns 200 while the database answers and queued jobs are being picked up, and 503 otherwise. A job that has been ready for 10 minutes without a worker counts as a failure. Point an uptime monitor at it. Render's own check uses `/up`, which does not depend on the database, so that a slow database cannot block a deploy.
- Create a free Sentry project for Laravel and enter its DSN as `SENTRY_LARAVEL_DSN`.
- To confirm that production errors arrive, set `SENTRY_TEST_ON_START` to `true`, redeploy, check Sentry for the test error, then set it back to `false`.

## Urgent ticket alerts

Optional. When staff make an unfinished ticket urgent, a queued job posts its number, subject, category, handler and link to a chat channel. A ticket alerts at most once an hour.

1. Create an incoming webhook: in Discord, under the channel's Integrations settings; in Slack, through an app with Incoming Webhooks turned on.
2. Enter the address as `HELPDESK_ALERT_WEBHOOK_URL`. On a service made before this setting existed, add the variable in the Environment page.

Treat the address as a password, since anyone holding it can post to the channel. On a public demo, visitors write the ticket subjects, so use a channel made for this. Mentions and formatting in them are switched off.

## Limits of the free plan

- The service sleeps after 15 idle minutes and takes about a minute to wake.
- Queued jobs run only while it is awake.
- Mail is written to the log, not sent.
- Local files are lost on restart.

## Try the image locally

With the local services running (`docker compose up -d`):

```bash
docker build -t helpdesk .
docker compose exec mysql mysql -uroot -psecret -e "create database if not exists helpdesk_image"
docker run --rm -p 10000:10000 --network ticketing-system_default \
  -e APP_KEY="$(php artisan key:generate --show)" \
  -e APP_ENV=production -e APP_URL=http://localhost:10000 \
  -e DB_HOST=mysql -e DB_DATABASE=helpdesk_image -e DB_USERNAME=root -e DB_PASSWORD=secret \
  -e MAIL_MAILER=log -e LOG_CHANNEL=stderr -e DEMO_MODE=true \
  helpdesk
```

The app is then at http://localhost:10000. The network name follows the project folder; `docker network ls` shows it.
