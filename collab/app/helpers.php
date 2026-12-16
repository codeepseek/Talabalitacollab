<?php
declare(strict_types=1);

/* -------------------------------------------------------------------------
 | Database
 * ---------------------------------------------------------------------- */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (PDOException $e) {
        if (APP_ENV === 'development') {
            throw new RuntimeException(
                'Database connection failed. Run "php install.php" first, or check config.php. '
                . 'MySQL said: ' . $e->getMessage(),
                0,
                $e
            );
        }
        throw new RuntimeException('The site is temporarily unavailable. Please try again shortly.', 0, $e);
    }

    return $pdo;
}

/* -------------------------------------------------------------------------
 | Output & URLs
 * ---------------------------------------------------------------------- */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = '/' . ltrim($path, '/');
    return BASE_PATH . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function app_url(string $path = ''): string
{
    return APP_ORIGIN . url($path);
}

function upload_url(?string $path): string
{
    if (!$path) {
        return '';
    }

    return url($path);
}

function upload_exists(?string $path): bool
{
    if (!$path) {
        return false;
    }

    $relative = str_replace('\\', '/', ltrim($path, '/'));
    if (!str_starts_with($relative, 'uploads/')) {
        return false;
    }

    $uploadRoot = realpath(ROOT_PATH . '/uploads');
    $filePath = realpath(ROOT_PATH . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    if ($uploadRoot === false || $filePath === false || !is_file($filePath)) {
        return false;
    }

    $uploadPrefix = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    return str_starts_with(strtolower($filePath), strtolower($uploadPrefix));
}

/**
 * Human readable upload limit in megabytes (e.g. "3" or "2.5").
 */
function upload_max_mb(): string
{
    $mb = UPLOAD_MAX_BYTES / (1024 * 1024);
    return rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.');
}

/* ----------------------------------------------------------------------
  | Site settings (admin-managed integrations)
  * ---------------------------------------------------------------------- */
function site_setting(string $key, string $default = ''): string
{
    static $cache = null;

    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
            $cache[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
    }

    return $cache[$key] ?? $default;
}

function notify_user(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): void
{
    db()->prepare(
        'INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)'
    )->execute([
        $userId,
        mb_substr($type, 0, 40),
        mb_substr($title, 0, 180),
        $body !== null ? mb_substr($body, 0, 1000) : null,
        $link !== null ? mb_substr($link, 0, 255) : null,
    ]);
}

function save_site_setting(string $key, string $value): void
{
    db()->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute([$key, $value]);
}

/**
 * Rebuild the static sitemap.xml using the current request's domain/base path.
 * Called automatically after guide/category/profile changes.
 */
function generate_static_sitemap(): bool
{
    if (!function_exists('sitemap_xml')) {
        require_once ROOT_PATH . '/app/controllers/site.php';
    }

    $path = ROOT_PATH . '/sitemap.xml';
    $xml = sitemap_xml();

    return @file_put_contents($path, $xml, LOCK_EX) !== false;
}

function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri = rawurldecode($uri);

    if (BASE_PATH !== '' && ($uri === BASE_PATH || str_starts_with($uri, BASE_PATH . '/'))) {
        $uri = substr($uri, strlen(BASE_PATH));
    }

    $uri = '/' . trim($uri, '/');

    return $uri === '/' ? '/' : $uri;
}

function current_url_with_query(): string
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    return current_path() . ($qs !== '' ? '?' . $qs : '');
}

function redirect(string $path, int $code = 302): void
{
    header('Location: ' . url($path), true, $code);
    exit;
}

function redirect_back(string $fallback = '/'): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '') {
        header('Location: ' . $ref, true, 303);
        exit;
    }
    redirect($fallback, 303);
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function get(string $key, $default = '')
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function query_with(array $overrides): string
{
    $params = $_GET;
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);

    // Use url() so the app's base path (subdirectory deployments) is preserved.
    // current_path() strips BASE_PATH, which would generate broken links that
    // point outside the app and trigger Apache's "Not Found" page.
    return url(current_path()) . ($qs !== '' ? '?' . $qs : '');
}

/* -------------------------------------------------------------------------
 | Views
 * ---------------------------------------------------------------------- */
function view(string $template, array $data = [], string $layout = 'main'): void
{
    $data['flashes'] = flashes();
    extract($data, EXTR_SKIP);

    ob_start();
    require ROOT_PATH . '/views/' . $template . '.php';
    $content = ob_get_clean();

    if ($layout === '') {
        echo $content;
        return;
    }

    require ROOT_PATH . '/views/layouts/' . $layout . '.php';
}

function partial(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require ROOT_PATH . '/views/partials/' . $template . '.php';
}

function not_found(): void
{
    http_response_code(404);
    view('pages/404', [
        'pageTitle'       => 'Page not found — ' . APP_NAME,
        'metaDescription' => 'The page you were looking for could not be found.',
        'bodyClass'       => 'page-404',
    ]);
    exit;
}

