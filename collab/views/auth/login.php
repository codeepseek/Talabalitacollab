<section class="auth-page">
    <div class="app-container auth-layout">
        <div class="auth-panel">
            <div class="auth-form-wrap">
                <span class="eyebrow">Welcome back</span>
                <h1>Log in to your team portal</h1>
                <p class="auth-lede">Access your account and manage your team application details.</p>

                <form class="form" method="post" action="<?= url('/login') ?>">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="login-email">Email address</label>
                        <input type="email" id="login-email" name="email" required autocomplete="email" value="<?= e($oldEmail) ?>">
                    </div>
                    <div class="field">
                        <label for="login-password">Password</label>
                        <input type="password" id="login-password" name="password" required autocomplete="current-password">
                    </div>
                    <button class="primary fluid button" type="submit">Log in <?= svg_icon('arrow', 'icon', 16) ?></button>
                </form>

                <p class="auth-switch">Interested in working with us? <a href="<?= url('/join-team') ?>">Learn about joining the team</a></p>

                <div class="auth-note">
                    <?= svg_icon('shield', 'icon', 18) ?>
                    <p>We discuss project responsibilities and compensation before you accept an engagement.</p>
                </div>
            </div>
        </div>

        <aside class="auth-aside">
            <div class="auth-aside-inner">
                <span class="eyebrow eyebrow-light">Work with Talabalita</span>
                <h2>Bring your skills to coordinated client projects.</h2>
                <ul class="check-list check-list-light">
                    <li><?= svg_icon('check', 'icon', 17) ?> Share your relevant experience and work samples</li>
                    <li><?= svg_icon('check', 'icon', 17) ?> Be considered for suitable project opportunities</li>
                    <li><?= svg_icon('check', 'icon', 17) ?> Review the terms before accepting work</li>
                </ul>
                <a class="yellow button" href="<?= url('/join-team') ?>">Explore team opportunities <?= svg_icon('arrow', 'icon', 16) ?></a>
                <div class="auth-aside-sun" aria-hidden="true"></div>
            </div>
        </aside>
    </div>
</section>
