<?php
/**
 * Talabalita configuration.
 * You can override any constant by creating config.local.php in this folder.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

if (!defined('APP_NAME'))               define('APP_NAME', 'Talabalita');
if (!defined('APP_TAGLINE'))            define('APP_TAGLINE', 'Digital services, delivered by a Filipino team.');
if (!defined('APP_ENV'))                define('APP_ENV', 'production');
if (!defined('APP_URL'))                define('APP_URL', 'https://talabalita.com');
if (!defined('APP_EMAIL'))              define('APP_EMAIL', 'contact@talabalita.com');
if (!defined('ASSET_VERSION'))          define('ASSET_VERSION', '20261212250000');
if (!defined('DB_HOST'))                define('DB_HOST', '127.0.0.1');
if (!defined('DB_PORT'))                define('DB_PORT', '3306');
if (!defined('DB_NAME'))                define('DB_NAME', 'your_database_name');
if (!defined('DB_USER'))                define('DB_USER', 'your_database_user');
if (!defined('DB_PASS'))                define('DB_PASS', 'your_database_password');
if (!defined('MAIL_ENABLED'))           define('MAIL_ENABLED', false);
if (!defined('MAIL_DRIVER'))            define('MAIL_DRIVER', 'smtp');
if (!defined('MAIL_HOST'))              define('MAIL_HOST', 'smtp.gmail.com');
if (!defined('MAIL_PORT'))              define('MAIL_PORT', 587);
if (!defined('MAIL_ENCRYPTION'))        define('MAIL_ENCRYPTION', 'tls');
if (!defined('MAIL_USERNAME'))          define('MAIL_USERNAME', '');
if (!defined('MAIL_PASSWORD'))          define('MAIL_PASSWORD', '');
if (!defined('MAIL_FROM'))              define('MAIL_FROM', 'contact@talabalita.com');
if (!defined('MAIL_FROM_NAME'))         define('MAIL_FROM_NAME', APP_NAME);
if (!defined('MAIL_TO'))                define('MAIL_TO', APP_EMAIL);
if (!defined('MAIL_TIMEOUT'))           define('MAIL_TIMEOUT', 15);
if (!defined('MAIL_DKIM_DOMAIN'))       define('MAIL_DKIM_DOMAIN', '');
if (!defined('MAIL_DKIM_SELECTOR'))     define('MAIL_DKIM_SELECTOR', '');
if (!defined('MAIL_DKIM_PRIVATE_KEY'))  define('MAIL_DKIM_PRIVATE_KEY', '');
if (!defined('MAIL_DKIM_PASSPHRASE'))   define('MAIL_DKIM_PASSPHRASE', '');
if (!defined('UPLOAD_MAX_BYTES'))       define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024);
if (!defined('PROFILE_ITEMS_PER_PAGE')) define('PROFILE_ITEMS_PER_PAGE', 9);
if (!defined('ROOT_PATH'))              define('ROOT_PATH', __DIR__);
