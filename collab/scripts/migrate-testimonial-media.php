<?php
declare(strict_types=1);

/**
 * Adds optional client photo/cover columns to an existing testimonials table.
 * Safe to run more than once.
 *
 * Usage: D:\xammp\php\php.exe scripts\migrate-testimonial-media.php
 */

require __DIR__ . '/../app/bootstrap.php';

$columns = [];
foreach (db()->query('SHOW COLUMNS FROM testimonials') as $row) {
    $columns[$row['Field']] = true;
}

if (!isset($columns['photo'])) {
    db()->exec('ALTER TABLE testimonials ADD COLUMN photo VARCHAR(255) NULL AFTER client_company');
    echo "Added testimonials.photo\n";
}

if (!isset($columns['cover'])) {
    db()->exec('ALTER TABLE testimonials ADD COLUMN cover VARCHAR(255) NULL AFTER photo');
    echo "Added testimonials.cover\n";
}

echo "Testimonial media columns are ready.\n";