function forbidden(): void
{
    http_response_code(403);
    view('pages/403', [
        'pageTitle'       => 'Access denied — ' . APP_NAME,
        'metaDescription' => 'You do not have permission to view this page.',
    ]);
    exit;
}

/* -------------------------------------------------------------------------
 | CSRF
 * ---------------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!is_post()) {
        return;
    }

    $token = $_POST['_token'] ?? '';
    $expected = $_SESSION['_csrf'] ?? '';
    if (
        !is_string($token)
        || $token === ''
        || !is_string($expected)
        || $expected === ''
        || !hash_equals($expected, $token)
    ) {
        // JSON endpoints (the rich text editor uploads) must never receive an
        // HTML error page: the browser would fail with "Unexpected token '<'".
        if (is_upload_request()) {
            http_response_code(419);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'uploaded' => false,
                'error' => [
                    'message' => request_exceeds_post_max_size()
                        ? 'The image is too large. Please use an image under ' . upload_max_mb() . ' MB.'
                        : 'Your session expired. Reload the page and try again.',
                ],
            ]);
            exit;
        }

        if (str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')) {
            http_response_code(419);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'ok' => false,
                'error' => request_exceeds_post_max_size()
                    ? 'The submitted data is too large.'
                    : 'Your session expired. Reload the page and try again.',
            ]);
            exit;
        }

        http_response_code(419);
        view('pages/419', [
            'pageTitle'       => 'Session expired — ' . APP_NAME,
            'metaDescription' => 'Your session expired. Please go back and try again.',
        ]);
        exit;
    }
}

/**
 * True when the current request targets a rich text editor upload endpoint.
 */
function is_upload_request(): bool
{
    return str_ends_with(current_path(), '/upload-image');
}

/**
 * Detect a request whose body was dropped by PHP because it exceeded
 * post_max_size (in that case $_POST and $_FILES are empty).
 */
function request_exceeds_post_max_size(): bool
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $limit = ini_size_to_bytes((string) ini_get('post_max_size'));

    return $limit > 0 && $length > $limit;
}

/**
 * Convert a php.ini size value such as "8M" or "512K" to bytes.
 */
function ini_size_to_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }

    $number = (float) $value;
    $unit = strtolower(substr($value, -1));

    if ($unit === 'g') {
        $number *= 1024;
    }
    if ($unit === 'g' || $unit === 'm') {
        $number *= 1024;
    }
    if ($unit === 'g' || $unit === 'm' || $unit === 'k') {
        $number *= 1024;
    }

    return (int) $number;
}

/* -------------------------------------------------------------------------
 | Flash messages
 * ---------------------------------------------------------------------- */
function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $items;
}

/* -------------------------------------------------------------------------
 | Strings & formatting
 * ---------------------------------------------------------------------- */
function slugify(string $text): string
{
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false && $converted !== '') {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 120) : 'profile';
}

function unique_slug(PDO $pdo, string $table, string $base, ?int $ignoreId = null): string
{
    $allowed = ['va_profiles', 'categories', 'posts', 'articles', 'case_studies'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Invalid table for slug.');
    }

    $base = slugify($base);
    $slug = $base;
    $i = 2;

    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$slug];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
        if ($i > 500) {
            return $base . '-' . bin2hex(random_bytes(3));
        }
    }
}

/**
 * Columns actually present in a table. Used so optional fields added in newer
 * releases can be written when available and skipped safely on older databases.
 *
 * @return string[]
 */
function table_columns(PDO $pdo, string $table): array
{
    static $cache = [];

    $table = preg_replace('/[^a-z0-9_]/i', '', $table) ?? '';
    if ($table === '') {
        return [];
    }
    if (!array_key_exists($table, $cache)) {
        try {
            $cache[$table] = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $cache[$table] = [];
        }
    }

    return $cache[$table];
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : 'VA';
}

function avatar_tone(?int $seed): string
{
    $tones = ['tone-1', 'tone-2', 'tone-3', 'tone-4', 'tone-5', 'tone-6', 'tone-7', 'tone-8'];
    return $tones[abs((int) $seed) % count($tones)];
}

function rate_display($min, $max): string
{
    $min = $min !== null && $min !== '' ? (float) $min : null;
    $max = $max !== null && $max !== '' ? (float) $max : null;

    $fmt = static function (float $value): string {
        return '$' . rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    };

    if ($min !== null && $max !== null) {
        if ($min === $max) {
            return $fmt($min) . '/hr';
        }
        return $fmt($min) . "\u{2013}" . $fmt($max) . '/hr';
    }
    if ($min !== null) {
        return 'From ' . $fmt($min) . '/hr';
    }
    if ($max !== null) {
        return 'Up to ' . $fmt($max) . '/hr';
    }
    return 'Rate on request';
}

function availability_meta(?string $key): array
{
    return match ($key) {
        'full_time' => ['Full-time', 'open'],
        'part_time' => ['Part-time', 'open'],
        'project'   => ['Project-based', 'project'],
        'unavailable' => ['Unavailable', 'closed'],
        default     => ['Available', 'open'],
    };
}

