<?php
/**
 * Brand logo.
 * The wordmark comes from assets/img/brand.png (transparent PNG, trimmed).
 * The trademark notice is rendered as text so it stays crisp at every size.
 * The footer variant is inverted to white via .brand-light in the CSS.
 */
?>
<span class="brand-lockup">
    <img class="brand-logo" src="<?= e(asset('img/brand.png') . '?v=' . rawurlencode(ASSET_VERSION)) ?>" alt="<?= e(APP_NAME) ?>" width="552" height="125" decoding="async">
    <sup class="brand-tm" aria-hidden="true">™</sup>
</span>
