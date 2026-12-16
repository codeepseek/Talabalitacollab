<?php
/**
 * Local environment overrides (copy to config.local.php and edit).
 * Loaded automatically by config.php BEFORE defaults are defined.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'talabalita_platform');
define('DB_USER', 'root');
define('DB_PASS', '');

// Optional: cache-busting version for local asset changes.
// define('ASSET_VERSION', '20261212250000');

// Optional: PHPMailer SMTP settings (you can also configure these in Admin > Settings).
// For Gmail Primary Inbox delivery:
//   - Best: your domain SMTP (e.g. Google Workspace, Zoho, Brevo, Postmark, or cPanel mail)
//     with SPF, DKIM, and DMARC records on your domain.
//   - Or Gmail SMTP: host 'smtp.gmail.com', port 587, encryption 'tls',
//     username = your Gmail address, password = 16-char Google App Password.
// define('MAIL_ENABLED', true);
// define('MAIL_HOST', 'smtp.gmail.com');
// define('MAIL_PORT', 587);
// define('MAIL_ENCRYPTION', 'tls'); // 'tls' (587 STARTTLS) or 'ssl' (465 SMTPS)
// define('MAIL_USERNAME', 'your-email@gmail.com');
// define('MAIL_PASSWORD', 'your-16-char-app-password');
// define('MAIL_FROM', 'your-email@gmail.com');
// define('MAIL_FROM_NAME', 'Talabalita');
// define('MAIL_TO', 'contact@talabalita.com');

// Optional: Sign emails with DKIM directly from PHP if your SMTP server does not sign them.
// define('MAIL_DKIM_DOMAIN', 'talabalita.com');
// define('MAIL_DKIM_SELECTOR', 'default');
// define('MAIL_DKIM_PRIVATE_KEY', __DIR__ . '/storage/dkim_private.pem');
// define('MAIL_DKIM_PASSPHRASE', '');