function english_label(?string $key): string
{
    return match ($key) {
        'native'       => 'Native / bilingual',
        'fluent'       => 'Fluent',
        'professional' => 'Professional',
        'conversational' => 'Conversational',
        default        => 'Fluent',
    };
}

function status_meta(?string $status): array
{
    return match ($status) {
        'approved' => ['Approved', 'success'],
        'pending'  => ['In review', 'warning'],
        'rejected' => ['Needs changes', 'danger'],
        'hidden'   => ['Hidden', 'muted'],
        default    => ['Draft', 'muted'],
    };
}

function format_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/**
 * Semantic <time> element with a machine-readable datetime attribute.
 */
function time_tag(?string $datetime, ?string $format = null): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return e($datetime);
    }
    $label = $format ? date($format, $ts) : format_date($datetime);
    return '<time datetime="' . e(date('c', $ts)) . '">' . e($label) . '</time>';
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' min' . ($mins === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 2592000) {
        $days = (int) floor($diff / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    }
    return format_date($datetime);
}

function excerpt_text(string $text, int $limit = 160): string
{
    $plain = strip_tags($text);
    $plain = preg_replace('/[#>*_`\[\]]/', '', $plain) ?? $plain;
    $plain = trim(preg_replace('/\s+/', ' ', $plain) ?? $plain);
    if (mb_strlen($plain) <= $limit) {
        return $plain;
    }
    return rtrim(mb_substr($plain, 0, $limit - 1)) . '…';
}

/**
 * Normalize the "Quick takeaways" admin field (one item per line) for storage.
 */
function normalize_takeaways(string $raw, int $maxLines = 6, int $maxLen = 240): string
{
    $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
    $items = [];
    foreach ($lines as $line) {
        $line = trim(strip_tags($line));
        if ($line === '') {
            continue;
        }
        $items[] = mb_substr($line, 0, $maxLen);
        if (count($items) >= $maxLines) {
            break;
        }
    }
    return implode("\n", $items);
}

/**
 * Takeaways for a guide/article row, falling back to the original template copy.
 */
function takeaway_items($raw, array $fallback): array
{
    $raw = trim((string) ($raw ?? ''));
    if ($raw === '') {
        return $fallback;
    }
    $items = array_values(array_filter(array_map('trim', explode("\n", $raw)), 'strlen'));
    return $items ?: $fallback;
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_http_url(string $url): bool
{
    if ($url === '') {
        return false;
    }
    $parts = parse_url($url);
    return isset($parts['scheme'], $parts['host'])
        && in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

/* -------------------------------------------------------------------------
 | Lightweight markdown (safe, escapes HTML first)
 * ---------------------------------------------------------------------- */
function md_inline(string $text): string
{
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $text) ?? $text;

    $text = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', static function ($m) {
        return '<a href="' . e($m[2]) . '" rel="noopener" target="_blank">' . $m[1] . '</a>';
    }, $text) ?? $text;

    return $text;
}

