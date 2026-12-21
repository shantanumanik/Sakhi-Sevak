# Hostinger Shared Hosting Deployment Guide: Aajivika Platform

This guide provides simple, step-by-step, numbered instructions for deploying the **Aajivika** application to Hostinger shared hosting using only **hPanel**, **phpMyAdmin**, and the **File Manager**. **No SSH terminal access is required.**

---

## 1. Create a Subdomain or Configure Your Domain
1. Log in to your **Hostinger hPanel** dashboard.
2. Under the **Websites** or **Domains** section, click **Subdomains** (or select your primary domain).
3. Enter your desired subdomain name (e.g., `aajivika` or `services`).
4. Keep the default document folder (e.g., `public_html/aajivika`) and click **Create**.
5. Ensure **SSL (HTTPS)** is active for the domain by clicking **SSL** in hPanel and selecting **Install SSL**.

---

## 2. Create a MySQL Database & User in hPanel
1. In hPanel, navigate to **Databases** &rarr; **Management**.
2. Under **Create a New MySQL Database and Database User**:
   - **MySQL Database name**: e.g. `u123456789_aajivika`
   - **MySQL Username**: e.g. `u123456789_aajivika_user`
   - **Password**: Enter a strong password (copy and save this password).
3. Click **Create**.
4. Note down the **Database Name**, **Database User**, and **Password** for your `.env` configuration.

---

## 3. Import the Database SQL in phpMyAdmin
1. In hPanel under **Databases**, find your newly created database and click the **phpMyAdmin** button next to it.
2. Once phpMyAdmin opens, click on your database name in the left sidebar.
3. Click on the **Import** tab in the top navigation bar.
4. Click **Choose File** (Browse) and select the `database/hostinger_import.sql` file from your project folder.
5. Scroll to the bottom and click **Import** (or **Go**).
6. Verify that green success checkmarks appear and all 13 tables (`users`, `categories`, `services`, `bookings`, `payments`, `membership_plans`, etc.) are listed.

---

