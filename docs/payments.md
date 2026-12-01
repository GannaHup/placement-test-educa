# Payments and webhooks

Orderly uses Midtrans Sandbox with the keys supplied in the local environment. Create your own account through registration. Payment checks are performed manually through the provider's checkout; the application includes no local payment simulator or automated fixture server.

## Configure Midtrans Sandbox

1. Copy `.env.example` to `.env` if you have not created a configuration yet. In **Midtrans Sandbox → Settings → Access Keys**, copy the sandbox Server Key, Client Key and Signature Secret Key into their respective variables. Give the Server Key Snap checkout write access and Core transaction status read access. The application uses the Server Key only for backend HTTP Basic authentication, the Client Key for sandbox Snap.js, and the Signature Secret Key for webhook verification. Older merchant accounts may show the same value for the server and signature keys. Enter the value displayed for each field. [Midtrans Access Keys](https://docs.midtrans.com/docs/access-keys)
2. Set `APP_URL` to the URL used in the customer's browser, usually `http://localhost:8080`. Run `composer dev` for native development, or `docker compose up -d --build` for the optional Docker profile. Partially configured keys cause a checkout configuration error. Start a fresh order after switching providers. An open checkout remains bound to its original provider.
3. Forward the **webhook-only listener** with `cloudflared tunnel --url http://127.0.0.1:8081` or `ngrok http 8081`. Keep the tunnel running. Set the sandbox **Payment Notification URL** to `https://<your-tunnel-host>/webhooks/payment`. Port 8081 accepts POST on this path. The reviewer uses port 8080 for the application. When a temporary tunnel URL changes, update the notification URL. [Midtrans notification configuration](https://docs.midtrans.com/docs/https-notification-webhooks)
4. Create an order, start its checkout, open Snap, and use the [official sandbox testing instructions](https://docs.midtrans.com/docs/testing-payment-on-sandbox). Use test payment instruments exclusively. The result can remain pending until the verified notification is committed. Refresh the result and compare its reference with the transaction in the Sandbox dashboard. [Snap integration guide](https://docs.midtrans.com/docs/snap-snap-integration-guide)

The root [README](../README.md#midtrans-sandbox-checkout) contains the current key permissions, notification override, and tunnel setup.

## Lifecycle and retry

| Provider observation | Stored payment status and checkout behavior |
| --- | --- |
| Checkout reserved, channel pending, or capture under review | Pending. Repeat submissions reuse the same reference. |
| Settlement with success code and acceptable fraud result, or capture with success code and explicit fraud acceptance | Success. Set the paid timestamp once and disable further checkout for the order. |
| Channel denial or failure within an open Snap session | Failed. The application checks the existing session before allowing another checkout. Retry becomes available after the application confirms checkout closure. A verified later success can settle the original session. |
| Verified expiry or cancellation | Failed. Release the active checkout so a new reference can be created on the same order. |
| An unused Snap page has expired | On the next checkout POST, query Midtrans for the old reference. Release the session only after confirming expiry with no outstanding charge or a terminal provider outcome. |
| Unknown provider state, invalid signature or mismatched amount/currency | Preserve the recorded payment state. A temporary verification outage returns HTTP 503 so the provider can retry. |

Snap creation uses PHP cURL, a fixed sandbox URL, the server-calculated integer amount and a stable merchant reference. The order row lock and a unique generated MySQL column allow one open checkout per order. The application reserves the reference before making the external call. A short lease serializes creation and lets another request resume after an interruption. A retry after a timeout uses the same merchant reference.

The public webhook is independent of browser sessions and form CSRF. Midtrans notifications are checked using SHA-512 over the original order ID, status code, amount string and Signature Secret Key. The adapter then requests the current transaction status directly from the sandbox and checks the order reference, IDR amount and currency against the local payment. The raw payload is discarded. Verified duplicates return HTTP 200. Row locks and transition checks preserve a successful payment and its paid timestamp when deliveries arrive late. [Verification and retry guidance](https://docs.midtrans.com/docs/https-notification-webhooks) · [Snap multiple-attempt behavior](https://docs.midtrans.com/docs/snap-advanced-feature)

Browser callbacks only navigate to the result page. Refunds, chargebacks and post-settlement reversals fall outside this three-status assessment. An order without any payment appears as **Not started** in the UI and counts as unpaid.
