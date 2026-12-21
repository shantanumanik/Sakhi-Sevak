# Aajivika Platform Specification

## 1. Overview
**Aajivika** is an enterprise-grade on-demand blue-collar home services marketplace platform engineered for SaatKrupa. It connects homeowners and customers with background-verified technicians and service professionals (electricians, plumbers, deep cleaners, appliance repair specialists, carpenters, painters).

The system is optimized for zero-overhead deployment on **Hostinger Shared Hosting** (PHP 8.2+, MySQL 8.0+, Laravel 11, Blade + Vanilla CSS, zero Node.js runtime required).

---

## 2. Core User Roles
1. **Customer**:
   - Browse catalog of verified services organized by category.
   - Schedule appointments with upfront pricing and membership discounts.
   - Pay via Cash On Delivery, In-App Wallet, or Online Gateway (Razorpay).
   - Track booking timeline, view assigned technician, and receive 4-digit start OTP.
   - Cancel bookings with instant wallet/gateway refund.
   - Submit service ratings & reviews.
   - Buy Aajivika Plus memberships (Silver, Gold, Platinum) for 10-20% off all bookings.
   - Top-up wallet balance via online payment.

2. **Provider / Technician**:
   - Register account with skill selections and hourly rates.
   - Upload government identification (Aadhaar, PAN, Driving License, Trade Certificates) for KYC verification.
   - Receive incoming booking requests with 15-minute countdown timeout.
   - Accept or decline offers.
   - Execute jobs through the state machine:
     - Mark "On The Way" &rarr; alerts customer.
     - Verify customer's 4-digit start OTP &rarr; unlocks and starts service.
     - Mark "Service Completed" &rarr; triggers payout (85% net payout after 15% platform commission) credited directly to technician's wallet.
   - View earnings ledger and withdrawal history.

3. **Admin**:
   - Analytics overview (revenue, completed bookings, technician counts, KYC review queues).
   - Bookings management with filtering, timeline logs, and manual provider dispatch.
   - Provider management with document viewer and 1-click KYC Approve/Reject with reason.
   - Customer account management and membership tracking.
   - Full CRUD for Categories, Services, and Membership Plans.
   - Unified Payments Ledger (all transaction types: booking payments, membership purchases, wallet top-ups, provider payouts, refunds).
   - Gateway and wallet refund execution.
   - Automated Cron execution log audit trail.

---

## 3. Booking State Machine & OTP Lifecycle
```
[Pending / Payment Pending]
           │ (Dispatch to matching providers)
           ▼
     [Offer Sent] (15-min timeout)
     ├── (Expired/Declined) ──► Re-route / Return to [Pending]
     └── (Accepted by Provider)
           │
           ▼
      [Accepted]
           │ (Provider starts traveling)
           ▼
     [On The Way] ──► (Customer alerted + 4-digit start OTP displayed)
           │ (Provider enters customer's 4-digit OTP)
           ▼
     [In Progress] (Service work ongoing)
           │ (Work finished)
           ▼
      [Completed] ──► (Payout credited to provider wallet, review prompted)
           │
           ▼
 [Cancelled / Refunded] (If cancelled by customer or admin prior to work)
```

---

## 4. Payment Gateway & Ledger Architecture
- **Razorpay Integration**: Implemented purely using Laravel's native `Illuminate\Support\Facades\Http` client with Basic Authentication. Zero third-party SDK dependencies.
- **HMAC SHA256 Signature Verification**: Server-side verification comparing `hash_hmac('sha256', $orderId . '|' . $paymentId, $secret)` with incoming checkout response.
- **Webhook Endpoint**: `/payments/razorpay/webhook` with `X-Razorpay-Signature` validation and idempotency handling (prevents double credits).
- **Payment Failure & Retry Screen**: Comprehensive recovery UX for interrupted transactions.
- **Refund API**: `POST https://api.razorpay.com/v1/payments/{payment_id}/refund` wired to admin and customer refund triggers.
- **Unified Ledger**: All financial events (online payments, cash, wallet debits/credits, payouts, refunds) recorded in `payments` and `wallet_transactions`.

---

## 5. Notification Architecture
- **Drivers**:
  1. `DatabaseDriver`: In-app alerts stored in database with read/unread tracking.
  2. `LogDriver`: Structured logging for diagnostics and audit trails.
  3. `EmailDriver`: Standard SMTP delivery.
  4. `SmsWhatsappDriver`: Configurable REST/HTTP webhook with template variable substitution (`{name}`, `{booking_number}`, `{otp}`, `{amount}`). Disabled by default.

---

## 6. Automated Background Cron Engine
- **Endpoint**: `/cron/run?token={CRON_TOKEN}` (and `php artisan aajivika:cron`).
- **Tasks**:
  1. **Offer Timeouts**: Expires unaccepted offers after 15 minutes and reverts booking to available queue.
  2. **24-Hour Reminders**: Dispatches reminders to customer and provider 24h before scheduled service.
  3. **1-Hour Reminders**: Dispatches urgent reminders 1h before scheduled service.
  4. **Unpaid Bookings Cleanup**: Auto-cancels online payment bookings if payment is not completed within 30 minutes.
  5. **Stale OTP Cleanup**: Purges unverified OTPs on cancelled/old bookings.
