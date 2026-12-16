<?php
/**
 * Single stylesheet: Tailwind CSS + daisyUI components + app layout bridge.
 * Source: assets/css/app-tailwind.css (rebuild with `npm run build:css`).
 * Bump ASSET_VERSION in the active config after rebuilding.
 */
?>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>?v=<?= e(ASSET_VERSION) ?>">
