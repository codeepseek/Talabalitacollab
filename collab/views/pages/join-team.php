<section class="page-hero">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Join the team']]]); ?>
        <span class="eyebrow">Work with Talabalita</span>
        <h1>Bring your skills to a team that values good work.</h1>
        <p>We’re building a network of Filipino professionals across web, design, marketing, content, and business support. Share your experience so we can consider you for suitable client work.</p>
        <div class="hero-cta-row">
            <a class="primary button" href="<?= url('/register') ?>">Start your application <?= svg_icon('arrow', 'icon', 16) ?></a>
            <a class="basic primary button" href="<?= url('/how-it-works') ?>">How projects work</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Who we’re looking for</span>
                <h2>People who communicate well and take ownership</h2>
                <p class="section-lede">Relevant experience matters, but so do reliability, thoughtful collaboration, and clear expectations.</p>
            </div>
        </div>
        <div class="feature-grid">
            <article class="feature-card"><span class="feature-icon"><?= svg_icon('code', 'icon', 24) ?></span><h3>Web and technology</h3><p>Website implementation, CMS updates, testing, and practical technical support.</p></article>
            <article class="feature-card"><span class="feature-icon"><?= svg_icon('grid', 'icon', 24) ?></span><h3>Design and creative</h3><p>Visual design, brand assets, presentations, and creative production.</p></article>
            <article class="feature-card"><span class="feature-icon"><?= svg_icon('megaphone', 'icon', 24) ?></span><h3>Marketing and content</h3><p>Social media coordination, copywriting, content publishing, and research.</p></article>
            <article class="feature-card"><span class="feature-icon"><?= svg_icon('briefcase', 'icon', 24) ?></span><h3>Business support</h3><p>Administration, e-commerce operations, customer support, and coordination.</p></article>
        </div>
    </div>
</section>

<section class="section section-why">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div><span class="eyebrow">What to expect</span><h2>A considered application process</h2></div>
        </div>
        <div class="track-grid">
            <article class="track-card">
                <div class="track-head"><span class="track-icon"><?= svg_icon('pen', 'icon', 24) ?></span><div><span class="eyebrow">Your application</span><h2>Make your strengths easy to see</h2></div></div>
                <ol class="track-steps">
                    <li><span class="step-num">1</span><div><strong>Create an account</strong><p>Use an email address you check and complete your experience profile.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Add relevant work samples</strong><p>Describe your role and outcomes, and only share work you have permission to show.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>Submit for review</strong><p>Our team may contact you with questions or to discuss an opportunity.</p></div></li>
                </ol>
                <a class="primary fluid button" href="<?= url('/register') ?>">Create application account <?= svg_icon('arrow', 'icon', 16) ?></a>
            </article>
            <aside class="safety-aside">
                <div class="safety-tip">
                    <span class="eyebrow">Important</span>
                    <h3>Applying is not a job offer</h3>
                    <p>We can’t promise a project or a specific amount of work. For each opportunity, responsibilities, schedule, and compensation are discussed before you accept.</p>
                </div>
                <div class="safety-tip">
                    <span class="eyebrow">Your privacy</span>
                    <h3>Your profile is for review</h3>
                    <p>Talent profiles are not listed in a public directory. We use application information to assess fit and coordinate potential work.</p>
                </div>
            </aside>
        </div>
    </div>
</section>
