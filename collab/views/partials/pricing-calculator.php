<?php
/**
 * Pricing estimator shown once with the service offerings.
 *
 * Standard rates live in site_pricing_services() / site_pricing_addons().
 * Alpine (pricingCalculator in app.js) recalculates the estimate live;
 * the JSON payload below is the single source of truth for the client side.
 *
 * @var array $pricingServices
 * @var array $pricingAddons
 */
$pricingServices = $pricingServices ?? site_pricing_services();
$pricingAddons = $pricingAddons ?? site_pricing_addons();
$pricingPayload = array_map(static function (array $service): array {
    $service['image_url'] = !empty($service['image']) ? asset($service['image']) : '';
    return $service;
}, $pricingServices);
$pricingJson = json_encode(
    ['services' => $pricingPayload, 'addons' => $pricingAddons],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>
<section class="section pricing-section" id="pricing" x-data="pricingCalculator('pricing-data', '<?= e(url('/contact')) ?>')">
    <img
        class="pricing-section-bg"
        :src="service ? service.image_url : ''"
        alt=""
        aria-hidden="true"
        decoding="async"
        x-show="service && service.image_url"
        x-cloak
    >
    <span class="pricing-section-shade" aria-hidden="true"></span>
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Pricing</span>
                <h2>Estimate your project investment</h2>
                <p class="section-lede">Pick a service, a package, and any extras to see a standard rate. Your written proposal confirms the final scope, timeline, and price before you commit.</p>
            </div>
        </div>

        <script type="application/json" id="pricing-data"><?= $pricingJson ?></script>
        <div class="pricing-calculator">
            <div class="pricing-controls">
                <fieldset class="pricing-group">
                    <legend><span class="pricing-step">1</span> Choose a service</legend>
                    <div class="pricing-service-list">
                        <?php foreach ($pricingServices as $service): ?>
                            <button
                                type="button"
                                class="pricing-service"
                                :class="{ 'is-active': serviceKey === '<?= e($service['key']) ?>' }"
                                @click="selectService('<?= e($service['key']) ?>')"
                            ><?= e($service['label']) ?></button>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="pricing-group">
                    <legend><span class="pricing-step">2</span> Choose a package</legend>
                    <div class="pricing-tier-list">
                        <?php for ($tier = 0; $tier < 3; $tier++): ?>
                            <label class="pricing-tier" :class="{ 'is-active': packageIndex === <?= $tier ?> }">
                                <input type="radio" name="pricing-tier" value="<?= $tier ?>" x-model.number="packageIndex">
                                <span class="pricing-tier-name" x-text="packages[<?= $tier ?>] ? packages[<?= $tier ?>].label : ''"></span>
                                <span class="pricing-tier-price" x-text="packages[<?= $tier ?>] ? formatPrice(packages[<?= $tier ?>].price) : ''"></span>
                                <span class="pricing-tier-note" x-text="packages[<?= $tier ?>] ? packages[<?= $tier ?>].note : ''"></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <fieldset class="pricing-group">
                    <legend><span class="pricing-step">3</span> Add extras</legend>
                    <div class="pricing-addon-list">
                        <?php foreach ($pricingAddons as $addon): ?>
                            <label class="pricing-addon">
                                <input type="checkbox" value="<?= e($addon['key']) ?>" x-model="selectedAddons">
                                <span class="pricing-addon-copy">
                                    <span class="pricing-addon-label"><?= e($addon['label']) ?></span>
                                    <span class="pricing-addon-note"><?= e($addon['note']) ?></span>
                                </span>
                                <span class="pricing-addon-rate">+<?= (int) round($addon['multiplier'] * 100) ?>%</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>

            <aside class="pricing-summary" aria-live="polite">
                <span class="eyebrow eyebrow-light">Your estimate</span>
                <p class="pricing-summary-service" x-text="service ? service.label : ''"></p>
                <div class="pricing-summary-total">
                    <span class="pricing-amount" x-text="formattedTotal"></span>
                    <span class="pricing-unit" x-text="unitLabel"></span>
                </div>
                <dl class="pricing-breakdown">
                    <div>
                        <dt>Package</dt>
                        <dd x-text="currentPackage ? currentPackage.label : '—'"></dd>
                    </div>
                    <div>
                        <dt>Base rate</dt>
                        <dd x-text="currentPackage ? formatPrice(currentPackage.price) : '₱0'"></dd>
                    </div>
                    <div x-show="addonRate > 0" x-cloak>
                        <dt>Extras</dt>
                        <dd x-text="'+' + Math.round(addonRate * 100) + '%'"></dd>
                    </div>
                </dl>
                <p class="pricing-disclaimer">Standard market rates for professional delivery, not teaser prices. Final quotes are confirmed after a scope review.</p>
                <a class="primary button" href="<?= url('/contact') ?>" :href="proposalUrl">Request a proposal <?= svg_icon('arrow', 'icon', 16) ?></a>
                <a class="pricing-more" href="<?= url('/how-it-works') ?>">How projects work</a>
                <p class="pricing-assurance"><?= svg_icon('shield', 'icon', 15) ?><span>No obligation. Scope, timing, and price are confirmed in writing before work starts.</span></p>
                <noscript><p class="pricing-noscript">Enable JavaScript to use the estimator, or <a href="<?= url('/contact') ?>">contact us</a> for a quote.</p></noscript>
            </aside>
        </div>
    </div>
</section>
