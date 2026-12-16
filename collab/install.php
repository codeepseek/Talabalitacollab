<?php
/**
 * Talabalita installer / updater.
 *
 * Usage:
 *   Web:   open /install.php while logged in as admin (or on a fresh install),
 *          then DELETE this file when finished.
 *   CLI:   php install.php            -> non-destructive schema update
 *          php install.php --fresh    -> drop all tables and reinstall + seed
 *
 * Config comes from config.php (which loads config.local.php when present).
 * Existing data is never removed unless --fresh / "Fresh reinstall" is used.
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$cli     = PHP_SAPI === 'cli';
$schema  = __DIR__ . '/database/schema.sql';
$logs    = [];
$errors  = [];

function install_log(string $message): void
{
    global $logs;
    $logs[] = $message;
}

function install_error(string $message): void
{
    global $errors;
    $errors[] = $message;
}

function install_schema_sql(string $file): array
{
    if (!is_file($file)) {
        throw new RuntimeException("Missing schema file: {$file}");
    }
    $sql = file_get_contents($file) ?: '';
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*\/\*!.*?\*\/\s*$/m', '', $sql) ?? $sql;

    return array_values(array_filter(array_map('trim', explode(';', $sql)), static fn ($s) => $s !== ''));
}

/** Column definitions from the schema, e.g. ['users' => ['id' => 'int ...', ...]]. */
function install_schema_columns(string $file): array
{
    $sql = file_get_contents($file) ?: '';
    $tables = [];

    if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`([^`]+)`\s*\((.*?)\n\)\s*ENGINE=/s', $sql, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $columns = [];
            foreach (explode("\n", $match[2]) as $line) {
                $line = trim($line);
                if (preg_match('/^`([^`]+)`\s+(.+?),?$/', $line, $col)) {
                    $columns[$col[1]] = rtrim(trim($col[2]), ',');
                }
            }
            $tables[$match[1]] = $columns;
        }
    }

    return $tables;
}

function install_database(PDO $pdo, bool $fresh): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    if ($fresh) {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table) . '`');
            install_log("Dropped table `{$table}`");
        }
    }

    foreach (install_schema_sql(__DIR__ . '/database/schema.sql') as $statement) {
        $pdo->exec($statement);
    }
    install_log('Schema applied (missing tables created, existing tables kept).');

    // Add columns that exist in the shipped schema but not yet in the database.
    $added = 0;
    foreach (install_schema_columns(__DIR__ . '/database/schema.sql') as $table => $columns) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $exists->execute([$table]);
        if (!$exists->fetchColumn()) {
            continue;
        }

        $current = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $name => $definition) {
            if (!in_array($name, $current, true)) {
                $pdo->exec('ALTER TABLE `' . str_replace('`', '', $table) . '` ADD COLUMN `' . str_replace('`', '', $name) . '` ' . $definition);
                $added++;
                install_log("Added column {$table}.{$name}");
            }
        }
    }
    if (!$added) {
        install_log('All expected columns were already present.');
    }

    $userStatus = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
    if ($userStatus && strpos((string) $userStatus['Type'], "'archived'") === false) {
        $pdo->exec("ALTER TABLE `users` MODIFY `status` ENUM('active','suspended','archived') NOT NULL DEFAULT 'active'");
        install_log('Added archived status to users.');
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

function install_seed(PDO $pdo): void
{
    $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($users === 0) {
        $password = defined('INSTALL_ADMIN_PASSWORD') ? INSTALL_ADMIN_PASSWORD : 'Admin2026!';
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            'Talabalita Admin',
            'admin@talabalita.com',
            password_hash($password, PASSWORD_DEFAULT),
            'admin',
            'active',
        ]);
        install_log('Created admin user admin@talabalita.com (password: ' . $password . ')');
        install_error('CHANGE THE ADMIN PASSWORD before going live (Admin > My profile > Change password).');
    } else {
        install_log('Users table already populated - left untouched.');
    }

    $categories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    if ($categories === 0) {
        $seed = [
            ['Admin & Executive Support', 'admin-support'],
            ['E-commerce & Amazon', 'ecommerce'],
            ['Social Media & Marketing', 'social-media'],
            ['Bookkeeping & Finance', 'bookkeeping'],
            ['Customer Support', 'customer-support'],
            ['Real Estate', 'real-estate'],
            ['Medical & Healthcare', 'medical'],
            ['Web & Design', 'web-design'],
            ['Content & Writing', 'content-writing'],
            ['Video & Audio', 'video-editing'],
        ];
        $stmt = $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
        foreach ($seed as [$name, $slug]) {
            $stmt->execute([$name, $slug]);
        }
        install_log('Created ' . count($seed) . ' default categories.');
    } else {
        install_log('Categories already populated - left untouched.');
    }

    $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_key = setting_key');
    foreach (['ga_id' => '', 'adsense_id' => ''] as $key => $value) {
        $stmt->execute([$key, $value]);
    }
    install_log('Ensured site_settings keys exist.');
}

function install_prepare_folders(): void
{
    foreach (['uploads', 'storage', 'storage/logs'] as $folder) {
        $path = __DIR__ . '/' . $folder;
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }
        install_log((is_dir($path) ? 'OK' : 'MISSING') . " folder: {$folder}/");
    }
}

function install_run(bool $fresh): void
{
    install_prepare_folders();
    $pdo = db();
    $pdo->exec('SET NAMES utf8mb4');
    install_database($pdo, $fresh);
    install_seed($pdo);
    install_log($fresh ? 'Fresh install complete.' : 'Update complete - existing data preserved.');
}

