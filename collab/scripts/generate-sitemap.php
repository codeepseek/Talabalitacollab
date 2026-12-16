<?php
/**
 * Generate a static sitemap.xml in the project root.
 *
 * Usage:
 *   php scripts/generate-sitemap.php https://yourdomain.com
 *
 * You can also set the SITE_URL environment variable instead of passing an argument.
 * If neither is given, http://localhost:8080 is used (local dev server).
 */
$baseUrl = $argv[1] ?? (getenv('SITE_URL') ?: 'http://localhost:8080');
$baseUrl = rtrim((string) $baseUrl, '/');

if ($baseUrl === '' || !preg_match('#^https?://#i', $baseUrl)) {
    fwrite(STDERR, "Provide a full site URL, e.g. php scripts/generate-sitemap.php https://example.com\n");
    exit(1);
}

define('APP_URL', $baseUrl);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/controllers/site.php';

ob_start();
sitemap();
$xml = ob_get_clean();

$path = dirname(__DIR__) . '/sitemap.xml';
if (file_put_contents($path, $xml) === false) {
    fwrite(STDERR, "Could not write {$path}\n");
    exit(1);
}

echo "Wrote {$path} (" . strlen($xml) . " bytes) for {$baseUrl}\n";
