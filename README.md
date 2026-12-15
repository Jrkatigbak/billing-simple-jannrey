# John Rey Simple Billing System

Requires PHP 8.1+ with PDO SQLite. From this directory, choose the administrator password, then start the local server.

```sh
/Applications/XAMPP/xamppfiles/bin/php admin.php
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8787 -t public
```

Open http://127.0.0.1:8787. Add a client, create their loan, and enter the monthly amount in Philippine pesos plus the first payment date and payment term in months. The first payment counts as month one, and the final due date is calculated automatically. Each installment falls on the same day of the month as the first payment, or the last day of a shorter month. Older loans show month and year until an administrator sets their payment day. Click its status to mark it paid or unpaid. Editing a schedule preserves the amounts of paid installments.

Use **Share link** on the loan to copy the borrower’s read-only statement. Anyone with that specific link can view that loan.

For remote borrowers, serve the public directory at a reachable HTTPS address and copy links from that address. Set BILLING_DATA_DIR to the same persistent, private directory outside the web root for both the web server and admin.php. Give the web server write access there. By default, the database uses the checkout owner's writable home directory; set BILLING_DATA_DIR explicitly if the web and CLI processes need a shared path. Run admin.php again to change the password and invalidate existing admin logins.

For a dedicated domain, serve `public/` as the web root. For shared hosting at `/billing/`, clone or pull this repository into `public_html/billing/`. The included `.htaccess` requires Apache 2.4 or a compatible server with rewrite rules enabled for that directory. It opens the login page at `/billing/`, serves its CSS and JavaScript, and blocks HTTP access to private project files. Keep SQLite storage outside `public_html` as described above. The entry point loads private PHP handlers from `app/`, database functions from `core.php`, and page templates from `views/`. Stylesheets and scripts live in `public/assets/css/` and `public/assets/js/`. Deploy these folders together.

The sign-in limit allows ten attempts per server-observed client IP in a 15-minute window. Successful sign-in clears the counter. With a reverse proxy, configure the web server to resolve client addresses from trusted proxies so users have independent limits.

Email notifications are configured under **Email settings** after signing in. Under **Clients**, enter up to 10 notification addresses separated by commas. A customer can also submit and confirm one address at a time on the shareable statement. Each recipient gets an individual payment email. **Email logs** shows queued, sent, failed and cancelled notices with the last SMTP error, and failed notices have a **Resend** button. Sent means the SMTP server accepted the message; it does not confirm delivery to an inbox. SMTP supports TLS on port 587 or implicit TLS on port 465. A payment marked paid queues a notification immediately; failed deliveries are retried by the reminder command up to five times. Configure a daily cron job using the server's PHP CLI, for example `php /absolute/path/to/billing/reminders.php`. The command defaults to the Asia/Manila timezone; set `BILLING_TIMEZONE` if needed. The cron process must use the same `BILLING_DATA_DIR` as the website. Customer addresses and SMTP credentials are held in the private SQLite database, so keep its directory outside the web root.
