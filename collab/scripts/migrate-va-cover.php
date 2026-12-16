<?php
declare(strict_types=1);

/**
 * Adds a cover photo column to VA profiles.
 * Safe to run more than once.
 *
 * Usage: D:\xammp\php\php.exe scripts\migrate-va-cover.php
 */

require __DIR__ . '/../app/bootstrap.php';

$columns = [];
foreach (db()->query('SHOW COLUMNS FROM va_profiles') as $row) {
    $columns[$row['Field']] = true;
}

if (!isset($columns['cover'])) {
    db()->exec('ALTER TABLE va_profiles ADD COLUMN cover VARCHAR(255) NULL AFTER photo');
    echo "Added va_profiles.cover\n";
}

echo "VA cover column is ready.\n";
