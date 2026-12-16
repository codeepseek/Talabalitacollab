# Talabalita â€” deployment guide

1. Upload the ZIP contents directly into the domain's document root (for example,
   `public_html`). Confirm `index.php` and `.htaccess` are directly inside that
   folder, not inside an extra nested `talabalita` folder. In cPanel, the
   domain's document root must point to this same folder.
2. Keep production database settings in a protected local configuration or
   environment, not in a public source copy. The canonical site URL defaults
   to `https://talabalita.com`; for another domain or a subfolder, override
   `APP_URL` with the exact HTTPS URL, including that subfolder.
3. Database setup — use the included installer:
   - Existing install / after every design update: open /install.php in a browser
     while logged in as admin and click **Run update**, or run
     `php install.php` on the server. This creates missing tables and columns and
     keeps all existing data.
   - Brand-new site only: `php install.php --fresh` (drops all tables, then
     creates 23 tables, the admin user and 10 categories).
   - Manual alternative: import `database/schema.sql` via phpMyAdmin (all CREATE
     statements use IF NOT EXISTS and are safe to re-run).
   - Existing Talabalita content: back up the database, then run
     `scripts/rewrite-agency-guides.sql` once against it to replace the six
     legacy VA-focused guides and refresh their URLs. Legacy URLs redirect to
     the new agency-focused guide pages.
   - After updating, manage public case studies from **Admin > Case studies**.
     Drafts stay private; only published case studies appear on the website.
   - **After a successful run, delete `install.php` from the server** (the web
     installer has a "Delete install.php" button, or remove it via FTP).
4. Make sure these folders are writable by the web server (0775):
   - uploads/
   - storage/logs/
   The app creates them automatically if missing, but pre-creating is safer.
5. Point your document root at this folder. .htaccess is included for Apache.
6. Change the administrator password to a unique password before going live.
7. Email / SMTP setup (PHPMailer, configured for Gmail Primary Inbox):
   - Include the `vendor/` folder in your deployment upload, or run
     `composer install --no-dev --optimize-autoloader` on the server.
   - Configure SMTP in **Admin > Settings > Email & SMTP (PHPMailer)** or in
     `config.local.php` (see `config.local.example.php`).
   - Use **STARTTLS on port 587** (or **SMTPS SSL on port 465**) with an
     authenticated SMTP account (Google Workspace / Gmail App Password,
     Brevo, Postmark, Zoho, or cPanel domain mailbox).
   - For custom domains (`contact@talabalita.com`), publish matching **SPF**,
     **DKIM**, and **DMARC** TXT records in DNS so Gmail delivers to **Primary**
     instead of Spam.
   - Use the **Send test email** tool in **Admin > Settings** to verify inbox
     placement.

Public discovery files (generated automatically):
   /robots.txt   /sitemap.xml   /llms.txt

Notes:
 - Existing files in `uploads/` are included. Keep this directory writable by
   PHP so new uploads can be stored.
 - Do not include local `config.local.php`, logs, or a host-specific `.user.ini`
   when creating or updating the deployment ZIP.
 - The site uses Google Fonts and CKEditor from CDN; internet access is needed for those.

