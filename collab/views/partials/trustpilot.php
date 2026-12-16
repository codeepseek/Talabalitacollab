<?php
/**
 * Trustpilot rating.
 *
 * Configure under Admin -> Settings:
 * - trustpilot_profile_url       Public profile, e.g. https://www.trustpilot.com/review/talabalita.com
 * - trustpilot_business_unit_id  From Trustpilot Business -> Share & promote -> Website widgets
 * - trustpilot_template_id       From the TrustBox embed code
 *
 * Renders nothing until at least the profile URL is configured. The official
 * TrustBox only displays real Trustpilot data, so no rating is ever invented.
 *
 * Optional: $tpVariant ('default' or 'footer') and $tpTheme ('light' or 'dark').
 *
 * @var string $tpVariant
 * @var string $tpTheme
 */
$tpProfile = trim(site_setting('trustpilot_profile_url'));
$tpBusiness = trim(site_setting('trustpilot_business_unit_id'));
$tpTemplate = trim(site_setting('trustpilot_template_id'));
$tpCanWidget = $tpProfile !== '' && $tpBusiness !== '' && $tpTemplate !== '';
$tpVariant = $tpVariant ?? 'default';
$tpTheme = $tpTheme ?? ($tpVariant === 'footer' ? 'dark' : 'light');

if ($tpProfile === '' && !$tpCanWidget) {
    return;
}
?>
<div class="trustpilot-slot trustpilot-slot-<?= e($tpVariant) ?>">
    <?php if ($tpCanWidget): ?>
        <div class="trustpilot-widget"
             data-locale="en-US"
             data-template-id="<?= e($tpTemplate) ?>"
             data-businessunit-id="<?= e($tpBusiness) ?>"
             data-style-height="24px"
             data-style-width="100%"
             data-theme="<?= e($tpTheme) ?>">
            <a href="<?= e($tpProfile) ?>" target="_blank" rel="noopener">Trustpilot</a>
        </div>
    <?php else: ?>
        <a class="trustpilot-link" href="<?= e($tpProfile) ?>" target="_blank" rel="noopener">
            <span class="trustpilot-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M12 2.6l2.86 6.03 6.59.78-4.9 4.56 1.32 6.5L12 17.3l-5.87 3.17 1.32-6.5-4.9-4.56 6.59-.78L12 2.6z"/></svg>
            </span>
            <span>Read our reviews on Trustpilot</span>
        </a>
    <?php endif; ?>
</div>