## 4. Prepare & Upload Files via Hostinger File Manager
1. On your computer, select all files and folders inside the `Aajivika` project folder (including `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `vendor`, `.htaccess`, and `.env.example`).
2. Compress them into a single ZIP archive named `aajivika_deploy.zip`.
   > **Note**: Ensure the `.htaccess` file in the project root is included inside the zip.
3. In hPanel, click **Files** &rarr; **File Manager**.
4. Navigate into your subdomain directory (e.g., `public_html/aajivika` or `public_html`).
5. Click the **Upload** icon at the top right, select `aajivika_deploy.zip`, and wait for the upload to reach 100%.
6. Right-click `aajivika_deploy.zip` in File Manager, click **Extract**, and choose the current folder.
7. Once extracted, you can safely delete the uploaded `aajivika_deploy.zip` file.

---

## 5. Configure the `.env` File & Generate `APP_KEY`
1. In Hostinger File Manager, find the file named `.env.example`.
2. Right-click `.env.example` and rename it to `.env`.
3. Double-click `.env` (or right-click &rarr; **Edit**).
4. Update the following configuration lines:
   ```env
   APP_NAME=Aajivika
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yoursubdomain.yourdomain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=u123456789_aajivika
   DB_USERNAME=u123456789_aajivika_user
   DB_PASSWORD=your_actual_database_password

   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   SESSION_HTTP_ONLY=true

   # Razorpay Gateway Keys (From Razorpay Dashboard)
   RAZORPAY_KEY_ID=rzp_live_your_actual_key_id
   RAZORPAY_KEY_SECRET=your_actual_secret_key
   RAZORPAY_WEBHOOK_SECRET=your_webhook_secret

   # Secret token for cron URL
   CRON_TOKEN=aajivika_secure_cron_token_2026
   ```

5. **Generating `APP_KEY` without Artisan / SSH**:
   If the `APP_KEY` line is empty, generate a 32-character base64 key by using any of the following methods:
   - **Method A**: In your browser, visit `https://generate-secret.vercel.app/32` or run PHP locally with `php -r "echo 'base64:' . base64_encode(random_bytes(32));"`.
   - **Method B**: Paste the generated key into your `.env`:
     ```env
     APP_KEY=base64:YOUR_GENERATED_32_BYTE_BASE64_KEY=
     ```
6. Click **Save & Close** in the File Manager editor.

---

## 6. Verify Folder Permissions
In Hostinger File Manager, verify that the following folders have write permissions:
1. Right-click the `storage` folder, select **Permissions**, and set to **755** (or **775**). Check **Apply to subdirectories** if prompted.
2. Right-click `bootstrap/cache`, select **Permissions**, and set to **755** (or **775**).
3. Right-click `public/uploads`, select **Permissions**, and set to **755**.

---

## 7. Set Up the Automated Background Cron in hPanel
1. In hPanel, search for **Cron Jobs** in the left sidebar navigation.
2. Under **Manage Cron Jobs**:
   - **Type**: Select **Custom** (or **URL**).
   - **Common Settings**: Select **Every 15 minutes** (or `*/15 * * * *`).
   - **Command / URL**:
     ```bash
     curl -s "https://yoursubdomain.yourdomain.com/cron/run?token=aajivika_secure_cron_token_2026" >/dev/null 2>&1
     ```
     *(Replace with your actual domain and `CRON_TOKEN` set in `.env`)*
3. Click **Save** / **Add**.
4. This automated cron handles:
   - 15-minute provider offer expiration & re-routing
   - 24-hour and 1-hour appointment customer reminders
   - Auto-canceling unpaid online bookings
   - Purging stale OTPs

---

## 8. Post-Deployment Verification Checklist
Open your browser and verify the following:
- [ ] **Home / Login**: Visit `https://yourdomain.com` &rarr; Redirects to Login with styling loaded.
- [ ] **Admin Login**: Log in with `admin@aajivika.com` / `password` &rarr; Dashboard stats and categories load.
- [ ] **Customer Portal**: Log in with `customer@aajivika.com` / `password` &rarr; Services catalog and Bookings work.
- [ ] **Provider Portal**: Log in with `provider@aajivika.com` / `password` &rarr; Incoming offers and KYC screen load.
- [ ] **Cron Web URL**: Open `https://yourdomain.com/cron/run?token=YOUR_CRON_TOKEN` &rarr; Returns JSON response:
  ```json
  {
    "success": true,
    "message": "Aajivika background cron executed successfully."
  }
  ```
- [ ] **Security Test**: Visit `https://yourdomain.com/.env` &rarr; Returns **403 Forbidden** or **404 Not Found**.
- [ ] **Uploads Security**: Visit `https://yourdomain.com/uploads/kyc/test.php` &rarr; Blocked by `.htaccess`.

---

## 9. Common Errors & Quick Fixes

| Symptom | Cause | Quick Fix |
| :--- | :--- | :--- |
| **"Table '...sessions' doesn't exist" or Missing Tables** | Database was not imported or incomplete migration | In your browser, open `https://yourdomain.com/fix.php` to automatically create all missing tables (sessions, cache, users, etc.) and clear caches. |
| **500 Internal Server Error / Cached Paths** | Stale bootstrap cache from previous environment | Open `https://yourdomain.com/fix.php` in your browser to clear all cached configs and route manifests. |
| **CSS Styles / Images Not Loading** | Incorrect `APP_URL` or missing public symlink | In `.env`, ensure `APP_URL=https://yourdomain.com` exactly matches your browser address bar. |
| **"The stream or file storage/logs/laravel.log could not be opened"** | Storage permission issue | In File Manager, set `storage` and `bootstrap/cache` permissions to `755` or `775`. |
| **"SQLSTATE[HY000] [1045] Access denied for user"** | Database user/password mismatch | Double check the database user and password in hPanel under MySQL Databases and update `.env`. |
| **Razorpay Checkout Shows Key Error** | Missing or incorrect Razorpay keys | In `.env`, check `RAZORPAY_KEY_ID` matches your Key ID from the Razorpay dashboard. |
