<?php
/**
 * Repair mojibake produced by the old rich-text sanitizer.
 *
 * CLI (recommended):
 *   php scripts/repair-encoding.php            # dry run
 *   php scripts/repair-encoding.php --apply    # write
 *
 * Web (admin only):
 *   /scripts/repair-encoding.php               # dry run
 *   /scripts/repair-encoding.php?apply=1       # write
 */
require dirname(__DIR__) . '/app/bootstrap.php';

$cli = PHP_SAPI === 'cli';

if (!$cli) {
    header('Content-Type: text/plain; charset=utf-8');
    $viewer = current_user();
    if (!$viewer || ($viewer['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo "Please log in as admin first: " . url('/login') . "\n";
        exit;
    }
}

$args = $cli ? (array) ($_SERVER['argv'] ?? []) : [];
$apply = in_array('--apply', $args, true) || (!$cli && (($_GET['apply'] ?? '') === '1'));

$targets = [
    'articles'     => ['body', 'excerpt', 'takeaways'],
    'posts'        => ['body', 'excerpt', 'takeaways'],
    'categories'   => ['intro'],
    'va_profiles'  => ['bio'],
    'testimonials' => ['quote'],
];

$pdo = db();
$changed = 0;

foreach ($targets as $table => $columns) {
    $available = array_values(array_intersect($columns, table_columns($pdo, $table)));
    foreach ($available as $column) {
        $rows = $pdo->query("SELECT id, `{$column}` FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $before = (string) $row[$column];
            $after = repair_editor_mojibake($before);
            if ($after === $before) {
                continue;
            }
            $changed++;
            echo "{$table}.{$column} #{$row['id']}\n";
            if ($apply) {
                $pdo->prepare("UPDATE `{$table}` SET `{$column}` = ? WHERE id = ?")
                    ->execute([$after, (int) $row['id']]);
            }
        }
    }
}

if ($apply) {
    echo "Repaired {$changed} rows.\n";
} else {
    echo "Dry run: {$changed} rows would be repaired.\n";
    if (!$cli) {
        echo "To apply, reload this URL with ?apply=1 appended.\n";
    } else {
        echo "Re-run with --apply to write.\n";
    }
}