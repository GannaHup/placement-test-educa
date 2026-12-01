# Recording the Orderly demo

Allow about four minutes. Run `composer db:migrate` and `composer db:seed`, then start Orderly with `composer dev` in development mode. Configure Midtrans Sandbox and its webhook tunnel using the README. Register your own account, or sign in with an account you already created; no demo account is provided. Capture the browser window. Keep terminals containing environment settings and the Midtrans credentials dashboard out of the recording.

| Time | On screen | Explain |
| --- | --- | --- |
| 0:00–0:30 | Sign in and open Dashboard. | Metrics belong to this user. A new installation starts with zero orders. |
| 0:30–1:10 | Open Products. Select Dot Grid Notebook, set quantity to 2, add one Brass Ballpoint Pen, then create the order. | The total is **Rp 315.000**. The server uses database prices and stores an item snapshot. |
| 1:10–1:50 | Open Pay now → Start Midtrans checkout → Pay with Midtrans. Choose a Sandbox payment method and observe the pending result. | The result is confirmed through the server; frontend callbacks cannot mark an order as paid. |
| 1:50–2:30 | Show a Sandbox payment that has failed or expired, then retry once checkout closure is confirmed. | The order keeps its number and total. The new checkout has its own payment reference. |
| 2:30–3:10 | Complete a payment manually in Midtrans Sandbox. Return to the order details and dashboard. | Payment attempts appear in history. Paid orders increase by one and successful payment amount increases by Rp 315.000. |
| 3:10–3:45 | Filter Orders by Paid, narrow the browser to a phone width, open the navigation, then sign out. | The order filter and mobile navigation work. A protected page redirects to sign-in after logout. |

Use the [payment guide](payments.md) for Sandbox setup. Record pending, failed, and successful payments on separate Sandbox orders if the selected method requires it. Keep the application and webhook tunnel running throughout. The earlier local mock flow and automated QA commands are no longer available.
