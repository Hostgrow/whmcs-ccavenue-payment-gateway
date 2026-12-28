# CCAvenue Payment Gateway for WHMCS

**A WHMCS payment gateway module to accept cards, UPI, netbanking and wallets on WHMCS invoices through CCAvenue (non-seamless hosted checkout). Built by HOSTGROW.**

![WHMCS](https://img.shields.io/badge/WHMCS-8.x-1f6feb)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.0.0-16a34a)
![Currency](https://img.shields.io/badge/currency-INR-f59e0b)

Upload the files, activate **CCAvenue** in WHMCS, paste your CCAvenue credentials, and your clients can pay invoices with CCAvenue. You don't need to edit any code.

> **Download:** get `whmcs-ccavenue-payment-gateway-v1.0.0.zip` from the **Releases** page of this repository, extract it in your WHMCS root folder, then follow Installation below. The module is free (MIT); you only need your own CCAvenue merchant account.
>
> **More free WHMCS payment gateways by HOSTGROW:** [Razorpay](https://github.com/Hostgrow/whmcs-razorpay-payment-gateway), [PhonePe](https://github.com/Hostgrow/whmcs-phonepe-payment-gateway), [PayU](https://github.com/Hostgrow/whmcs-payu-payment-gateway), [Cashfree](https://github.com/Hostgrow/whmcs-cashfree-payment-gateway), [Instamojo](https://github.com/Hostgrow/whmcs-instamojo-payment-gateway), [Stripe](https://github.com/Hostgrow/whmcs-stripe-payment-gateway), [PayPal](https://github.com/Hostgrow/whmcs-paypal-payment-gateway), [Paytm](https://github.com/Hostgrow/whmcs-paytm-payment-gateway). Also see [WABA by Hostgrow for WHMCS](https://github.com/Hostgrow/hostgrowwaba-whmcs) and [HOSTGROW SMS for WHMCS](https://github.com/Hostgrow/hostgrowsms-whmcs).

---

## Contents

1. [Features](#features)
2. [How it works](#how-it-works)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Getting your CCAvenue credentials](#getting-your-ccavenue-credentials)
7. [Currency](#currency)
8. [Test payment](#test-payment)
9. [Going live](#going-live)
10. [Error 10002 Merchant Authentication failed](#error-10002-merchant-authentication-failed)
11. [What the customer sees](#what-the-customer-sees)
12. [How payments are verified](#how-payments-are-verified)
13. [No duplicate payments](#no-duplicate-payments)
14. [Logs](#logs)
15. [CCAvenue API used](#ccavenue-api-used)
16. [File structure](#file-structure)
17. [Security](#security)
18. [Troubleshooting](#troubleshooting)
19. [Upgrading, deactivating and removing](#upgrading-deactivating-and-removing)
20. [FAQ](#faq)
21. [Changelog](#changelog)
22. [Support](#support)
23. [License](#license)

---

## Features

- **Pay Now button on every invoice.** Clients click **Pay Now (CCAvenue)** on the invoice page. The customer is sent to the CCAvenue hosted payment page with an encrypted request and comes back to WHMCS with an encrypted response.
- **Amount always comes from WHMCS.** Only the invoice ID leaves the browser. The module reads the balance from WHMCS on the server, so the amount cannot be changed by the customer.
- **Server-side verification.** The payment is confirmed with CCAvenue before the invoice is marked paid (see [How payments are verified](#how-payments-are-verified)).
- **Amount and currency check.** If the paid amount does not match the invoice balance, nothing is applied and the log says *Amount Mismatch*.
- **No duplicate payments.** The same transaction is never applied twice, even if the customer refreshes the page.
- **Works with "Convert To For Processing".** Bill clients in any WHMCS currency and charge in the gateway currency.
- **Clear result pages in English.** *Payment Successful*, *Payment Failed* or *Payment Pending*, then an automatic redirect to the client area.
- **Test mode for safe testing**, and separate live credentials.
- **Full logging.** Every result in the Gateway Transaction Log; every API call in the Module Log with secrets masked.
- **Plays well with other gateways.** Each gateway is a separate module and they can all be active together.
- **Shows in Apps & Integrations** with its name, description and developer (from `whmcs.json`).

---

## How it works

```mermaid
sequenceDiagram
    participant C as Customer browser
    participant W as WHMCS
    participant M as Module (pay.php)
    participant G as CCAvenue
    participant CB as Module (callback)
    W->>M: POST pay.php (invoice ID only)
    M->>M: Build merchant data, encrypt (AES-128-CBC)
    M->>C: Auto-submit encRequest + access_code
    C->>G: POST transaction.do?command=initiateTransaction
    C->>G: Customer pays
    G->>CB: POST encResp
    CB->>CB: Decrypt with the Working Key, check status, amount, invoice
    CB->>W: addInvoicePayment() → invoice Paid
```

1. The client opens an unpaid invoice whose payment method is **CCAvenue** and clicks **Pay Now (CCAvenue)**.
2. The browser posts only the **invoice ID** to `pay.php`. The module checks that the invoice is unpaid, uses this payment method and belongs to the signed-in client.
3. The module reads the **balance** from WHMCS, converts it if *Convert To For Processing* is set, and starts the payment with CCAvenue.
4. The client pays on CCAvenue.
5. CCAvenue sends the client back to the module's callback file. The module **verifies the payment with CCAvenue** and checks the amount.
6. The module calls WHMCS `addInvoicePayment()`. WHMCS marks the invoice paid and runs its usual steps: service activation, emails and receipts.
7. The client sees a result page and is sent to the client area (`clientarea.php`).

---

## Requirements

| Item | Needed |
|---|---|
| WHMCS | 8.x |
| PHP | 7.4 or newer, with the **cURL**, **OpenSSL** and **JSON** extensions |
| WHMCS System URL | Public **HTTPS** address (System Settings → General Settings → *WHMCS System URL*). All return URLs are built from it. |
| Outgoing HTTPS | WHMCS server → CCAvenue API (port 443) |
| CCAvenue account | Active merchant account with API credentials |

---

## Installation

1. **Download** the latest release zip from the **Releases** page, or clone this repository.
2. **Upload** the `modules` folder into your WHMCS root folder (where `configuration.php` is). The files go here:

   ```
   <your-whmcs>/modules/gateways/ccavenue.php
   <your-whmcs>/modules/gateways/ccavenue/
   <your-whmcs>/modules/gateways/callback/ccavenue.php
   ```

   If you use the release zip, extract it in the WHMCS root folder. It already contains `modules/gateways/…`. No existing WHMCS file is replaced.

3. In WHMCS admin open **System Settings → Payment Gateways** (WHMCS 7: *Setup → Payments → Payment Gateways*).
4. Open the **All Payment Gateways** tab and click **CCAvenue**. It moves to *Manage Existing Gateways*.
5. Fill in the settings (next section) and click **Save Changes**.
6. Make a small test invoice, open it in the client area and pay it (see [Test payment](#test-payment)).

---

## Configuration

Go to **System Settings → Payment Gateways → Manage Existing Gateways → CCAvenue**.

| Setting | Required | What to enter |
|---|---|---|
| **Show on Order Form** | No | WHMCS setting. Tick to offer the gateway at checkout. |
| **Display Name** | Yes | The name clients see, e.g. `CCAvenue` or `UPI / Cards (CCAvenue)`. |
| **Merchant ID** | Yes | CCAvenue Dashboard → **Settings → API Keys**. Digits only. |
| **Access Code** | Yes | From the same page, for **this website URL**. |
| **Working Key** | Yes | 32 characters, from the same row as the Access Code. |
| **Test Mode** | — | Tick to use `test.ccavenue.com`. Untick for `secure.ccavenue.com`. |
| **Convert To For Processing** | If needed | WHMCS setting. See [Currency](#currency). |

**Test Mode ticked = test.ccavenue.com, unticked = secure.ccavenue.com.** Access Code and Working Key are different for test and live, and each pair is linked to one registered website URL.

---

## Getting your CCAvenue credentials

1. Sign in to the CCAvenue merchant dashboard (MARS).
2. Open **Settings → API Keys**.
3. Find the row for the website URL where WHMCS runs (for example `https://billing.example.com`).
4. Copy the **Merchant ID**, and the **Access Code** and **Working Key** from that row.
5. If your WHMCS URL is not listed, ask CCAvenue to register it and generate keys for it.

Keep the secret values private. They are stored in the WHMCS gateway settings and are masked in the Module Log.

---

## Currency

INR by default. The module sends the invoice currency (or the **Convert To For Processing** currency); other currencies need multi-currency enabled on your CCAvenue account.

How conversion works:

- In the gateway settings, **Convert To For Processing** picks the currency sent to the gateway.
- The module converts the invoice balance with the WHMCS exchange rate (System Settings → Currencies).
- After a verified payment, the **full invoice balance** is applied in the client's own currency.

---

## Test payment

1. Put **Test Mode** on and enter test credentials in the gateway settings.
2. Create a small invoice for a test client (Billing → Create Invoice), with this gateway as the payment method.
3. Log in as the client (or use *Login as Client*), open the invoice and click **Pay Now (CCAvenue)**.
4. Use the test card details CCAvenue provides with your test credentials.
5. You should see **Payment Successful**, and the invoice should be **Paid**.
6. Check **Billing → Gateway Transaction Log**: there should be a *Success* row.

---

## Going live

- [ ] Test Mode is **off** and **live** credentials are saved
- [ ] WHMCS System URL is your public **https://** address
- [ ] The Access Code and Working Key are the **live** pair for the exact website URL where WHMCS runs.
- [ ] Your server or CDN does not send `Referrer-Policy: no-referrer` (CCAvenue checks the domain the request comes from).
- [ ] A small real payment works and the invoice is marked paid (refund it afterwards in the gateway dashboard)
- [ ] Module debug logging is switched off again (Utilities → Logs → Module Log)

---

## Error 10002 Merchant Authentication failed

CCAvenue shows this error when it cannot match the request to your account. It does not say which value is wrong. Check, in this order:

1. **Merchant ID**: digits only, exactly as in Settings → API Keys.
2. **Access Code** and **Working Key** come from the **same row**, and that row is for the **website URL where WHMCS runs**. Keys for another site (for example your main website) do not work.
3. **Test Mode** matches the keys: live keys with Test Mode **off**, test keys with Test Mode **on**.
4. The WHMCS address is **registered** with CCAvenue. If it is not in the API Keys list, ask CCAvenue support to add it.
5. Your server, CDN or security plugin does not add `Referrer-Policy: no-referrer`. The module's payment page asks the browser to send the referrer, but a stricter server header can still block it.

To see exactly what is sent: turn on **Utilities → Logs → Module Log → Enable Debug Logging**, start a payment, and open the `ccavenue` → `initiate_request` entry. `merchant_data` shows the Merchant ID, amount and redirect URL (keys are not logged).

If the Order ID shows on the CCAvenue error page, the Working Key decrypted the request correctly, so look at the Merchant ID and the registered URL.

---

## What the customer sees

| When | What the client sees |
|---|---|
| Invoice page | A **Pay Now (CCAvenue)** button. |
| Starting the payment | The customer is sent to the CCAvenue hosted payment page with an encrypted request and comes back to WHMCS with an encrypted response. |
| Paid and verified | **Payment Successful** page, then redirect to the client area. |
| Failed, cancelled or amount mismatch | **Payment Failed** page, with a note to contact support if money was debited. |
| Not final yet | **Payment Pending** page. The invoice is updated when the payment is confirmed. |
| Problem before payment starts | **Unable to Start Payment** page with a short reason and a **Back to Client Area** button. Details for the admin go to the Activity Log. |

Result pages redirect after 5 seconds to `{WHMCS System URL}clientarea.php`, for example `https://billing.example.com/clientarea.php`.

---

## How payments are verified

The invoice is marked paid only when every check passes:

1. The response is **decrypted with your Working Key**. A forged or tampered `encResp` cannot be decrypted and is rejected.
2. `order_status` must be `Success`.
3. The order ID and `merchant_param1` must point to the same invoice.
4. The **amount** and currency must equal the invoice balance.

Order IDs look like `INV147T179727609838`: `INV` + WHMCS invoice ID + `T` + time. You can search for them in the gateway dashboard.

---

## No duplicate payments

Before applying a payment, the module checks whether the CCAvenue transaction ID is already recorded in WHMCS. If it is, nothing is added. This protects you when the customer refreshes the result page, presses Back, or the gateway calls the callback more than once.

If a payment arrives for an invoice that is already paid (for example the client paid twice in two tabs), it is **not** applied and the log shows *Paid But Invoice Not Unpaid* so you can refund or credit it.

---

## Logs

| Where | What it shows |
|---|---|
| **Billing → Gateway Transaction Log** | Result of every callback (statuses below). |
| **Utilities → Logs → Module Log** | Every CCAvenue API request and response. Turn on *Enable Debug Logging* first. Secrets are masked. |
| **Utilities → Logs → Activity Log** | Why a payment could not start (missing keys, wrong currency …). |

Gateway Transaction Log statuses:

| Status | Meaning |
|---|---|
| `Success` | Payment successful and applied. |
| `Failure / Aborted / Invalid / Timeout` | The payment did not complete. |
| `Pending / Unknown: …` | Status not final; check CCAvenue and add the payment by hand if it completes. |
| `Decrypt Failed (check Working Key and Test/Live mode)` | The response could not be decrypted with the Working Key. |
| `Amount Mismatch` | Amount differs from the invoice balance. Nothing was applied. |
| `Error: invoice not found / mismatch` | The order and invoice do not match. |
| `Paid But Invoice Not Unpaid` | Payment received for an invoice that is no longer unpaid. Review and refund or credit. |

---

## CCAvenue API used

| Purpose | Method and URL |
|---|---|
| Start transaction (live) | `POST https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction` |
| Start transaction (test) | `POST https://test.ccavenue.com/transaction/transaction.do?command=initiateTransaction` |

URLs that the module gives to the gateway (you don't need to enter them anywhere unless noted):

| URL | Address |
|---|---|
| Redirect URL and Cancel URL (set automatically) | `https://YOUR-WHMCS/modules/gateways/callback/ccavenue.php` |

---

## File structure

```
modules/gateways/
├── ccavenue.php                # Settings, "Pay Now" button, gateway helpers
├── ccavenue/
│   ├── pay.php             # Starts the payment (amount from the invoice)
│   ├── pg_helper.php       # Shared helper: invoice lookup, currency, apply payment, pages, logging
│   └── whmcs.json          # Module metadata for Apps & Integrations
└── callback/
    └── ccavenue.php            # Receives the result from CCAvenue, verifies it, marks the invoice paid
```

`pg_helper.php` is the same in every HOSTGROW gateway module, so you can install several of them together.

---

## Security

- **Amount from the server:** the browser sends only the invoice ID. The amount is never read from the browser.
- **Verified with CCAvenue:** a return URL or posted status is never trusted on its own.
- **Owner check:** a signed-in client cannot start a payment for another client's invoice.
- **Payment method check:** a payment can start only for invoices that use this gateway.
- **Constant-time comparison** for signatures and hashes (`hash_equals`).
- **Secrets masked** in the Module Log.
- **Output escaping** on every page the module shows.
- **HTTPS** for every API call, with connect and request timeouts.

---

## Troubleshooting

Look at **Billing → Gateway Transaction Log** first, then the **Module Log** with debug logging on.

| Message / symptom | Meaning | Fix |
|---|---|---|
| *Module Not Activated* | The gateway is not activated. | Activate it in Payment Gateways. |
| *This payment method is not selected for this invoice* | The invoice uses another payment method. | Choose this method on the invoice page, or change it on the invoice in admin. |
| *This payment method is not configured yet* | Credentials are missing. | See Activity Log for which field, and fill it in. |
| CCAvenue page: **10002 Merchant Authentication failed** | Wrong Merchant ID, wrong Access Code, or the request comes from a URL that is not registered for that Access Code. | See [Error 10002](#error-10002-merchant-authentication-failed). |
| *Decrypt Failed* in the log | Wrong Working Key, or test key in live mode. | Paste the Working Key from the same row as the Access Code. |
| *This payment method is not configured correctly* | Working Key is not 32 characters. | Copy the full key without spaces. |
| After error 10002 CCAvenue redirects to your main site | CCAvenue sends the customer to the registered website URL on authentication errors. | Fix the authentication error; normal payments return to WHMCS. |
| *Amount Mismatch* in the log | The invoice changed between the start and the end of the payment, or the exchange rate changed. | Compare amounts in the log and add the payment by hand. |
| Callback returns 403 / 404 | Firewall, ModSecurity or Cloudflare blocks the callback, or the file was not uploaded. | Check `modules/gateways/callback/ccavenue.php` exists and is not blocked. |
| Testing on localhost | The gateway cannot reach localhost. | Test on a public HTTPS domain (or a tunnel such as cloudflared). |

---

## Upgrading, deactivating and removing

- **Upgrade:** replace the files in `modules/gateways/` with the new release. Settings are kept.
- **Deactivate:** System Settings → Payment Gateways → Manage Existing Gateways → **CCAvenue** → *Deactivate*. WHMCS asks which gateway should take over its invoices.
- **Remove completely:** deactivate, then delete `modules/gateways/ccavenue.php`, the `modules/gateways/ccavenue/` folder and `modules/gateways/callback/ccavenue.php`.

---

## FAQ

**Does it store card or bank details?**  
No. The client pays on CCAvenue. WHMCS and this module never see card numbers or bank logins.

**How is the request encrypted?**  
AES-128-CBC with key = MD5(Working Key), IV `00 01 … 0f`, hex output, as in the CCAvenue integration kit. The merchant data is sent as plain `key=value&` pairs, exactly like the official PHP kit.

**Will a client be charged twice if they refresh the page?**  
No. See [No duplicate payments](#no-duplicate-payments).

**Does it support refunds from WHMCS?**  
Not in version 1.0. Refund in the CCAvenue dashboard and record it in WHMCS.

**Does it support automatic recurring charges?**  
No. Clients pay each invoice. WHMCS emails a payment link for each new invoice as usual.

---

## Changelog

### 1.0.0
- First public release: CCAvenue payments for WHMCS invoices, server-side verification, amount check, duplicate protection, currency conversion, English result pages with redirect to the client area, Gateway / Module / Activity logging, Apps & Integrations metadata.
- Merchant data is sent as plain `key=value&` pairs like the official CCAvenue PHP kit (URL-encoded data caused error 10002).

---

## Support

- Website: [hostgrow.in](https://hostgrow.in/)
- Phone / WhatsApp: +91 79054 45686
- Bugs and feature requests: open an issue in this repository. Include your WHMCS and PHP versions, and the matching row from the Gateway Transaction Log (hide names, emails, phone numbers and keys).

CCAvenue account questions (activation, KYC, settlements, whitelisting) are handled by CCAvenue support.

---

## License

Released under the [MIT License](LICENSE). You can use, change and share it freely.

CCAvenue is a trademark of its owner. This module is not made or endorsed by CCAvenue.
