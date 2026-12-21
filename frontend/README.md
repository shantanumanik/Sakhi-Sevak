# Aajivika Mobile & Web Frontend (React + Vite + TypeScript)

This application is the modern React single-page and hybrid-mobile frontend for **Aajivika** (by SaatKrupa Technologies), designed to maintain exact UI parity and user flow with the Laravel platform while being 100% prepared for publishing to the **Google Play Store** and **Apple App Store** via Capacitor.

---

## 🚀 Quick Start

### 1. Development Server
```bash
cd frontend
npm install
npm run dev
```
The React development server runs at `http://localhost:5173`.

### 2. Connect to Laravel Backend API
Ensure your Laravel server is running:
```bash
php artisan serve
```
The API is available at `http://127.0.0.1:8000/api/v1/`.

Configure your API endpoint in `.env`:
```env
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

### 3. Production Build
```bash
npm run build
```
Generates optimized static HTML, CSS, and JS in `frontend/dist/`.

---

## 📱 Publishing to Play Store & App Store via Capacitor

To bundle this React app as a native Android (.apk/.aab) and iOS app:

1. **Install Capacitor CLI & Platforms:**
   ```bash
   npm install @capacitor/core
   npm install -D @capacitor/cli @capacitor/android @capacitor/ios
   ```

2. **Initialize Capacitor:**
   ```bash
   npx cap init Aajivika com.saatkrupa.aajivika --web-dir dist
   ```

3. **Build and Sync:**
   ```bash
   npm run build
   npx cap add android
   npx cap add ios
   npx cap sync
   ```

4. **Open in Android Studio / Xcode:**
   ```bash
   npx cap open android
   npx cap open ios
   ```
   Generate signed bundle/IPA directly for Google Play Store and Apple App Store distribution.

---

## 📁 Architecture Overview

- **`src/api/client.ts`**: Axios client with automated Bearer token interceptor (`localStorage`).
- **`src/context/AuthContext.tsx`**: Manages auth lifecycle, token persistence, user profile, and quick 1-click customer/provider demo testing.
- **`src/components/layout/AppLayout.tsx`**: Top announcement bar, brand navbar, and native mobile bottom dock.
- **`src/pages/`**:
  - `Splash.tsx` (`/splash`): Branded splash screen with glowing logo.
  - `Onboarding.tsx` (`/onboarding`): 3-step carousel with feature highlights.
  - `Home.tsx` (`/`): Urban Company-style category grid, popular services, membership banner, reviews, and stats.
  - `Services.tsx` (`/services`): Search, category chips, sort, and service catalog.
  - `ServiceDetail.tsx` (`/services/:id`): Inclusions, pricing, Plus Club price, reviews, and booking button.
  - `BookService.tsx` (`/book/:id`): Date/time slot picker, address inputs, payment mode selection (Cash, Wallet, Online).
  - `PaymentCheckout.tsx` (`/checkout/:id`): Secure Razorpay checkout card and verification.
  - `BookingConfirmed.tsx` (`/bookings/:id/confirmed`): Confirmation card with booking reference.
  - `BookingTracking.tsx` (`/bookings/:id/tracking`): Real-time progress stepper, technician contact, and 4-digit start OTP.
  - `BookingReview.tsx` (`/bookings/:id/review`): Interactive star rating and feedback.
  - `CustomerBookings.tsx` (`/customer/bookings`): Filter tabs (All, Active, Completed, Cancelled) and booking cards.
  - `ProviderDashboard.tsx` (`/provider/dashboard`): Pending offers, active jobs, OTP start verification dialog, and earnings.
  - `ProviderServices.tsx` (`/provider/services`): Provider service catalog management, active/pause toggle, and custom rate editing.
  - `Profile.tsx` (`/profile`): User profile, membership status, and navigation links.
  - `Wallet.tsx` (`/wallet`): Wallet balance, quick top-up modal, and transaction ledger.
  - `Memberships.tsx` (`/memberships`): Plus Club perks and subscription cards.
  - `Notifications.tsx` (`/notifications`): Push alert feed and mark-read controls.
  - `Settings.tsx` (`/settings`): Notification toggles, language picker, and privacy policy.
  - `HelpSupport.tsx` (`/help-support`): FAQ accordion, call helpline, and email support.
  - `Login.tsx` (`/login`): User authentication with 1-click customer and provider demo sign-in.
  - `Register.tsx` (`/register`): Customer and provider onboarding with location details.
