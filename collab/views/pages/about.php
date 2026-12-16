<section class="page-hero about-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'About']]]); ?>
    </div>
    <div class="app-container about-hero-grid">
        <div>
            <span class="eyebrow">About Talabalita</span>
            <h1>A digital agency with Filipino talent at its heart.</h1>
            <p class="hero-lede">We bring skilled people together to help businesses get thoughtful, dependable digital work done. Our agency coordinates the project so clients can focus on the outcome—not managing a list of separate contractors.</p>
            <div class="hero-cta-row">
                <a class="primary button" href="<?= url('/contact') ?>">Talk about a project <?= svg_icon('arrow', 'icon', 16) ?></a>
                <a class="basic primary button" href="<?= url('/join-team') ?>">Join the team</a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="app-container narrow-container about-story-container">
        <div class="story-block about-story">
            <span class="eyebrow">Why we exist</span>
            <h2>Make it easier to move important work forward.</h2>
            <p>Businesses often need several kinds of help at once: a website update, a set of campaign assets, consistent content, or reliable operational support. Finding and coordinating each specialist separately can add friction.</p>
            <p>Talabalita is being shaped as a digital agency that brings these capabilities together. We listen to the brief, agree on the work and price, coordinate the right contributors, and keep delivery connected to the client’s goals.</p>
            <p>Our team is based in the Philippines and works with clients wherever they are. We aim to build sustainable working relationships with both clients and the people who deliver the work.</p>
        </div>
    </div>
</section>

<section class="section section-values">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">How we work</span>
                <h2>Good partnerships start with clarity</h2>
            </div>
        </div>
        <div class="feature-grid feature-grid-four">
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('briefcase', 'icon', 24) ?></span>
                <h3>Understand the goal</h3>
                <p>We start with what the work needs to accomplish, not a preselected package that may not fit.</p>
            </article>
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('check', 'icon', 24) ?></span>
                <h3>Agree before delivery</h3>
                <p>Scope, timing, revisions, and the total client price are confirmed before a project starts.</p>
            </article>
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('users', 'icon', 24) ?></span>
                <h3>Respect the team</h3>
                <p>We want clear expectations and fair, agreed terms for the people contributing to each project.</p>
            </article>
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('shield', 'icon', 24) ?></span>
                <h3>Own the communication</h3>
                <p>Clients have a clear agency contact for updates, questions, feedback, and handover.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-cta">
    <div class="app-container">
        <div class="cta-panel">
            <div class="cta-sun" aria-hidden="true"></div>
            <div class="cta-copy">
                <span class="eyebrow eyebrow-light">Let’s work together</span>
                <h2>Bring us the goal. We’ll help shape the next steps.</h2>
                <p>Tell us what you’re trying to get done and we’ll respond about fit, scope, and timing.</p>
            </div>
            <div class="cta-actions">
                <a class="yellow button" href="<?= url('/contact') ?>">Start a conversation <?= svg_icon('arrow', 'icon', 17) ?></a>
                <a class="basic primary button button-light" href="<?= url('/how-it-works') ?>">How projects work</a>
            </div>
        </div>
    </div>
</section>
