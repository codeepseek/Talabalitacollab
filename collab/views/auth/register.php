<section class="auth-page">
    <div class="app-container auth-layout auth-layout-wide">
        <div class="auth-panel">
            <div class="auth-form-wrap">
                <span class="eyebrow">Team application</span>
                <h1>Create your application profile</h1>
                <p class="auth-lede">Tell us about your experience and work samples so we can consider you for suitable agency projects.</p>

                <?php if ($errors): ?>
                    <div class="red message form-errors" role="alert">
                        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form class="form" method="post" action="<?= url('/register') ?>">
                    <?= csrf_field() ?>
                    <div class="hp-field" aria-hidden="true">
                        <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div class="field">
                        <label for="register-name">Full name</label>
                        <input type="text" id="register-name" name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="register-email">Email address</label>
                        <input type="email" id="register-email" name="email" required autocomplete="email" value="<?= e($old['email'] ?? '') ?>">
                        <p class="field-hint">Use an email you check often. Your application profile is not listed in a public talent directory.</p>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label for="register-password">Password</label>
                            <input type="password" id="register-password" name="password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="register-password-confirm">Confirm password</label>
                            <input type="password" id="register-password-confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <label class="checkbox-label checkbox-label-top">
                        <input type="checkbox" name="terms" value="1" required>
                        <span>I agree to the <a href="<?= url('/terms') ?>" target="_blank">Terms of Service</a> and <a href="<?= url('/privacy') ?>" target="_blank">Privacy Policy</a>.</span>
                    </label>

                    <button class="primary fluid button" type="submit">Create application account <?= svg_icon('arrow', 'icon', 16) ?></button>
                    <p class="form-note">Creating an account does not guarantee a project or engagement.</p>
                </form>

                <p class="auth-switch">Already have an account? <a href="<?= url('/login') ?>">Log in</a></p>
            </div>
        </div>

        <aside class="auth-aside auth-aside-register">
            <div class="auth-aside-inner">
                <span class="eyebrow eyebrow-light">What happens next</span>
                <h2>Show us where you do your best work.</h2>
                <ol class="auth-steps">
                    <li><span class="step-num">1</span><div><strong>Complete your experience</strong><p>Tell us about your skills, tools, and the kind of work you want to do.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Add relevant work samples</strong><p>Explain your contribution and only share examples you may use.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>Submit for review</strong><p>Our team may follow up to learn more about your experience.</p></div></li>
                    <li><span class="step-num">4</span><div><strong>Review each opportunity</strong><p>Discuss specific responsibilities and terms before accepting work.</p></div></li>
                </ol>
                <div class="auth-quote">
                    <p>“Clear communication and thoughtful work make a strong team.”</p>
                    <span>— Talabalita</span>
                </div>
                <div class="auth-aside-sun" aria-hidden="true"></div>
            </div>
        </aside>
    </div>
</section>
