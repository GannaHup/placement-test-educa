# Orderly

Orderly is a PHP assessment app for placing multi-product orders, paying through Midtrans Sandbox with a Snap popup, and tracking verified payments in a private dashboard.

<table><thead><tr><th>Desktop</th><th>Tablet</th><th>Mobile</th></tr></thead><tbody><tr>
<td><img src="preview/dashboard-desktop.jpg" alt="Dashboard with order totals and payment history" width="100%"></td>
<td><img src="preview/dashboard-tablet.jpg" alt="Tablet dashboard with two columns of metrics" width="100%"></td>
<td><img src="preview/dashboard-mobile.jpg" alt="Mobile dashboard with collapsed navigation" width="100%"></td>
</tr></tbody></table>

## Native development

Use PHP 7.2.19–7.2.34, Composer 2, and MySQL 8.0. On an Apple Silicon Mac, install the runtime and start MySQL with Homebrew. Install Composer 2.11.3 using its verified installer if Composer is missing. [Composer installer](https://getcomposer.org/download/)

```sh
brew tap shivammathur/php
brew install shivammathur/php/php@7.2 mysql@8.0
export PATH="$(brew --prefix php@7.2)/bin:$(brew --prefix mysql@8.0)/bin:$PATH"
brew services start mysql@8.0
git clone https://github.com/GannaHup/Skilltest.git
cd Skilltest
cp .env.example .env
composer install
composer check-platform-reqs
```

On a new MySQL instance, run the following as a database administrator. Match the local account password to `DB_PASSWORD` in `.env`. PHP 7.2 uses the legacy MySQL authentication plugin for this loopback account.

```sql
CREATE DATABASE orderly CHARACTER SET utf8mb4;
CREATE USER 'orderly'@'127.0.0.1'
  IDENTIFIED WITH mysql_native_password BY 'orderly-local-only';
GRANT ALL ON orderly.* TO 'orderly'@'127.0.0.1';
```

```sh
composer db:migrate
composer db:seed
composer dev
```

Open [Create account](http://127.0.0.1:8080/register) and register with your name, email, password, and password confirmation. Registration signs you in automatically; returning users can use [Sign in](http://127.0.0.1:8080/login). The seeder creates the product catalog. `composer dev` starts the browser and webhook listeners together. Ctrl-C stops both. To change ports, set `APP_PORT`, `WEBHOOK_PORT`, and the matching browser `APP_URL`.

Email addresses are normalized to lowercase and must be unique. Passwords require at least eight characters and at most 72 bytes, and are stored as bcrypt hashes. Registration permits eight attempts per IP per ten minutes. Each account owns its own orders and payment history. Migration `009_remove_default_account` removes the former default account and its trial orders, items, and payments from existing installations.

## Midtrans Sandbox checkout

1. Open the **Sandbox** Midtrans dashboard, then **Settings → Access Keys → Payment**. Set `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, and `MIDTRANS_SIGNATURE_SECRET_KEY` in the local `.env` from the corresponding dashboard fields. Generate the Server Key with **Snap Checkout: Write**, **Core API: Read**, and **Cancel transaction: Write**. The Signature Secret Key verifies webhooks and is separate from the Server Key used for API authentication. [Midtrans access keys](https://docs.midtrans.com/docs/access-keys)
2. Start Orderly with `composer dev`. For webhook delivery during local development, run `cloudflared tunnel --url http://127.0.0.1:8081` or `ngrok http http://127.0.0.1:8081`. Set `MIDTRANS_NOTIFICATION_URL` to the assigned HTTPS address followed by `/webhooks/payment`. Keep the tunnel running and update the value when its address changes.
3. Orderly sends `X-Override-Notification` with each new Snap transaction when that URL is configured. You can also configure the public endpoint under **Settings → Configuration → Payment Notification URL** in the Sandbox dashboard. [Midtrans notification settings](https://docs.midtrans.com/reference/handle-notifications)
4. Register or sign in with `APP_ENV=development`, order two Dot Grid Notebooks and one Brass Ballpoint Pen, and confirm **Rp 315.000**. Start checkout and select **Pay with Midtrans**. Complete a Sandbox payment in the Snap popup. Orderly opens the result page and confirms its status through the server.
5. A verified failure opens the failed result. Retry becomes available after the failed Snap session is closed. Closing the popup lets you continue the same checkout. A pending result provides **Continue payment** to reopen Snap.

The browser checks status every three seconds, and the server limits automatic provider checks to one per five seconds per payment. Webhooks update payment status independently. Frontend callbacks and URL query parameters trigger confirmation through the server. The order and dashboard show persisted payment status.

DANA may return its Transaction ID as `order_id` in the Core status response. When a merchant-reference lookup cannot find the charge, Orderly reads the stored Snap session to discover its Transaction ID, then checks the authenticated Core status. The session token, merchant reference, Transaction ID, merchant, amount, and currency must match before the DANA reference is normalized and the payment is updated. A missing or unavailable confirmation keeps the payment pending. [Midtrans status lookup](https://docs.midtrans.com/reference/get-transaction-status)

The same checkout token is reused while active. A lost token response keeps the merchant reference and a short creation lease. Recovery checks Midtrans status before requesting a token for that same reference. To reconcile an existing payment manually, run `composer payment:reconcile -- PAY-reference`. [Midtrans transaction status](https://docs.midtrans.com/reference/get-transaction-status)

Updates preserve payment histories belonging to registered accounts. Review open attempts before switching providers with `SELECT provider_reference, provider FROM payments WHERE checkout_open = 1;`. An order with an open attempt must be resolved through its original provider before another provider can start payment.

## Architecture and payment setup

- Slim 3 routes, controllers, session middleware, CSRF checks, and ownership checks protect the browser workflow. PHP-DI assembles their dependencies in `bootstrap/app.php`. Files in `config/` return settings arrays.
- Services calculate prices from the catalog and commit order item snapshots through Medoo. A user owns orders, each order owns items and payment attempts, and a unique database constraint allows one open checkout per order. Versioned SQL lives in `database/migrations/`. Use `composer db:status` to inspect migration history.
- The Midtrans gateway in `app/Services/Payment/` uses the cURL client in `app/Lib/Http/`. Webhook signatures use `MIDTRANS_SIGNATURE_SECRET_KEY`; a missing secret returns 503 and an invalid signature returns 403. Each result is checked against the authenticated status API and the order amount. Services handle checkout reservations, status transitions, cancellation and retries. [Midtrans signature verification](https://docs.midtrans.com/docs/access-keys)
- Blade renders layouts, pages, and components from `app/Views/`. Bootstrap, fonts, icons, and JavaScript ship with the source. Blade cache and rotating JSON logs live under `storage/`. Error responses include an `X-Request-ID` matching the terminal and file logs.

## Docker and packaging

For review on **exactly PHP 7.2.19**, stop native listeners using the same ports, then run `docker compose up -d --build`. Compose starts Apache and MySQL 8.0.44, applies migrations, and seeds the product catalog in development. An existing Docker volume keeps its original database password. Set `DOCKER_DB_PASSWORD` if it differs from native `DB_PASSWORD`.

Run `composer package` with Python 3 installed to build `dist/orderly.zip`. The archive contains application source, Composer manifests and lockfile, local assets, configuration examples, and the audit checklist. Install the PHP packages with `composer install` after extraction.

## Static analysis and manual verification

```sh
composer analyse
```

PHPStan 1.12.32 checks application PHP at level 4 against the PHP 7.2.19 target. Blade pages and browser interactions are checked manually. Automated test suites, fixture servers, PHPUnit, and Playwright were removed at the user's request; application assets require no frontend build step.

Use the [manual verification checklist](checklist.md#12-manual-functional-verification) to review registration/login/logout, product selection and quantity validation, order totals, filtering, and ownership. For payment checks, follow the Midtrans Sandbox instructions above with your own account and credentials; compare the provider's status with the order and dashboard, including refresh and retry. Review navigation, validation feedback, and checkout on desktop and mobile. No demo login is provided.

Earlier test results and screenshots remain historical evidence in the [audit checklist](checklist.md). They describe the version and environment recorded at the time; the automated runners are no longer included. Existing audit reports under `storage/qa/` are local artifacts, while PHPStan writes its cache to `storage/cache/phpstan`.

For the assessment production profile, set `APP_ENV=production`, use HTTPS with document root `public/`, supply database and sandbox credentials through the environment, and give the web user write access to `storage/cache/blade` and `storage/logs`. This profile enables secure cookies and generic errors. Accounts are created through registration. Public deployment requires a supported PHP runtime and dependencies. [PHP support lifecycle](https://www.php.net/eol.php)

Before contributing changes, run static analysis and complete the relevant manual checks. Third-party assets include their licenses. The repository has no separate application license.
