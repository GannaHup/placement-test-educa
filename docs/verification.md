# Verification record

Tested on **27 November 2026** on macOS ARM64 with Docker running in Colima.

| Check | Observed result |
| --- | --- |
| Clean Compose startup | Built from the repository and initialized a fresh MySQL volume. The database became healthy and the application started. |
| Runtime | PHP 7.2.19. Composer's runtime platform check passed, including PDO MySQL, cURL, DOM, mbstring and XML. The dependency resolution reported no known security advisories at the time. |
| PHPUnit | **25 tests, 102 assertions passed** on PHP 7.2.19 against a separate MySQL 8.0.44 database. |
| Browser workflow | Chrome sign-in, mobile menu, product selection, quantity changes, server-calculated total, pending → failed → retry → successful mock payment, paid-order filter and logout passed. |
| Responsive layout | Captured login, dashboard, catalog, order creation, history, detail, checkout and result at 1440, 820 and 390 CSS pixels wide. The browser checks detected no page-wide horizontal overflow or uncaught JavaScript errors. |
| Webhook entry point | Signed HTTP callbacks updated the database through the webhook-only listener. It returned 404 for the login path and rejected GET and unsigned notifications. |
| Midtrans Sandbox | The PHP container fetched the public Snap.js asset over HTTPS with HTTP 200. Automated tests used deterministic REST responses for token creation, signatures, status verification and retry. An authenticated sandbox transaction and external webhook delivery still require the reviewer's local credentials and tunnel. |

## Current verification workflow

The table above records the 27 November 2026 audit. Its automated suites and fixture servers were removed on 30 November 2026 at the user's request; the recorded results are historical evidence, not instructions for the current source. Current verification uses `composer analyse` and manual checks documented in the root `checklist.md`. Existing audit evidence and screenshots are retained.

1. Start native development with `composer dev`. Register your own account or sign in with an existing one; no demo account is provided. A newly registered account should have no orders.
2. Select two notebooks and one pen from the seeded catalog. Compare the Rp 315.000 total on the form, order details, and checkout. Confirm that zero, negative, or fractional quantities cannot be submitted.
3. Check protected routes, logout, status filters, pagination, and ownership using accounts you control.
4. Configure Midtrans Sandbox keys and the public webhook URL as described in the root README. Complete a Sandbox payment manually, then compare the provider reference, amount, and final status with the application. Refresh the result and dashboard to check persistence. For a failed payment, verify that retry appears only when the previous checkout is closed.
5. Check desktop, tablet, and mobile layouts, keyboard navigation, drawer focus and Escape, password visibility, loading feedback, and error/empty states.

Record the date, environment, scenarios, and actual results of each manual review. The earlier automated results do not establish a new pass for later changes.