function render_content(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $escaped = e($text);
    $lines = explode("\n", $escaped);

    $html = '';
    $paragraph = [];
    $listType = null;

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph) {
            $html .= '<p>' . md_inline(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        }
    };

    $closeList = static function () use (&$listType, &$html): void {
        if ($listType !== null) {
            $html .= '</' . $listType . '>';
            $listType = null;
        }
    };

    foreach ($lines as $line) {
        $trim = trim($line);

        if ($trim === '') {
            $flushParagraph();
            $closeList();
            continue;
        }

        if (preg_match('/^###\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            $closeList();
            $html .= '<h3>' . md_inline($m[1]) . '</h3>';
            continue;
        }

        if (preg_match('/^##\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            $closeList();
            $html .= '<h2>' . md_inline($m[1]) . '</h2>';
            continue;
        }

        if (preg_match('/^#\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            $closeList();
            $html .= '<h2>' . md_inline($m[1]) . '</h2>';
            continue;
        }

        if ($trim === '---') {
            $flushParagraph();
            $closeList();
            $html .= '<hr>';
            continue;
        }

        if (str_starts_with($trim, '> ')) {
            $flushParagraph();
            $closeList();
            $html .= '<blockquote>' . md_inline(substr($trim, 2)) . '</blockquote>';
            continue;
        }

        if (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            if ($listType !== 'ul') {
                $closeList();
                $html .= '<ul>';
                $listType = 'ul';
            }
            $html .= '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }

        if (preg_match('/^\d+\.\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            if ($listType !== 'ol') {
                $closeList();
                $html .= '<ol>';
                $listType = 'ol';
            }
            $html .= '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }

        $closeList();
        $paragraph[] = $trim;
    }

    $flushParagraph();
    $closeList();

    return $html;
}

/* -------------------------------------------------------------------------
 | Rich text (CKEditor) — sanitize on save, render safely
 * ---------------------------------------------------------------------- */
function sanitize_rich_html(string $html): string
{
    if (!is_rich_html($html)) {
        return $html;
    }

    $allowed = [
        'p' => true, 'br' => true, 'strong' => true, 'b' => true,
        'em' => true, 'i' => true, 'u' => true, 's' => true,
        'ul' => true, 'ol' => true, 'li' => true,
        'h2' => true, 'h3' => true, 'h4' => true,
        'blockquote' => true, 'a' => true, 'code' => true,
        'pre' => true, 'hr' => true, 'img' => true,
        // Tables inserted from the CKEditor toolbar.
        'table' => true, 'caption' => true, 'colgroup' => true, 'col' => true,
        'thead' => true, 'tbody' => true, 'tfoot' => true,
        'tr' => true, 'th' => true, 'td' => true,
    ];
    $removeEntirely = ['script' => true, 'style' => true, 'iframe' => true, 'object' => true, 'embed' => true, 'form' => true, 'input' => true, 'button' => true];

    $html = str_replace(["\r\n", "\r"], "\n", $html);
    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    // libxml assumes Latin-1 unless told otherwise. Without this declaration,
    // characters such as –, —, “ â€ and € are double-encoded into mojibake
    // when editor content is saved.
    $doc->loadHTML('<?xml encoding="UTF-8"?><div id="tb-rich-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $doc->documentElement;
    if (!$root) {
        return '';
    }

    $clean = static function (DOMNode $node) use (&$clean, $allowed, $removeEntirely): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (isset($removeEntirely[$tag])) {
                $node->removeChild($child);
                continue;
            }

            if (!isset($allowed[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $href = null;
            if ($tag === 'a') {
                $raw = trim($child->getAttribute('href'));
                $localPath = preg_replace('/[?#].*$/', '', $raw);
                $localUploadExists = !preg_match('#^/uploads/#', $localPath)
                    || upload_exists(substr($localPath, 1));
                if ($raw !== '' && $localUploadExists && preg_match('#^(https?://|mailto:|/)#i', $raw)) {
                    $href = $raw;
                }
            }

            $imgSrc = null;
            $imgAlt = '';
            if ($tag === 'img') {
                $raw = trim($child->getAttribute('src'));
                $localPath = preg_replace('/[?#].*$/', '', $raw);
                if ($raw !== '' && preg_match('#^/uploads/#', $localPath) && upload_exists(substr($localPath, 1))) {
                    $imgSrc = $raw;
                    $imgAlt = trim($child->getAttribute('alt'));
                } elseif ($raw !== '' && preg_match('#^https?://#i', $raw)) {
                    $imgSrc = $raw;
                    $imgAlt = trim($child->getAttribute('alt'));
                }
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $child->removeAttribute($attr->name);
            }

            if ($href !== null) {
                $child->setAttribute('href', $href);
                $child->setAttribute('rel', 'noopener');
                $child->setAttribute('target', '_blank');
            }

            if ($tag === 'img') {
                if ($imgSrc === null) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('src', $imgSrc);
                $child->setAttribute('alt', $imgAlt);
                $child->setAttribute('loading', 'lazy');
            }

            $clean($child);
        }
    };

    $clean($root);

    $output = '';
    foreach ($root->childNodes as $node) {
        $output .= $doc->saveHTML($node);
    }

    return trim($output);
}

/**
 * Repair text that was already double-encoded by the old rich-text sanitizer.
 * Only known mojibake sequences are replaced; normal text is left untouched.
 */
function repair_editor_mojibake(string $text): string
{
    static $map = null;

    if ($map === null) {
        $map = [];
        $originals = [
            "\u{2013}" => "\u{2013}", // en dash
            "\u{2014}" => "\u{2014}", // em dash
            "\u{201C}" => "\u{201C}", // left double quote
            "\u{201D}" => "\u{201D}", // right double quote
            "\u{2019}" => "\u{2019}", // right single quote
            "\u{20AC}" => "\u{20AC}", // euro
            "\u{00A0}" => ' ',        // non-breaking space
            "\u{00B7}" => "\u{00B7}",  // middle dot
            "\u{20B1}" => "\u{20B1}",  // Philippine peso
            "\u{2026}" => "\u{2026}",  // ellipsis
            "\u{2605}" => "\u{2605}",  // filled star
            "\u{2606}" => "\u{2606}",  // empty star
        ];

        // Reproduce the old sanitizer's mistake: UTF-8 bytes read as Latin-1,
        // repeated for as many layers as the content went through.
        foreach ($originals as $source => $replacement) {
            $variant = $source;
            for ($level = 0; $level < 5; $level++) {
                $variant = mb_convert_encoding($variant, 'UTF-8', 'Windows-1252');
                if ($variant === '' || !is_string($variant)) {
                    break;
                }
                $map[$variant] = $replacement;
            }
        }
    }

    return strtr($text, $map);
}

function is_rich_html(string $body): bool
{
    return (bool) preg_match('/<\s*\/?\s*(?:p|div|h[1-6]|ul|ol|li|blockquote|strong|b|em|i|u|s|a|br|hr|pre|code|img|table|figure|script|style|iframe|object|embed|form)\b/i', $body);
}

function render_guide_body(string $body): string
{
    return is_rich_html($body) ? sanitize_rich_html($body) : render_content($body);
}

function render_bio(string $bio): string
{
    if (trim($bio) === '') {
        return '';
    }

    $decoded = html_entity_decode($bio, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!is_rich_html($decoded)) {
        return nl2br(e($decoded));
    }

    $safe = sanitize_rich_html($decoded);
    return preg_replace('/<p>\s*<\/p>/i', '', $safe) ?? $safe;
}

/* -------------------------------------------------------------------------
 | Profile completeness
 * ---------------------------------------------------------------------- */
function profile_completeness(array $profile, int $skillCount, int $portfolioCount, int $testimonialCount): array
{
    $checks = [
        ['label' => 'Add a profile photo',                'done' => !empty($profile['photo']),                         'points' => 10],
        ['label' => 'Write a clear headline',             'done' => mb_strlen((string) ($profile['headline'] ?? '')) >= 20, 'points' => 10],
        ['label' => 'Write a detailed bio (200+ chars)',  'done' => mb_strlen(trim(strip_tags((string) ($profile['bio'] ?? '')))) >= 200,  'points' => 15],
        ['label' => 'Choose a specialty category',        'done' => !empty($profile['category_id']),                   'points' => 5],
        ['label' => 'Set your hourly rate',               'done' => !empty($profile['hourly_rate_min']) || !empty($profile['hourly_rate_max']), 'points' => 10],
        ['label' => 'List at least 3 skills',             'done' => $skillCount >= 3,                                  'points' => 15],
        ['label' => 'Add 2 portfolio case studies',       'done' => $portfolioCount >= 2,                              'points' => 20],
        ['label' => 'Collect 1 client testimonial',       'done' => $testimonialCount >= 1,                            'points' => 10],
        ['label' => 'Add a 1-minute intro video (bonus)', 'done' => !empty($profile['video_url']),                     'points' => 5],
    ];

    $score = 0;
    foreach ($checks as $check) {
        if ($check['done']) {
            $score += $check['points'];
        }
    }

    return ['percent' => min(100, $score), 'checks' => $checks];
}

/* -------------------------------------------------------------------------
 | Uploads
 * ---------------------------------------------------------------------- */
function save_upload(array $file, ?string $existing = null): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('The image is too large. Maximum size is ' . upload_max_mb() . ' MB.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('The image is too large. Maximum size is ' . upload_max_mb() . ' MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($map[$mime])) {
        throw new RuntimeException('Please upload a JPG, PNG, or WebP image.');
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('That file does not look like a valid image.');
    }

    $dir = ROOT_PATH . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('The uploads folder is not writable.');
    }

    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    $target = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('The image could not be saved. Please try again.');
    }

    if ($existing && str_starts_with($existing, 'uploads/')) {
        @unlink(ROOT_PATH . '/' . $existing);
    }

    return 'uploads/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        @unlink(ROOT_PATH . '/' . $path);
    }
}

/* -------------------------------------------------------------------------
 | Logging
 * ---------------------------------------------------------------------- */
function log_error(Throwable $e): void
{
    $dir = ROOT_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = sprintf(
        "[%s] %s: %s in %s:%d\n%s\n\n",
        date('c'),
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @file_put_contents($dir . '/app.log', $line, FILE_APPEND);
}

/* -------------------------------------------------------------------------
 | Login throttling
 * ---------------------------------------------------------------------- */
function login_blocked(string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmt->execute([$ip]);
    return (int) $stmt->fetchColumn() >= 6;
}

function record_login_attempt(string $ip, string $email, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (ip, email, success, attempted_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$ip, mb_substr($email, 0, 180), $success ? 1 : 0]);

    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 2 DAY)');
    }
}