/* ------------------------------------------------------------------------- */
/* CLI                                                                        */
/* ------------------------------------------------------------------------- */
if ($cli) {
    $fresh = in_array('--fresh', $argv ?? [], true);
    if (in_array('--help', $argv ?? [], true)) {
        echo "Usage: php install.php [--fresh]\n";
        echo "  (default)  create missing tables/columns and seed empty tables\n";
        echo "  --fresh    drop all tables, then reinstall and seed\n";
        exit(0);
    }
    try {
        install_run($fresh);
        foreach ($logs as $line) {
            echo " - {$line}\n";
        }
        foreach ($errors as $line) {
            echo " ! {$line}\n";
        }
        echo "Done.\n";
    } catch (Throwable $e) {
        fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
    exit(0);
}

/* ------------------------------------------------------------------------- */
/* Web                                                                        */
/* ------------------------------------------------------------------------- */
$action  = (string) ($_POST['action'] ?? '');
$freshOk = ($_POST['confirm_fresh'] ?? '') === 'yes';

// If the site already has an admin, only an admin may run the updater.
$installed = false;
try {
    $check = db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    $installed = ((int) $check) > 0;
} catch (Throwable $e) {
    // No database yet - allow first-time setup.
}

if ($installed) {
    $viewer = current_user();
    if (!$viewer || $viewer['role'] !== 'admin') {
        http_response_code(403);
        echo '<!doctype html><meta charset="utf-8"><title>Installer locked</title>'
            . '<div style="font:15px/1.6 system-ui;max-width:600px;margin:80px auto;padding:24px">'
            . '<h1>Installer locked</h1><p>Please <a href="' . e(url('/login')) . '">log in as admin</a> before running the updater.</p>'
            . '<p>Once finished, delete <code>install.php</code> from the server.</p></div>';
        exit;
    }
}

if ($action === 'delete_installer' && $installed) {
    @unlink(__FILE__);
    header('Location: ' . e(url('/admin')));
    exit;
}

if ($action === 'update' || ($action === 'fresh' && $freshOk)) {
    try {
        install_run($action === 'fresh');
    } catch (Throwable $e) {
        install_error('Install failed: ' . $e->getMessage());
    }
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Talabalita installer</title>
<style>
  body { font:15px/1.6 system-ui,-apple-system,Segoe UI,Roboto,sans-serif; color:#062c22; background:#f6faf8; margin:0; padding:32px 18px; }
  .box { max-width:760px; margin:0 auto; background:#fff; border:1px solid rgba(11,122,90,.16); border-radius:16px; padding:28px; box-shadow:0 14px 40px rgba(3,38,29,.08); }
  h1 { margin:0 0 6px; font-size:1.7rem; }
  h2 { margin:26px 0 10px; font-size:1.1rem; }
  p { margin:8px 0; }
  code, pre { background:#eef7f3; border-radius:6px; padding:2px 6px; }
  ul { margin:8px 0; padding-left:20px; }
  .muted { color:#767676; }
  .error { background:#fff1f0; border:1px solid #f3b5b0; border-radius:10px; padding:12px 14px; margin:12px 0; }
  .ok { background:#eef7f3; border:1px solid rgba(11,122,90,.25); border-radius:10px; padding:12px 14px; margin:12px 0; }
  button, .button { display:inline-block; border:0; border-radius:9px; padding:10px 16px; font:inherit; font-weight:700; cursor:pointer; text-decoration:none; background:#0b7a5a; color:#fff; }
  button.danger { background:#c0392b; }
  form { margin:14px 0; display:flex; flex-wrap:wrap; gap:12px; align-items:center; }
  label { display:inline-flex; align-items:center; gap:6px; }
</style>
</head>
<body>
<div class="box">
  <h1>Talabalita installer</h1>
  <p class="muted">Updates the database in place — your existing content is kept. Fresh reinstall is destructive.</p>

  <?php if ($errors): ?>
    <div class="error">
      <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($logs): ?>
    <div class="ok">
      <strong>Done:</strong>
      <ul><?php foreach ($logs as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <h2>1. Update / repair (safe)</h2>
  <p>Creates any missing tables and columns, and seeds only empty tables. Safe to run every time you deploy a new design update.</p>
  <form method="post">
    <input type="hidden" name="action" value="update">
    <button type="submit">Run update</button>
  </form>

  <h2>2. Fresh reinstall (deletes everything)</h2>
  <p class="muted">Drops all tables and re-creates them with demo admin and categories. Only use this on a brand-new site.</p>
  <form method="post">
    <input type="hidden" name="action" value="fresh">
    <label><input type="checkbox" name="confirm_fresh" value="yes" required> I understand all data will be deleted</label>
    <button class="danger" type="submit">Fresh reinstall</button>
  </form>

  <h2>3. Finish</h2>
  <p>Delete this file after a successful run so nobody can re-run it.</p>
  <?php if ($installed && !$errors): ?>
    <form method="post">
      <input type="hidden" name="action" value="delete_installer">
      <button type="submit">Delete install.php</button>
    </form>
  <?php endif; ?>

  <p class="muted">Config in use: <code><?= e(DB_NAME) ?></code> on <code><?= e(DB_HOST) ?></code> as <code><?= e(DB_USER) ?></code>.</p>
</div>
</body>
</html>
