<?php
/**
 * Front-end runtime: HTMX (partial swaps), Alpine (menus/dialogs),
 * Lucide (SVG icons) and Motion One (subtle scroll reveals).
 *
 * Local builds in /assets/vendor/ are preferred. If a file was not uploaded,
 * use the CDN build directly. Requesting a missing local file would produce a
 * 404 with an HTML body, which browsers log as a MIME-type error.
 *
 * app.js loads after HTMX but BEFORE Alpine: the Alpine CDN build starts as
 * soon as it executes, so components registered from app.js (on alpine:init)
 * would otherwise miss their elements.
 */
$runtimeRoot = dirname(__DIR__, 2) . '/assets/';

function runtime_src(string $localPath, string $cdnUrl, string $root): string
{
    if (is_file($root . $localPath)) {
        return asset($localPath) . '?v=' . rawurlencode(ASSET_VERSION);
    }
    return $cdnUrl;
}

$runtimeBeforeApp = [
    'vendor/htmx/htmx.min.js'     => 'https://unpkg.com/htmx.org@2.0.4/dist/htmx.min.js',
];
$runtimeAfterApp = [
    'vendor/alpine/alpine.min.js' => 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js',
    'vendor/lucide/lucide.min.js' => 'https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js',
    'vendor/motion/motion.min.js' => 'https://cdn.jsdelivr.net/npm/motion@10.16.4/dist/motion.min.js',
];
?>
<?php foreach ($runtimeBeforeApp as $localPath => $cdnUrl): ?>
    <script src="<?= e(runtime_src($localPath, $cdnUrl, $runtimeRoot)) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= asset('js/app.js') ?>?v=<?= e(ASSET_VERSION) ?>" defer></script>
<?php foreach ($runtimeAfterApp as $localPath => $cdnUrl): ?>
    <script src="<?= e(runtime_src($localPath, $cdnUrl, $runtimeRoot)) ?>" defer></script>
<?php endforeach; ?>
<?php if (site_setting('trustpilot_business_unit_id') !== '' && site_setting('trustpilot_template_id') !== ''): ?>
    <script type="text/javascript" src="https://widget.trustpilot.com/bootstrap/v5/tp.widget.bootstrap.min.js" async></script>
<?php endif; ?>
