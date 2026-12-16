<?php
$smtp = $smtp ?? mailer_config();
$smtpErrors = $smtpErrors ?? [];
$smtpHasPassword = $smtpHasPassword ?? ($smtp['password'] !== '');
$testEmailValue = $testEmailValue ?? ($user['email'] ?? APP_EMAIL);
$currentEncryption = $smtp['encryption'] === '' ? 'none' : $smtp['encryption'];
?>
<div class="admin-columns">
    <div class="admin-main-stack">
        <section class="admin-panel" id="smtp-settings">
            <div class="admin-panel-head">
                <div>
                    <h2>Email &amp; SMTP (PHPMailer)</h2>
                    <p>Send inquiry and support emails through authenticated SMTP so Gmail delivers them to Primary instead of Spam.</p>
                </div>
                <span class="badge badge-status <?= !empty($smtp['enabled']) ? 'badge-success' : 'badge-muted' ?>">
                    <?= !empty($smtp['enabled']) ? 'Enabled' : 'Disabled' ?>
                </span>
            </div>

            <?php if ($smtpErrors): ?>
                <div class="red message form-errors" role="alert">
                    <?php foreach ($smtpErrors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= url('/admin/settings#smtp-settings') ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label class="checkbox-label">
                        <input type="checkbox" name="smtp_enabled" value="1" <?= !empty($smtp['enabled']) ? 'checked' : '' ?>>
                        <span>Enable outgoing SMTP emails</span>
                    </label>
                    <p class="field-hint">Applies to contact inquiries, live support requests, and client replies.</p>
                </div>

                <div class="field">
                    <label for="smtp-host">SMTP host</label>
                    <input type="text" id="smtp-host" name="smtp_host" value="<?= e($smtp['host'] ?? '') ?>" placeholder="smtp.gmail.com or mail.talabalita.com" maxlength="190">
                    <p class="field-hint">Gmail: <code>smtp.gmail.com</code> · Brevo: <code>smtp-relay.brevo.com</code> · Zoho: <code>smtp.zoho.com</code> · cPanel: <code>mail.yourdomain.com</code></p>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="smtp-port">SMTP port</label>
                        <input type="number" id="smtp-port" name="smtp_port" value="<?= (int) ($smtp['port'] ?? 587) ?>" min="1" max="65535">
                        <p class="field-hint">587 for STARTTLS (recommended) or 465 for SSL.</p>
                    </div>
                    <div class="field">
                        <label for="smtp-encryption">Encryption</label>
                        <select id="smtp-encryption" name="smtp_encryption">
                            <option value="tls" <?= $currentEncryption === 'tls' ? 'selected' : '' ?>>STARTTLS (Port 587)</option>
                            <option value="ssl" <?= $currentEncryption === 'ssl' ? 'selected' : '' ?>>SMTPS / SSL (Port 465)</option>
                            <option value="none" <?= $currentEncryption === 'none' ? 'selected' : '' ?>>None (not recommended)</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="smtp-username">SMTP username (email)</label>
                    <input type="text" id="smtp-username" name="smtp_username" value="<?= e($smtp['username'] ?? '') ?>" placeholder="you@gmail.com or contact@talabalita.com" maxlength="190" autocomplete="username">
                </div>

                <div class="field">
                    <label for="smtp-password">SMTP password / App Password</label>
                    <input type="password" id="smtp-password" name="smtp_password" value="" placeholder="<?= $smtpHasPassword ? 'Saved — leave blank to keep current password' : '16-character Google App Password or SMTP password' ?>" autocomplete="new-password">
                    <p class="field-hint">For Gmail, turn on 2-Step Verification and generate a 16-character App Password (never use your regular Gmail password).</p>
                    <?php if ($smtpHasPassword): ?>
                        <label class="checkbox-label">
                            <input type="checkbox" name="clear_smtp_password" value="1">
                            <span>Clear saved password</span>
                        </label>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="smtp-from-email">From email</label>
                        <input type="email" id="smtp-from-email" name="smtp_from_email" value="<?= e($smtp['from_email'] ?? '') ?>" placeholder="contact@talabalita.com" maxlength="190">
                        <p class="field-hint">Must match your authenticated SMTP account or verified domain to pass SPF/DKIM/DMARC.</p>
                    </div>
                    <div class="field">
                        <label for="smtp-from-name">From name</label>
                        <input type="text" id="smtp-from-name" name="smtp_from_name" value="<?= e($smtp['from_name'] ?? APP_NAME) ?>" placeholder="Talabalita" maxlength="120">
                    </div>
                </div>

                <div class="field">
                    <label for="smtp-to-email">Admin notification email</label>
                    <input type="email" id="smtp-to-email" name="smtp_to_email" value="<?= e($smtp['to_email'] ?? APP_EMAIL) ?>" placeholder="contact@talabalita.com" maxlength="190">
                    <p class="field-hint">Where new project inquiries and live support alerts are delivered.</p>
                </div>

                <div class="dash-form-actions">
                    <button class="primary button" type="submit" name="save_smtp" value="1">Save SMTP settings</button>
                </div>
            </form>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Profile &amp; integrations</h2>
                    <p>Your administrator photo plus the analytics and advertising IDs used on public pages.</p>
                </div>
            </div>

            <?php if ($errors): ?>
                <div class="red message form-errors" role="alert">
                    <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= url('/admin/settings') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="photo-upload">
                    <span class="photo-preview admin-photo-preview">
                        <?php if (!empty($user['photo'])): ?>
                            <img src="<?= e(upload_url($user['photo'])) ?>" alt="Your admin photo" data-photo-preview>
                        <?php else: ?>
                            <span data-photo-fallback><?= e(initials($user['name'])) ?></span>
                            <img src="" alt="" data-photo-preview hidden>
                        <?php endif; ?>
                    </span>
                    <div class="field">
                        <label class="basic primary button small file-button" for="admin-photo">Choose a photo</label>
                        <input class="sr-only" type="file" id="admin-photo" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input>
                        <p class="field-hint">JPG, PNG, or WebP. Max 3 MB.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="ga-id">Google Analytics ID</label>
                    <input type="text" id="ga-id" name="ga_id" value="<?= e($gaId ?? '') ?>" placeholder="G-XXXXXXXXXX" maxlength="30">
                    <p class="field-hint">Leave blank to disable. Added automatically to every public page.</p>
                </div>

                <div class="field">
                    <label for="adsense-id">Google AdSense publisher ID</label>
                    <input type="text" id="adsense-id" name="adsense_id" value="<?= e($adsenseId ?? '') ?>" placeholder="ca-pub-1234567890" maxlength="30">
                    <p class="field-hint">Leave blank to disable. The AdSense script loads on all public pages once set.</p>
                </div>

                <h3 class="form-subhead">Trustpilot</h3>
                <p class="field-hint form-subhead-hint">Show your real Trustpilot rating in the site footer. Find these values in Trustpilot Business under Share &amp; promote → Website widgets.</p>

                <div class="field">
                    <label for="trustpilot-profile">Trustpilot profile URL</label>
                    <input type="url" id="trustpilot-profile" name="trustpilot_profile_url" value="<?= e($trustpilotProfileUrl ?? '') ?>" placeholder="https://www.trustpilot.com/review/talabalita.com" maxlength="190">
                    <p class="field-hint">Required to display anything. Leave blank to hide Trustpilot on the site.</p>
                </div>

                <div class="field">
                    <label for="trustpilot-business">Business unit ID</label>
                    <input type="text" id="trustpilot-business" name="trustpilot_business_unit_id" value="<?= e($trustpilotBusinessUnitId ?? '') ?>" placeholder="5c09c4742068df0001rrfd35" maxlength="64">
                </div>

                <div class="field">
                    <label for="trustpilot-template">Widget template ID</label>
                    <input type="text" id="trustpilot-template" name="trustpilot_template_id" value="<?= e($trustpilotTemplateId ?? '') ?>" placeholder="5419b6ffb0d04a076446a9af" maxlength="64">
                    <p class="field-hint">Both IDs come from the TrustBox embed code. Without them, a plain review link is shown instead.</p>
                </div>

                <div class="dash-form-actions">
                    <button class="primary button" type="submit">Save settings</button>
                    <?php if (!empty($user['photo'])): ?>
                        <button class="basic primary button" type="submit" name="remove_photo" value="1">Remove photo</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </div>

    <aside class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Send test email</h2></div></div>
            <p class="field-hint">Save your SMTP settings first, then send a test email to confirm it lands in Gmail Primary.</p>
            <form class="form" method="post" action="<?= url('/admin/settings#smtp-settings') ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="test-email">Recipient email</label>
                    <input type="email" id="test-email" name="test_email" value="<?= e($testEmailValue) ?>" required placeholder="yourname@gmail.com">
                </div>
                <div class="dash-form-actions dash-form-actions-inline">
                    <button class="primary button" type="submit" name="send_test_email" value="1"><?= svg_icon('send', 'icon', 14) ?> Send test email</button>
                </div>
            </form>
        </section>

        <section class="admin-panel admin-panel-tips">
            <h2>Gmail Primary checklist</h2>
            <ul class="tip-list">
                <li><?= svg_icon('check', 'icon', 15) ?> Use authenticated SMTP over TLS (587) or SSL (465) — never PHP <code>mail()</code>.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Match the <strong>From</strong> address to your SMTP account/domain (client email goes in Reply-To automatically).</li>
                <li><?= svg_icon('check', 'icon', 15) ?> For custom domains, add <strong>SPF</strong>, <strong>DKIM</strong>, and <strong>DMARC</strong> TXT records in DNS.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Avoid <code>no-reply@</code> — use a real address like <code>contact@talabalita.com</code>.</li>
            </ul>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Account details</h2></div></div>
            <div class="admin-key-values">
                <div><span>Name</span><strong><?= e($user['name']) ?></strong></div>
                <div><span>Email</span><strong><?= e($user['email']) ?></strong></div>
                <div><span>Role</span><strong>Agency administrator</strong></div>
                <div><span>Member since</span><strong><?= time_tag($user['created_at']) ?></strong></div>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Change password</h2></div></div>
            <form class="form" method="post" action="<?= url('/admin/settings') ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="current-password">Current password</label>
                    <input type="password" id="current-password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="field">
                    <label for="new-password">New password</label>
                    <input type="password" id="new-password" name="new_password" required minlength="8" autocomplete="new-password">
                    <p class="field-hint">At least 8 characters.</p>
                </div>
                <div class="field">
                    <label for="confirm-password">Confirm new password</label>
                    <input type="password" id="confirm-password" name="confirm_password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="dash-form-actions dash-form-actions-inline">
                    <button class="primary button" type="submit" name="change_password" value="1">Update password</button>
                </div>
            </form>
        </section>
    </aside>
</div>