/* -------------------------------------------------------------------------
 | Misc
 * ---------------------------------------------------------------------- */
function client_ip(): string
{
    return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function current_sort_options(): array
{
    return [
        'featured'   => 'Featured first',
        'newest'     => 'Newest members',
        'experience' => 'Most experience',
        'rate_low'   => 'Rate: low to high',
        'rate_high'  => 'Rate: high to low',
    ];
}

function is_hx(): bool
{
    return strtolower((string) ($_SERVER['HTTP_HX_REQUEST'] ?? '')) === 'true';
}

function site_service_offerings(): array
{
    return [
        [
            'slug' => 'website-design-development',
            'title' => 'Website design and development',
            'description' => 'Responsive business websites, landing pages, CMS updates, and ongoing improvements.',
            'image' => 'img/services/website-design.jpg',
            'alt' => 'A tablet displaying a website and content previews',
        ],
        [
            'slug' => 'ecommerce-store-management',
            'title' => 'E-commerce store management',
            'description' => 'Product listings, storefront updates, order workflows, and day-to-day shop support.',
            'image' => 'img/services/ecommerce.jpg',
            'alt' => 'A shopper browsing a checkout page with a payment card',
        ],
        [
            'slug' => 'branding-graphic-design',
            'title' => 'Branding and graphic design',
            'description' => 'Brand identity, social graphics, marketing materials, and presentation design.',
            'image' => 'img/services/branding-design.jpg',
            'alt' => 'A color reference book and tablet used for visual design',
        ],
        [
            'slug' => 'social-media-management',
            'title' => 'Social media management',
            'description' => 'Content calendars, captions, scheduling, and day-to-day channel support.',
            'image' => 'img/services/social-media.jpg',
            'alt' => 'A social media feed open on a smartphone held in both hands',
        ],
        [
            'slug' => 'seo-content-optimization',
            'title' => 'SEO and content optimization',
            'description' => 'Keyword research, technical checks, metadata, and on-page content improvements.',
            'image' => 'img/services/seo-analytics.jpg',
            'alt' => 'A line graph on a monitor showing website performance data',
        ],
        [
            'slug' => 'copywriting-content-production',
            'title' => 'Copywriting and content production',
            'description' => 'Website copy, articles, product descriptions, and campaign content for your audience.',
            'image' => 'img/services/content-writing.jpg',
            'alt' => 'A writer taking notes beside an open laptop',
        ],
        [
            'slug' => 'short-form-video-editing',
            'title' => 'Short-form video editing',
            'description' => 'Reels, Shorts, and TikTok edits with captions and platform-ready formatting.',
            'image' => 'img/services/video-editing.jpg',
            'alt' => 'Video clips and audio tracks in a video editing timeline',
        ],
        [
            'slug' => 'paid-advertising-support',
            'title' => 'Paid advertising support',
            'description' => 'Meta and Google campaign setup, creative coordination, and performance reporting.',
            'image' => 'img/services/paid-advertising.jpg',
            'alt' => 'The words digital marketing arranged on a desk',
        ],
        [
            'slug' => 'email-marketing-automation',
            'title' => 'Email marketing and automation',
            'description' => 'Newsletters, campaign production, audience segments, and essential customer journeys.',
            'image' => 'img/services/email-marketing.jpg',
            'alt' => 'An email app displayed on a smartphone screen',
        ],
        [
            'slug' => 'crm-customer-support',
            'title' => 'CRM and customer support',
            'description' => 'Helpdesk and CRM updates, customer replies, lead follow-up, and process documentation.',
            'image' => 'img/services/customer-support.jpg',
            'alt' => 'A customer support specialist wearing a headset at her workstation',
        ],
    ];
}

/* -------------------------------------------------------------------------
 | Pricing (standard market rates, shown with the service offerings)
 * ---------------------------------------------------------------------- */
function site_pricing_services(): array
{
    $services = [
        [
            'key'   => 'website-design-development',
            'label' => 'Website design and development',
            'unit'  => 'project',
            'packages' => [
                ['label' => 'Essentials', 'price' => 35000,  'note' => 'Landing page or 3-page site'],
                ['label' => 'Standard',   'price' => 65000,  'note' => '5–8 page business website with CMS'],
                ['label' => 'Advanced',   'price' => 130000, 'note' => 'E-commerce or custom features'],
            ],
        ],
        [
            'key'   => 'ecommerce-store-management',
            'label' => 'E-commerce store management',
            'unit'  => 'month',
            'packages' => [
                ['label' => 'Essentials', 'price' => 15000, 'note' => 'Up to 50 products'],
                ['label' => 'Standard',   'price' => 25000, 'note' => 'Up to 200 products, orders and support'],
                ['label' => 'Advanced',   'price' => 40000, 'note' => '200+ products, multi-channel'],
            ],
        ],
        [
            'key'   => 'branding-graphic-design',
            'label' => 'Branding and graphic design',
            'unit'  => 'project',
            'packages' => [
                ['label' => 'Essentials', 'price' => 15000, 'note' => 'Logo and basic brand kit'],
                ['label' => 'Standard',   'price' => 30000, 'note' => 'Full identity system'],
                ['label' => 'Advanced',   'price' => 55000, 'note' => 'Identity plus collateral suite'],
            ],
        ],
        [
            'key'   => 'social-media-management',
            'label' => 'Social media management',
            'unit'  => 'month',
            'packages' => [
                ['label' => 'Essentials', 'price' => 12000, 'note' => '1 platform, 8 posts'],
                ['label' => 'Standard',   'price' => 20000, 'note' => '2 platforms, 16 posts'],
                ['label' => 'Advanced',   'price' => 32000, 'note' => '3 platforms, 24 posts and community'],
            ],
        ],
        [
            'key'   => 'seo-content-optimization',
            'label' => 'SEO and content optimization',
            'unit'  => 'month',
            'packages' => [
                ['label' => 'Essentials', 'price' => 15000, 'note' => 'Technical fixes and on-page basics'],
                ['label' => 'Standard',   'price' => 28000, 'note' => 'SEO strategy, content and reporting'],
                ['label' => 'Advanced',   'price' => 45000, 'note' => 'Full SEO program with GEO and AEO'],
            ],
        ],
        [
            'key'   => 'copywriting-content-production',
            'label' => 'Copywriting and content production',
            'unit'  => 'project',
            'packages' => [
                ['label' => 'Essentials', 'price' => 6000,  'note' => 'One 1,000-word article'],
                ['label' => 'Standard',   'price' => 15000, 'note' => 'Website copy for 5 pages'],
                ['label' => 'Advanced',   'price' => 28000, 'note' => 'Content pack for a full campaign'],
            ],
        ],
        [
            'key'   => 'short-form-video-editing',
            'label' => 'Short-form video editing',
            'unit'  => 'project',
            'packages' => [
                ['label' => 'Essentials', 'price' => 8000,  'note' => '4 short videos'],
                ['label' => 'Standard',   'price' => 15000, 'note' => '8 short videos'],
                ['label' => 'Advanced',   'price' => 26000, 'note' => '16 short videos'],
            ],
        ],
        [
            'key'   => 'paid-advertising-support',
            'label' => 'Paid advertising support',
            'unit'  => 'month',
            'packages' => [
                ['label' => 'Essentials', 'price' => 10000, 'note' => '1 platform'],
                ['label' => 'Standard',   'price' => 18000, 'note' => '2 platforms with reporting'],
                ['label' => 'Advanced',   'price' => 30000, 'note' => 'Full funnel, creative and reporting'],
            ],
        ],
        [
            'key'   => 'email-marketing-automation',
            'label' => 'Email marketing and automation',
            'unit'  => 'project',
            'packages' => [
                ['label' => 'Essentials', 'price' => 8000,  'note' => 'Newsletter setup'],
                ['label' => 'Standard',   'price' => 15000, 'note' => 'Setup plus core flows'],
                ['label' => 'Advanced',   'price' => 28000, 'note' => 'Platform and full automation build'],
            ],
        ],
        [
            'key'   => 'crm-customer-support',
            'label' => 'CRM and customer support',
            'unit'  => 'month',
            'packages' => [
                ['label' => 'Essentials', 'price' => 15000, 'note' => 'Inbox and CRM updates'],
                ['label' => 'Standard',   'price' => 25000, 'note' => 'Support, lead follow-up and docs'],
                ['label' => 'Advanced',   'price' => 38000, 'note' => 'Full support operations'],
            ],
        ],
    ];

    // Attach the matching service artwork (used as the estimate card backdrop).
    $artwork = [];
    foreach (site_service_offerings() as $offering) {
        $artwork[$offering['slug']] = $offering;
    }
    foreach ($services as &$service) {
        $service['image'] = $artwork[$service['key']]['image'] ?? '';
        $service['image_alt'] = $artwork[$service['key']]['alt'] ?? '';
    }
    unset($service);

    return $services;
}

function site_pricing_addons(): array
{
    return [
        ['key' => 'rush',    'label' => 'Expedited timeline',   'note' => 'Delivery in under two weeks', 'multiplier' => 0.25],
        ['key' => 'support', 'label' => '30-day support',       'note' => 'Post-delivery help and fixes', 'multiplier' => 0.10],
        ['key' => 'content', 'label' => 'Extra content batch',  'note' => 'Additional pages or posts',    'multiplier' => 0.15],
    ];
}

/**
 * Frequently asked questions. Rendered on the home page and emitted as
 * FAQPage structured data for search and AI answer engines.
 */
function site_faqs(): array
{
    return [
        [
            'question' => 'How do I get a price?',
            'answer'   => 'Use the pricing estimator on our home page to see standard rates for each service, or send us your project details. We clarify the scope and provide a written proposal with deliverables, timeline, and total price before you decide.',
        ],
        [
            'question' => 'How much does a project cost?',
            'answer'   => 'Standard rates are published per service and package. Website projects start at ₱35,000, ongoing SEO or social media support starts at ₱12,000 per month, and larger or custom scopes are quoted after a short scope review. Every proposal confirms the final price before work begins.',
        ],
        [
            'question' => 'Who will I work with?',
            'answer'   => 'You work with Talabalita as your agency contact. We coordinate the Filipino team members best suited to the approved project scope, so you have one point of contact throughout.',
        ],
        [
            'question' => 'Can I request just one service?',
            'answer'   => 'Yes. Tell us what you need, whether it is a defined one-time project or ongoing support, and we will confirm whether it is a fit.',
        ],
        [
            'question' => 'How can I apply to join the team?',
            'answer'   => 'Visit our team page and create an application profile with your experience and work samples. We review it for suitable opportunities.',
        ],
    ];
}

/* -------------------------------------------------------------------------
 | Icons (Lucide SVG, rendered by assets/vendor/lucide/lucide.min.js)
 * ---------------------------------------------------------------------- */
/* -------------------------------------------------------------------------
 | Languages (free translation via Google Translate + RTL support)
 * ---------------------------------------------------------------------- */
function available_languages(): array
{
    return [
        'en'    => ['native' => 'English',          'rtl' => false],
        'tl'    => ['native' => 'Filipino',         'rtl' => false],
        'es'    => ['native' => 'Español',          'rtl' => false],
        'pt'    => ['native' => 'Português',        'rtl' => false],
        'fr'    => ['native' => 'Français',         'rtl' => false],
        'de'    => ['native' => 'Deutsch',          'rtl' => false],
        'it'    => ['native' => 'Italiano',         'rtl' => false],
        'hi'    => ['native' => 'हिन्दी',             'rtl' => false],
        'ja'    => ['native' => '日本語',            'rtl' => false],
        'ko'    => ['native' => '한국어',            'rtl' => false],
        'zh-CN' => ['native' => '中文（简体）',      'rtl' => false],
        'id'    => ['native' => 'Bahasa Indonesia', 'rtl' => false],
        'vi'    => ['native' => 'Tiếng Việt',       'rtl' => false],
        'tr'    => ['native' => 'Türkçe',           'rtl' => false],
        'ar'    => ['native' => 'العربية',          'rtl' => true],
        'he'    => ['native' => 'עברית',            'rtl' => true],
        'fa'    => ['native' => 'فارسی',            'rtl' => true],
        'ur'    => ['native' => 'اردو',             'rtl' => true],
    ];
}

/**
 * Active language, read from the cookie Google Translate uses.
 * The custom switcher writes "/en/<code>" and reloads the page.
 */
function current_language(): string
{
    $cookie = (string) ($_COOKIE['googtrans'] ?? '');
    if ($cookie !== '' && preg_match('#^/(?:auto|en)/([A-Za-z-]+)$#', $cookie, $match)) {
        $requested = strtolower($match[1]);
        foreach (array_keys(available_languages()) as $code) {
            if (strtolower($code) === $requested) {
                return $code;
            }
        }
    }

    return 'en';
}

function is_rtl(?string $language = null): bool
{
    $language = $language ?? current_language();
    return !empty(available_languages()[$language]['rtl']);
}

function svg_icon(string $name, string $class = 'icon', int $size = 20): string
{
    $icons = [
        'calendar'    => 'calendar-days',
        'cart'        => 'shopping-cart',
        'megaphone'   => 'megaphone',
        'calculator'  => 'calculator',
        'headset'     => 'headset',
        'home'        => 'house',
        'heart'       => 'heart',
        'code'        => 'code',
        'pen'         => 'pencil',
        'play'        => 'play',
        'pause'       => 'pause',
        'video'       => 'video',
        'chat'        => 'message-circle',
        'spark'       => 'sparkles',
        'star'        => 'star',
        'briefcase'   => 'briefcase',
        'chart'       => 'bar-chart-3',
        'search'      => 'search',
        'check'       => 'check',
        'badge'       => 'badge-check',
        'arrow'       => 'arrow-right',
        'arrow-left'  => 'arrow-left',
        'arrow-up'    => 'arrow-up',
        'mail'        => 'mail',
        'lock'        => 'lock',
        'eye'         => 'eye',
        'plus'        => 'plus',
        'trash'       => 'trash-2',
        'bookmark'    => 'bookmark',
        'users'       => 'users',
        'user'        => 'user',
        'clock'       => 'clock',
        'pin'         => 'map-pin',
        'external'    => 'external-link',
        'chevron-down' => 'chevron-down',
        'chevron-left'  => 'chevron-left',
        'chevron-right' => 'chevron-right',
        'globe'       => 'globe',
        'languages'   => 'languages',
        'menu'        => 'menu',
        'x'           => 'x',
        'grid'        => 'layout-grid',
        'list'        => 'list',
        'image'       => 'image',
        'flag'        => 'flag',
        'send'        => 'send',
        'filter'      => 'filter',
        'info'        => 'info',
        'alert'       => 'circle-alert',
        'award'       => 'award',
        'bell'        => 'bell',
        'dollar'      => 'dollar-sign',
        'shield'      => 'shield-check',
        'logout'      => 'log-out',
    ];

    $icon = $icons[$name] ?? 'sparkles';
    $classes = trim('lucide-icon ' . $class);

    return '<i data-lucide="' . e($icon) . '" class="' . e($classes) . '" style="width:' . $size . 'px;height:' . $size . 'px" aria-hidden="true"></i>';
}

function stars_html(float $rating): string
{
    $rating = max(0, min(5, $rating));
    $full = (int) round($rating);
    $stars = str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    return '<span class="stars" aria-label="Rated ' . e(number_format($rating, 1)) . ' out of 5">' . $stars . '</span>';
}

function skill_level_label(?string $level): string
{
    return match ($level) {
        'expert' => 'Expert',
        'advanced' => 'Advanced',
        'intermediate' => 'Intermediate',
        'beginner' => 'Beginner',
        default => 'Skilled',
    };
}

function json_ld(array $data): string
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    return $json === false ? '' : '<script type="application/ld+json">' . $json . '</script>';
}

function shortlist_ids(): array
{
    $ids = $_SESSION['shortlist'] ?? [];
    if (!is_array($ids)) {
        return [];
    }
    return array_values(array_unique(array_filter(array_map('intval', $ids))));
}

function shortlist_count(): int
{
    return count(shortlist_ids());
}

function is_shortlisted(int $profileId): bool
{
    return in_array($profileId, shortlist_ids(), true);
}
