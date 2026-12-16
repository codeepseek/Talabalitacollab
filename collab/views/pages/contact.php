<section class="page-hero page-hero-contact">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Contact']]]); ?>
        <span class="eyebrow">Start a conversation</span>
        <h1>Tell us about your project</h1>
        <p>Share the outcome you’re looking for, the work involved, and any timing or budget context. We’ll review your request and follow up about fit and next steps.</p>
    </div>
</section>

<section class="section">
    <div class="app-container contact-layout">
        <div class="contact-info">
            <h2>One clear point of contact.</h2>
            <p>We’ll learn what you need, ask any follow-up questions, and confirm whether our team is a fit before preparing a proposal.</p>

            <div class="contact-info-card">
                <span class="feature-icon"><?= svg_icon('mail', 'icon', 22) ?></span>
                <div>
                    <strong>Email us directly</strong>
                    <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a>
                </div>
            </div>

            <div class="contact-info-card">
                <span class="feature-icon"><?= svg_icon('clock', 'icon', 22) ?></span>
                <div>
                    <strong>What happens next</strong>
                    <p>We review your brief and reply by email. If the project looks like a fit, we’ll clarify scope, timing, and proposal details.</p>
                </div>
            </div>

            <div class="contact-info-card">
                <span class="feature-icon"><?= svg_icon('shield', 'icon', 22) ?></span>
                <div>
                    <strong>Applying to join the team?</strong>
                    <p>Share your experience and work samples on our team application page so we can review your skills for future opportunities.</p>
                </div>
            </div>

            <div class="contact-links">
                <a href="<?= url('/how-it-works') ?>">How projects work <?= svg_icon('arrow', 'icon', 15) ?></a>
                <a href="<?= url('/join-team') ?>">Join the team <?= svg_icon('arrow', 'icon', 15) ?></a>
                <a href="<?= url('/about') ?>">About our agency <?= svg_icon('arrow', 'icon', 15) ?></a>
            </div>
        </div>

        <div class="contact-form-card">
            <h2>Request a proposal</h2>

            <?php if ($errors): ?>
                <div class="red message form-errors" role="alert">
                    <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= url('/contact') ?>">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <?php if (!empty($pricing)): ?>
                    <div class="contact-pricing-summary">
                        <div class="contact-pricing-copy">
                            <span class="eyebrow">Your estimate</span>
                            <strong><?= e($pricing['service'] ?: 'Selected service') ?></strong>
                            <span>
                                <?= e($pricing['package'] ?: 'Custom scope') ?>
                                <?php if (!empty($pricing['addons'])): ?> + <?= e($pricing['addons']) ?><?php endif; ?>
                            </span>
                        </div>
                        <div class="contact-pricing-amount">
                            ₱<?= number_format((int) ($pricing['estimate'] ?? 0)) ?><small><?= ($pricing['unit'] ?? '') === 'month' ? '/month' : '' ?></small>
                        </div>
                    </div>
                    <p class="contact-pricing-note">Sent with your inquiry so the team can prepare an accurate proposal. We'll confirm the final scope and price before any work starts.</p>
                    <input type="hidden" name="pricing_service" value="<?= e($pricing['service'] ?? '') ?>">
                    <input type="hidden" name="pricing_package" value="<?= e($pricing['package'] ?? '') ?>">
                    <input type="hidden" name="pricing_estimate" value="<?= (int) ($pricing['estimate'] ?? 0) ?>">
                    <input type="hidden" name="pricing_unit" value="<?= e($pricing['unit'] ?? '') ?>">
                    <input type="hidden" name="pricing_addons" value="<?= e($pricing['addons'] ?? '') ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="field">
                        <label for="contact-name">Your name</label>
                        <input type="text" id="contact-name" name="name" required autocomplete="name" value="<?= e($old['name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="contact-email">Email</label>
                        <input type="email" id="contact-email" name="email" required autocomplete="email" value="<?= e($old['email'] ?? '') ?>" placeholder="you@example.com">
                    </div>
                </div>

                <div class="field">
                    <label for="contact-subject">What kind of support do you need?</label>
                    <select id="contact-subject" name="subject">
                        <option value="">Choose a service area</option>
                        <?php foreach (['Website or digital experience', 'Design or creative production', 'Marketing or content', 'Business or customer support', 'Other / not sure yet'] as $service): ?>
                            <option value="<?= e($service) ?>" <?= ($old['subject'] ?? '') === $service ? 'selected' : '' ?>><?= e($service) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="contact-message">Project details</label>
                    <textarea id="contact-message" name="message" rows="7" required maxlength="5000" placeholder="What are you trying to accomplish? Include deliverables, timing, and any useful links or references."><?= e($old['message'] ?? '') ?></textarea>
                    <p class="field-hint">Please don’t include passwords or sensitive financial information. A proposal and price will be shared before work begins.</p>
                </div>

                <button class="primary fluid button" type="submit">Send project inquiry <?= svg_icon('send', 'icon', 16) ?></button>
                <p class="form-note">By sending this message you agree to our <a href="<?= url('/privacy') ?>">Privacy Policy</a>.</p>
            </form>
        </div>
    </div>
</section>
